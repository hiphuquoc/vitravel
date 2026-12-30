<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Project;
use App\Models\ProjectDomain;
use App\Support\HubRegistry;
use App\Support\ProjectContext;
use App\Support\ProjectHostResolver;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use App\Support\SchemaMemo;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ResolveProjectFromHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/v1/admin', 'api/v1/admin/*')) {
            return $next($request);
        }

        SchemaMemo::enable();
        $this->sanitizeQuery($request);

        if (! SchemaMemo::hasTable('projects')) {
            return $next($request);
        }

        $allowOverride = (bool) config('project.allow_public_query_override', false);

        if ($allowOverride) {
            view()->share(
                'publicProjects',
                Project::query()->active()->orderBy('name')->get()
            );
        }

        $project = $this->resolve($request, $allowOverride);

        if ($project) {
            ProjectContext::set($project);
            view()->share('currentProject', $project);
        }

        // Link tuyệt đối theo domain chuẩn của project (production) hoặc Host
        // đang truy cập (dev), không dính APP_URL của domain “chủ”.
        $root = $project
            ? ProjectHostResolver::baseUrlForRequest($project, $request)
            : rtrim($request->getSchemeAndHttpHost(), '/');

        if ($project && ProjectHostResolver::enforcesCanonicalHost()) {
            $redirect = $this->canonicalRedirect($request, $root);
            if ($redirect) {
                return $redirect;
            }
        }

        if (is_string($root) && $root !== '') {
            URL::forceRootUrl($root);
            $scheme = parse_url($root, PHP_URL_SCHEME);
            if (is_string($scheme) && $scheme !== '') {
                URL::forceScheme($scheme);
            }
            $request->attributes->set('project_base_url', $root);
        }

        HubRegistry::enablePublicScope($project !== null && ! $request->is('he-thong', 'he-thong/*', 'admin', 'admin/*'));
        try {
            $response = $next($request);
        } finally {
            HubRegistry::enablePublicScope(false);
        }

        if ($project) {
            $this->rewriteProjectUrls($response, $project, $root);
        }

        if ($request->is('api/*', 'currency/*', 'leads/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    /** Bỏ query dạng mảng ở các tham số vô hướng để tránh lỗi 500 khi ép kiểu. */
    private function sanitizeQuery(Request $request): void
    {
        if ($request->is('api/v1/*')) {
            return;
        }
        $listKeys = ['category', 'country', 'type', 'duration', 'style', 'property_type', 'price_range', 'amenity', 'star'];
        foreach ($request->query->all() as $key => $value) {
            if (! is_array($value)) {
                continue;
            }
            if (in_array($key, $listKeys, true)) {
                $request->query->set($key, array_values(array_filter($value, 'is_scalar')));
            } else {
                $request->query->remove($key);
            }
        }
        foreach ($request->cookies->all() as $key => $value) {
            if (is_array($value)) {
                $request->cookies->remove($key);
            }
        }
    }

    private function canonicalRedirect(Request $request, string $root): ?Response
    {
        if (! $request->isMethodSafe()) {
            return null;
        }

        $host = ProjectHostResolver::normalizeHost((string) $request->getHost());
        $canonicalHost = ProjectHostResolver::normalizeHost((string) parse_url($root, PHP_URL_HOST));
        if ($canonicalHost === '' || $host === $canonicalHost) {
            return null;
        }

        return redirect()->away($root.$request->getRequestUri(), 301);
    }

    private function rewriteProjectUrls(Response $response, Project $project, string $root): void
    {
        $type = (string) $response->headers->get('Content-Type', '');
        if ($response->headers->has('Content-Encoding')
            || ! (str_contains($type, 'text/html') || str_contains($type, 'application/json'))) {
            return;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return;
        }

        $rewritten = ProjectHostResolver::rewriteProjectUrls($content, $project, $root);
        if ($rewritten !== $content) {
            $response->setContent($rewritten);
        }
    }

    private function resolve(Request $request, bool $allowOverride): ?Project
    {
        // a) ?project= / ?_project= (code) → cookie + use
        if ($allowOverride) {
            $queryCode = trim((string) ($request->query('project') ?? $request->query('_project') ?? ''));
            if ($queryCode !== '') {
                $byQuery = $this->findActiveByCode($queryCode);
                if ($byQuery) {
                    $this->queueProjectCookie($byQuery->code);

                    return $byQuery;
                }
            }

            // b) cookie vt_project
            $cookieName = (string) config('project.public_project_cookie', 'vt_project');
            $cookieCode = trim((string) $request->cookie($cookieName, ''));
            if ($cookieCode !== '') {
                $byCookie = $this->findActiveByCode($cookieCode);
                if ($byCookie) {
                    return $byCookie;
                }
            }
        }

        // c) Host → project_domains (+ alias www/non-www)
        $host = strtolower((string) $request->getHost());
        $host = preg_replace('/:\d+$/', '', $host) ?: $host;

        if ($host !== '') {
            foreach (ProjectHostResolver::hostAliases($host) as $tryHost) {
                if (SchemaMemo::hasTable('project_domains')) {
                    $domain = ProjectDomain::query()
                        ->where('domain', $tryHost)
                        ->with(['project' => fn ($q) => $q->where('is_active', true)])
                        ->first();

                    if ($domain?->project) {
                        return $domain->project;
                    }
                }

                if (SchemaMemo::hasColumn('projects', 'primary_domain')) {
                    $byPrimary = Project::query()
                        ->active()
                        ->where('primary_domain', $tryHost)
                        ->first();
                    if ($byPrimary) {
                        return $byPrimary;
                    }
                }
            }
        }

        // Production: host lạ (vd. domain cũ đã gỡ) không được phục vụ project mặc định.
        if (ProjectHostResolver::enforcesCanonicalHost()
            && ! ProjectHostResolver::isDevHost($host)
            && Project::query()->active()->exists()) {
            throw new HttpResponseException(response('Not Found', 404, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Robots-Tag' => 'noindex',
            ]));
        }

        // d) PROJECT_DEFAULT_CODE
        $defaultCode = trim((string) config('project.default_code', ''));
        if ($defaultCode !== '') {
            $byDefault = $this->findActiveByCode($defaultCode);
            if ($byDefault) {
                return $byDefault;
            }
        }

        // e) first active
        return Project::query()->active()->orderBy('id')->first();
    }

    private function findActiveByCode(string $code): ?Project
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        return Project::query()->active()->where('code', $code)->first()
            ?? Project::query()->active()->where('seed_profile', $code)->first();
    }

    private function queueProjectCookie(string $code): void
    {
        $name = (string) config('project.public_project_cookie', 'vt_project');

        Cookie::queue(cookie(
            $name,
            $code,
            60 * 24 * 30,
            '/',
            null,
            null,
            false, // httpOnly false — JS ok
            false,
            'lax'
        ));
    }
}
