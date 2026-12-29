<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Project;
use App\Models\ProjectDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Resolve project theo Host (domain) — không dùng cookie / ?project=.
 * Hỗ trợ alias www ↔ non-www.
 */
final class ProjectHostResolver
{
    public static function resolve(?string $host = null): ?Project
    {
        if (! Schema::hasTable('projects')) {
            return null;
        }

        $host = self::normalizeHost($host ?? (string) request()->getHost());
        if ($host === '') {
            return self::fallback();
        }

        foreach (self::hostAliases($host) as $tryHost) {
            $project = self::findByHost($tryHost);
            if ($project) {
                return $project;
            }
        }

        return self::fallback();
    }

    public static function resolveFromRequest(Request $request): ?Project
    {
        return self::resolve($request->getHost());
    }

    /**
     * Base URL chuẩn duy nhất của project (sitemap, canonical, JSON-LD, robots).
     * Ưu tiên domain production (bỏ .dev/.local/.test) rồi bỏ www.
     */
    public static function canonicalBaseUrl(Project $project): string
    {
        $projectHosts = self::collectProjectHosts($project);

        $byProject = config('sitemap.canonical_base_url_by_project', []);
        if (is_array($byProject)) {
            $projectOverride = trim((string) ($byProject[(string) $project->code] ?? ''));
            if ($projectOverride !== '') {
                return rtrim($projectOverride, '/');
            }
        }

        // Override toàn cục chỉ áp cho project sở hữu host đó (hoặc hệ 1 project).
        $override = trim((string) config('sitemap.canonical_base_url', ''));
        if ($override !== '') {
            $overrideHost = self::normalizeHost((string) parse_url($override, PHP_URL_HOST));
            if (self::hostsContain($projectHosts, $overrideHost) || Project::query()->active()->count() <= 1) {
                return rtrim($override, '/');
            }
        }

        // Local: APP_URL khi trùng domain project (vd. vitravel.dev).
        if (app()->environment('local')) {
            $appUrl = rtrim((string) config('app.url'), '/');
            $appHost = self::normalizeHost((string) parse_url($appUrl, PHP_URL_HOST));
            if ($appHost !== '' && self::hostsContain($projectHosts, $appHost)) {
                $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'https';

                return $scheme.'://'.$appHost;
            }
        }

        $hosts = self::rankHostsForCanonical($projectHosts);
        if ($hosts === []) {
            $appUrl = rtrim((string) config('app.url'), '/');

            return $appUrl !== '' ? $appUrl : 'https://localhost';
        }

        return 'https://'.$hosts[0];
    }

    public static function enforcesCanonicalHost(): bool
    {
        return (bool) config('project.enforce_canonical_host', false)
            && ! (bool) config('project.allow_public_query_override', false);
    }

    /**
     * Base URL dùng để render cho request hiện tại.
     * Production: domain chuẩn. Dev / host dev của project: Host đang truy cập.
     */
    public static function baseUrlForRequest(Project $project, Request $request): string
    {
        $requestBase = rtrim($request->getSchemeAndHttpHost(), '/');
        if (! self::enforcesCanonicalHost()) {
            return $requestBase;
        }

        $host = self::normalizeHost((string) $request->getHost());
        if (self::isDevHost($host) || self::collectProjectHosts($project) === []) {
            return $requestBase;
        }

        return self::canonicalBaseUrl($project);
    }

    /** Base URL public của project đang chạy (dùng cho canonical, schema, media). */
    public static function currentBaseUrl(): string
    {
        $request = request();
        $cached = $request->attributes->get('project_base_url');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $project = ProjectContext::get();
        if ($project && ! self::enforcesCanonicalHost() && ! app()->runningInConsole()) {
            // Dev: admin API giữ host đang gọi API.
            return rtrim($request->getSchemeAndHttpHost(), '/');
        }
        if ($project && app()->environment('local')) {
            return rtrim((string) config('app.url'), '/');
        }
        if ($project) {
            $key = 'project_fallback_base_'.$project->id;
            $base = $request->attributes->get($key);
            if (! is_string($base)) {
                $base = self::canonicalBaseUrl($project);
                $request->attributes->set($key, $base);
            }

            return $base;
        }

        return rtrim(url('/'), '/');
    }

