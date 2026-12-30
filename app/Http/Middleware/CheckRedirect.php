<?php

namespace App\Http\Middleware;

use App\Models\Language;
use App\Models\SeoEntryTranslation;
use App\Models\SeoRedirect;
use App\Services\InternalLinkResolver;
use App\Support\SchemaMemo;
use App\Support\UrlPath;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckRedirect — 301 từ bảng redirect_info (Hitour pattern).
 * Bỏ qua self-redirect, chuỗi vòng và redirect cũ đang che một URL SEO còn sống.
 */
class CheckRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        $target = null;
        try {
            $target = $this->normalizedPath($request) ?? $this->resolveTarget($request);
        } catch (\Throwable $e) {
            Log::warning('CheckRedirect middleware failed: '.$e->getMessage());
        }

        return $target !== null ? Redirect::to($target, 301) : $next($request);
    }

    /** Gộp biến thể URL (dấu / cuối, //, chữ hoa, tiền tố /vi) về dạng chuẩn. */
    private function normalizedPath(Request $request): ?string
    {
        if (! $request->isMethodSafe()) {
            return null;
        }
        $raw = explode('?', (string) $request->server->get('REQUEST_URI', ''), 2)[0];
        if ($raw === '' || $raw === '/' || $raw[0] !== '/' || str_contains($raw, '%') || str_contains($raw, '.')) {
            return null;
        }
        $path = '/'.trim((string) preg_replace('#/+#', '/', $raw), '/');
        $first = strtolower(explode('/', ltrim($path, '/'), 2)[0]);
        if (in_array($first, ['he-thong', 'admin', 'api', 'currency', 'build', 'storage', 'up', 'leads', 'sitemap', 'baseos', 'images', 'assets', 'loginadmin', 'logout', '__seo'], true)) {
            return null;
        }
        if (preg_match('#^[a-zA-Z0-9/_-]+$#', $path)) {
            $path = strtolower($path);
        }
        $default = '/'.Language::defaultCode();
        if ($path === $default || str_starts_with($path, $default.'/')) {
            $path = '/'.ltrim(substr($path, strlen($default)), '/');
        }
        if ($path === $raw) {
            return null;
        }
        $query = (string) $request->getQueryString();

        return $path.($query !== '' ? '?'.$query : '');
    }

    private function resolveTarget(Request $request): ?string
    {
        if (! $request->isMethodSafe()) {
            return null;
        }

        $first = $request->segment(1);
        // /he-thong/* → routes/admin.php (redirect ADMIN_APP_URL); api/assets bỏ qua SEO redirect
        if ($first === null || in_array($first, ['he-thong', 'api', 'currency', 'build', 'storage', 'up', 'leads', 'robots.txt', 'sitemap.xml', 'sitemap'], true)) {
            return null;
        }

        if (! SchemaMemo::hasTable('redirect_info')) {
            return null;
        }

        $path = '/'.trim(rawurldecode($request->path()), '/');
        $newUrl = $this->lookup($path);
        if ($newUrl === null) {
            return null;
        }

        $isAbsolute = (bool) preg_match('#^https?://#i', $newUrl);
        if (! $isAbsolute && ! str_starts_with($newUrl, '/')) {
            $newUrl = '/'.$newUrl;
        }

        $newPath = $this->pathOf($newUrl);
        if ($newPath === $path) {
            return null;
        }

        // URL SEO đang xuất bản luôn thắng redirect cũ.
        if ($this->isLiveSeoPath($path)) {
            return null;
        }

        // Gộp chuỗi redirect thành một bước, bỏ qua vòng lặp.
        $seen = [$path => true];
        for ($i = 0; $i < 5 && ! $isAbsolute; $i++) {
            $seen[$newPath] = true;
            $hop = $this->lookup($newPath);
            if ($hop === null || $this->isLiveSeoPath($newPath)) {
                break;
            }
            $hopPath = $this->pathOf($hop);
            if (isset($seen[$hopPath])) {
                return null;
            }
            $isAbsolute = (bool) preg_match('#^https?://#i', $hop);
            $newUrl = $isAbsolute || str_starts_with($hop, '/') ? $hop : '/'.$hop;
            $newPath = $hopPath;
        }

        // Đích đã bị gỡ hoặc thuộc nhánh hub đã tắt: không chuyển hướng tới trang 404.
        if (! $isAbsolute && ! $this->isLiveSeoPath($newPath)) {
            $resolver = app(InternalLinkResolver::class);
            if ($resolver->available()) {
                $live = $resolver->resolve($newUrl);
                if ($live === null) {
                    return null;
                }
                if ($live !== $newUrl && $this->pathOf($live) !== $path) {
                    $newUrl = $live;
                }
            }
        }

        return $newUrl;
    }

    /** Tra theo index url_old rồi so khớp chính xác hoa/thường. */
    private function lookup(string $path): ?string
    {
        $candidates = [$path, ltrim($path, '/')];
        $rows = SeoRedirect::query()->whereIn('url_old', $candidates)->get(['url_old', 'url_new']);
        foreach ($rows as $row) {
            if (in_array((string) $row->url_old, $candidates, true) && filled($row->url_new)) {
                return (string) $row->url_new;
            }
        }

        return null;
    }

    private function pathOf(string $url): string
    {
        $path = preg_match('#^https?://#i', $url) ? (string) parse_url($url, PHP_URL_PATH) : $url;

        return '/'.trim($path, '/');
    }

    private function isLiveSeoPath(string $path): bool
    {
        if (! SchemaMemo::hasTable('seo_entry_translations')) {
            return false;
        }
        [$locale, $segments] = UrlPath::cleanRequestPathWithLocale(ltrim($path, '/'));
        if ($segments === []) {
            return false;
        }
        $languageId = Language::idByCode($locale ?: Language::defaultCode());
        if (! $languageId) {
            return false;
        }
        $slug = implode('/', $segments);

        return SeoEntryTranslation::query()
            ->where('language_id', $languageId)
            ->whereIn('slug_full', ['/'.$slug, $slug])
            ->where('status', 'published')
            ->exists();
    }
}