    public static function ownsHost(Project $project, string $host): bool
    {
        return self::hostsContain(self::collectProjectHosts($project), $host);
    }

    /**
     * @param  list<string>  $hosts
     */
    private static function hostsContain(array $hosts, string $host): bool
    {
        foreach (self::hostAliases($host) as $alias) {
            if (in_array($alias, $hosts, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Thay URL tuyệt đối trỏ về domain phụ / domain cũ của project bằng base URL hiện tại.
     */
    public static function rewriteProjectUrls(string $content, Project $project, string $baseUrl): string
    {
        if ($content === '' || (! str_contains($content, '//') && ! str_contains($content, '\/\/'))) {
            return $content;
        }

        $baseUrl = rtrim($baseUrl, '/');
        $baseHost = self::normalizeHost((string) parse_url($baseUrl, PHP_URL_HOST));
        $hosts = array_values(array_diff(self::rewriteHosts($project), [$baseHost]));

        if ($hosts !== []) {
            $alt = implode('|', array_map(static fn (string $h): string => preg_quote($h, '#'), $hosts));
            $content = preg_replace(
                '#https?://(?:'.$alt.')(?::\d+)?(?=[/"\'\s<>?\#)&,\\\\]|$)#i',
                $baseUrl,
                $content,
            ) ?? $content;
            $content = preg_replace(
                '#https?:\\\\/\\\\/(?:'.$alt.')(?::\d+)?(?=\\\\/|["\'?\#])#i',
                str_replace('/', '\\\\/', $baseUrl),
                $content,
            ) ?? $content;
        }

        // Ảnh disk public từng lưu theo APP_URL.
        $appHost = self::normalizeHost((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($appHost !== '' && $appHost !== $baseHost) {
            $content = preg_replace(
                '#https?://'.preg_quote($appHost, '#').'(?::\d+)?(?=/storage/)#i',
                $baseUrl,
                $content,
            ) ?? $content;
        }

        return $content;
    }

    /**
     * @return list<string>
     */
    private static function rewriteHosts(Project $project): array
    {
        $hosts = self::collectProjectHosts($project);
        $config = is_array($project->config) ? $project->config : [];
        $retired = array_values(array_filter(array_map(
            static fn ($h): string => self::normalizeHost((string) $h),
            (array) ($config['retired_domains'] ?? []),
        )));

        if ($retired !== [] && Schema::hasTable('project_domains')) {
            $taken = ProjectDomain::query()
                ->whereIn('domain', $retired)
                ->where('project_id', '!=', $project->id)
                ->pluck('domain')
                ->all();
            $retired = array_diff($retired, $taken);
        }

        $all = [];
        foreach (array_merge($hosts, $retired) as $host) {
            foreach (self::hostAliases($host) as $alias) {
                $all[$alias] = true;
            }
        }

        $list = array_keys($all);
        usort($list, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $list;
    }

    public static function isDevHost(string $host): bool
    {
        $host = self::normalizeHost($host);
        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') {
            return true;
        }

        $suffixes = array_merge(
            ['.dev', '.local', '.test', '.localhost', '.invalid', '.example', '.lan'],
            (array) config('project.dev_host_suffixes', []),
        );
        foreach ($suffixes as $suffix) {
            $suffix = strtolower((string) $suffix);
            if ($suffix !== '' && str_ends_with($host, $suffix)) {
                return true;
            }
        }

        // Host dev dạng phuquoc-dev.baseos.net / dev.example.com
        $label = explode('.', preg_replace('/^www\./', '', $host) ?? $host)[0];

        return $label === 'dev' || str_ends_with($label, '-dev');
    }

    /**
     * Sắp xếp host cho sitemap: production trước, giữ thứ tự primary → domains, ưu tiên non-www.
     *
     * @param  list<string>  $hosts
     * @return list<string>
     */
    public static function rankHostsForCanonical(array $hosts): array
    {
        $hosts = array_values(array_unique(array_filter(array_map(
            static fn (string $host): string => self::normalizeHost($host),
            $hosts,
        ))));

        if ($hosts === []) {
            return [];
        }

        $production = array_values(array_filter(
            $hosts,
            static fn (string $host): bool => ! self::isDevHost($host),
        ));
        $candidates = $production !== [] ? $production : $hosts;

        if (! (bool) config('sitemap.prefer_non_www', true)) {
            return $candidates;
        }

        // Chỉ đổi www → non-www trong cùng một domain, không nhảy sang domain khác.
        $first = $candidates[0];
        if (str_starts_with($first, 'www.')) {
            $bare = substr($first, 4);
            if (in_array($bare, $candidates, true)) {
                $candidates = array_values(array_unique(array_merge([$bare], $candidates)));
            }
        }

        return $candidates;
    }

    /**
     * @return list<string>
     */
    public static function hostAliases(string $host): array
    {
        $host = self::normalizeHost($host);
        if ($host === '') {
            return [];
        }

        $aliases = [$host];
        if (str_starts_with($host, 'www.')) {
            $aliases[] = substr($host, 4);
        } else {
            $aliases[] = 'www.'.$host;
        }

        return array_values(array_unique(array_filter($aliases)));
    }

    /**
     * @return list<string>
     */
    public static function collectProjectHosts(Project $project): array
    {
        $request = request();
        $memoKey = 'project_hosts_'.$project->id.'_'.$project->primary_domain;
        $useMemo = ! app()->runningInConsole() && $project->id;
        if ($useMemo && is_array($memo = $request->attributes->get($memoKey))) {
            return $memo;
        }

        $hosts = self::loadProjectHosts($project);
        if ($useMemo) {
            $request->attributes->set($memoKey, $hosts);
        }

        return $hosts;
    }

    /**
     * @return list<string>
     */
    private static function loadProjectHosts(Project $project): array
    {
        $hosts = [];
        if (filled($project->primary_domain)) {
            $hosts[] = self::normalizeHost((string) $project->primary_domain);
        }

        if (Schema::hasTable('project_domains')) {
            foreach ($project->domains()->orderByDesc('is_primary')->orderBy('id')->pluck('domain') as $domain) {
                $hosts[] = self::normalizeHost((string) $domain);
            }
        }

        return array_values(array_unique(array_filter($hosts)));
    }

    public static function findByHost(string $host): ?Project
    {
        if (Schema::hasTable('project_domains')) {
            $domain = ProjectDomain::query()
                ->where('domain', $host)
                ->with(['project' => fn ($q) => $q->where('is_active', true)])
                ->first();

            if ($domain?->project) {
                return $domain->project;
            }
        }

        if (Schema::hasColumn('projects', 'primary_domain')) {
            return Project::query()
                ->active()
                ->where('primary_domain', $host)
                ->first();
        }

        return null;
    }

    public static function normalizeHost(string $host): string
    {
        $host = strtolower(trim($host));
        $host = preg_replace('#^https?://#i', '', $host) ?: $host;
        $host = preg_replace('/:\d+$/', '', $host) ?: $host;

        return rtrim($host, '/');
    }

    private static function fallback(): ?Project
    {
        $defaultCode = trim((string) config('project.default_code', ''));
        if ($defaultCode !== '') {
            $byCode = Project::query()->active()->where('code', $defaultCode)->first()
                ?? Project::query()->active()->where('seed_profile', $defaultCode)->first();
            if ($byCode) {
                return $byCode;
            }
        }

        return Project::query()->active()->orderBy('id')->first();
    }
}
