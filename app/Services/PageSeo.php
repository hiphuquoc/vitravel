<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Language;
use App\Models\SeoEntry;
use App\Models\SeoEntryTranslation;
use App\Support\ProjectContext;
use App\Support\SchemaMemo;
use App\Support\UrlPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ngữ cảnh SEO của trang public đang render: title, description, canonical,
 * robots, hreflang, Open Graph. Một nguồn duy nhất cho layouts/app.blade.php.
 */
final class PageSeo
{
    private ?SeoEntry $entry = null;

    private ?SeoEntryTranslation $translation = null;

    private bool $fallbackRoute = false;

    private bool $noindex = false;

    private ?string $image = null;

    private ?string $type = null;

    /** @var array<int, list<string>> */
    private static array $localeMemo = [];

    public function bindEntry(SeoEntry $entry, ?SeoEntryTranslation $translation): void
    {
        $this->entry = $entry;
        $this->translation = $translation;
    }

    public function entry(): ?SeoEntry
    {
        return $this->entry;
    }

    /** Trang được phục vụ qua soft-route, không có bản ghi SEO khớp URL. */
    public function markFallbackRoute(): void
    {
        $this->fallbackRoute = true;
    }

    public function noindex(): void
    {
        $this->noindex = true;
    }

    /** Trang lỗi: bỏ ngữ cảnh SEO của entry đã resolve. */
    public function error(): void
    {
        $this->entry = null;
        $this->translation = null;
        $this->image = null;
        $this->type = null;
        $this->noindex = true;
    }

    public function image(?string $url): void
    {
        $url = trim((string) $url);
        if ($url !== '' && $this->image === null) {
            $this->image = $url;
        }
    }

    public function type(string $type): void
    {
        $this->type = $type;
    }

    /**
     * Locale được phép index của project: locale mặc định + locale có ít nhất
     * một trang nội dung (không phải hub) đã xuất bản.
     *
     * @return list<string>
     */
    public static function indexableLocales(?int $projectId = null): array
    {
        $projectId ??= ProjectContext::id();
        $default = Language::defaultCode();
        if (! $projectId) {
            return [$default];
        }
        if (isset(self::$localeMemo[$projectId])) {
            return self::$localeMemo[$projectId];
        }

        $compute = static function () use ($projectId, $default): array {
            if (! SchemaMemo::hasTable('seo_entry_translations') || ! SchemaMemo::hasTable('seo_entries')) {
                return [$default];
            }

            $hubs = array_keys(array_filter(
                (array) config('seo.types', []),
                static fn ($cfg): bool => is_array($cfg) && ! empty($cfg['hub']),
            ));

            $project = ProjectContext::id() === $projectId ? ProjectContext::get() : \App\Models\Project::query()->find($projectId);
            $disabled = $project ? \App\Support\HubRegistry::disabledReferences($project) : [];

            $ids = DB::table('seo_entry_translations as t')
                ->join('seo_entries as e', 'e.id', '=', 't.seo_entry_id')
                ->where('t.project_id', $projectId)
                ->where('t.status', 'published')
                ->whereNotIn('e.type', $hubs)
                ->where('t.slug_full', 'not like', '/\_\_%')
                ->when($disabled !== [], function ($q) use ($disabled): void {
                    foreach ($disabled as $type => $set) {
                        if ($set === true) {
                            $q->where('e.type', '!=', $type);
                        } elseif ($set !== []) {
                            $q->where(fn ($w) => $w->where('e.type', '!=', $type)->orWhereNotIn('e.reference_id', array_keys($set)));
                        }
                    }
                })
                ->distinct()
                ->pluck('t.language_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $translated = TranslatedContent::map($projectId);
            if ($translated !== null) {
                $ids = array_values(array_intersect($ids, array_keys($translated)));
            }

            $codes = [$default];
            foreach (Language::active() as $lang) {
                if (in_array((int) $lang->id, $ids, true)) {
                    $codes[] = (string) $lang->code;
                }
            }

            return array_values(array_unique($codes));
        };

        $codes = app()->runningInConsole()
            ? $compute()
            : Cache::remember('seo:indexable_locales:'.$projectId, 600, $compute);

        return self::$localeMemo[$projectId] = array_values(array_map('strval', (array) $codes));
    }

    public static function forgetIndexableLocales(?int $projectId): void
    {
        if (! $projectId) {
            return;
        }
        unset(self::$localeMemo[$projectId], self::$emptyHubMemo[$projectId], self::$emptyCategoryMemo[$projectId]);
        TranslatedContent::forget($projectId);
        Cache::forget('seo:indexable_locales:'.$projectId);
        Cache::forget('seo:empty_hubs:'.$projectId);
        Cache::forget('seo:empty_categories:'.$projectId);
    }

    /** @var array<int, array<string, array<int, true>>> */
    private static array $emptyCategoryMemo = [];

    /**
     * Trang danh mục không có mục nào được xuất bản: noindex và bỏ khỏi sitemap.
     *
     * @return array<string, array<int, true>> type => [reference_id => true]
     */
    public static function emptyCategories(?int $projectId = null): array
    {
        $projectId ??= ProjectContext::id();
        if (! $projectId) {
            return [];
        }
        if (isset(self::$emptyCategoryMemo[$projectId])) {
            return self::$emptyCategoryMemo[$projectId];
        }

        $compute = static function () use ($projectId): array {
            foreach (['packages', 'services', 'articles', 'countries', 'tour_categories', 'cruise_types',
                'service_categories', 'blog_categories', 'package_country', 'package_tour_category',
                'service_category_service'] as $table) {
                if (! SchemaMemo::hasTable($table)) {
                    return [];
                }
            }
            $published = static fn (string $table) => DB::table($table)
                ->where($table.'.project_id', $projectId)
                ->where($table.'.status', 'published');
            if (! $published('packages')->exists() && ! $published('services')->exists() && ! $published('articles')->exists()) {
                return [];
            }

            $tours = static fn () => $published('packages')->where('packages.type', 'tour');
            $used = [
                'country' => $tours()->whereNotNull('country_id')->distinct()->pluck('country_id')
                    ->merge($tours()->join('package_country as x', 'x.package_id', '=', 'packages.id')->distinct()->pluck('x.country_id')),
                'tour_category' => $tours()->join('package_tour_category as x', 'x.package_id', '=', 'packages.id')
                    ->distinct()->pluck('x.tour_category_id'),
                'service_category' => $published('services')->whereNotNull('service_category_id')->distinct()->pluck('service_category_id')
                    ->merge($published('services')->join('service_category_service as x', 'x.service_id', '=', 'services.id')
                        ->distinct()->pluck('x.service_category_id')),
                'blog_category' => $published('articles')->whereNotNull('blog_category_id')->distinct()->pluck('blog_category_id'),
            ];
            $tables = [
                'country' => 'countries',
                'tour_category' => 'tour_categories',
                'service_category' => 'service_categories',
                'blog_category' => 'blog_categories',
            ];

            $empty = [];
            foreach ($tables as $type => $table) {
                $has = array_flip(array_map('intval', $used[$type]->all()));
                foreach (DB::table($table)->where('project_id', $projectId)->pluck('id') as $id) {
                    if (! isset($has[(int) $id])) {
                        $empty[$type][(int) $id] = true;
                    }
                }
            }

            $cruiseSlugs = array_flip(array_map('strval', $published('packages')->where('type', 'cruise')
                ->whereNotNull('cruise_type')->distinct()->pluck('cruise_type')->all()));
            foreach (DB::table('cruise_types')->where('project_id', $projectId)->pluck('slug', 'id') as $id => $slug) {
                if (! isset($cruiseSlugs[(string) $slug])) {
                    $empty['cruise_type'][(int) $id] = true;
                }
            }

            return $empty;
        };

        $empty = app()->runningInConsole()
            ? $compute()
            : Cache::remember('seo:empty_categories:'.$projectId, 600, $compute);

        return self::$emptyCategoryMemo[$projectId] = (array) $empty;
    }

    /** Hub hoặc danh mục trống. */
    public static function isEmptyListing(string $type, int $referenceId): bool
    {
        if (str_ends_with($type, '_hub')) {
            return in_array($type, self::emptyHubs(), true);
        }

        return isset(self::emptyCategories()[$type][$referenceId]);
    }

    /** @var array<int, list<string>> */
    private static array $emptyHubMemo = [];

    /**
     * Hub không có nội dung xuất bản: không index và không đưa vào sitemap.
     *
     * @return list<string>
     */
    public static function emptyHubs(?int $projectId = null): array
    {
        $projectId ??= ProjectContext::id();
        if (! $projectId) {
            return [];
        }
        if (isset(self::$emptyHubMemo[$projectId])) {
            return self::$emptyHubMemo[$projectId];
        }

        $compute = static function () use ($projectId): array {
            foreach (['packages', 'services', 'articles'] as $table) {
                if (! SchemaMemo::hasTable($table)) {
                    return [];
                }
            }
            $published = static fn (string $table) => DB::table($table)->where('project_id', $projectId)->where('status', 'published');
            $packages = $published('packages')->distinct()->pluck('type')->all();
            $clusters = $published('services')->distinct()->pluck('cluster')->all();
            $hasArticles = $published('articles')->exists();
            if ($packages === [] && $clusters === [] && ! $hasArticles) {
                return [];
            }

            $empty = [];
            if (! in_array('tour', $packages, true)) {
                $empty[] = 'tours_hub';
            }
            if (! in_array('cruise', $packages, true)) {
                $empty[] = 'cruises_hub';
            }
            if (! $hasArticles) {
                $empty[] = 'guide_hub';
            }
            foreach ((array) config('services_catalog.hub_to_cluster', []) as $hub => $cluster) {
                if (! in_array($cluster, $clusters, true)) {
                    $empty[] = (string) $hub;
                }
            }

            return $empty;
        };

        $hubs = app()->runningInConsole()
            ? $compute()
            : Cache::remember('seo:empty_hubs:'.$projectId, 600, $compute);

        return self::$emptyHubMemo[$projectId] = array_values(array_map('strval', (array) $hubs));
    }

    public static function isLiveTranslation(?SeoEntryTranslation $t): bool
    {
        if (! $t || $t->status !== 'published') {
            return false;
        }
        $path = ltrim((string) $t->slug_full, '/');

        return $path !== '' && ! str_starts_with($path, '__trashed-') && ! str_starts_with($path, '__orphaned-');
    }

    /** Bản dịch SEO đúng locale của trang hiện tại (không fallback ngôn ngữ khác). */
    public function exactTranslation(?string $locale = null): ?SeoEntryTranslation
    {
        if (! $this->entry) {
            return null;
        }
        $t = $this->entry->translationExact($locale ?? app()->getLocale());

        return self::isLiveTranslation($t) ? $t : null;
    }

    /**
     * Path của trang hiện tại ở locale khác, hoặc null nếu locale đó không có bản dịch.
     */
    public function pathForLocale(string $locale): ?string
    {
        if ($this->entry) {
            $t = $this->exactTranslation($locale);

            return $t ? seo_url((string) $t->slug_full, $locale) : null;
        }
        if ($this->fallbackRoute) {
            return null;
        }

        [, $segments] = UrlPath::cleanRequestPathWithLocale(rawurldecode(request()->path()));
        $prefix = $locale === default_locale() ? '' : '/'.$locale;
        $rest = implode('/', $segments);

        return $rest === '' ? ($prefix === '' ? '/' : $prefix) : $prefix.'/'.$rest;
    }

    private function hasTranslatedContent(string $locale): bool
    {
        if (! $this->entry || $locale === default_locale()) {
            return true;
        }
        $id = Language::idByCode($locale);
        $type = (string) ($this->entry->type ?: $this->entry->reference_type);

        return $id !== null && TranslatedContent::has($type, (int) $this->entry->reference_id, (int) $id);
    }

    /**
     * @param  array<string, string>  $sections  Nội dung section đã escape từ Blade.
     * @return array<string, mixed>
     */
    public function build(array $sections): array
    {
        $locale = app()->getLocale();
        $exact = $this->exactTranslation();
        $indexableLocales = self::indexableLocales();

        $title = self::plain($sections['title'] ?? '');
        $description = self::plain($sections['meta_description'] ?? '');

        if ($exact) {
            $seoTitle = self::clean(apply_site_brand((string) $exact->seo_title));
            $isDefaultTitle = $seoTitle === self::clean(apply_site_brand((string) $exact->title));
            if ($seoTitle !== '' && ($title === '' || ! $isDefaultTitle)) {
                // Title đã có hậu tố thương hiệu riêng thì giữ nguyên.
                $title = str_contains($seoTitle, ' | ') ? $seoTitle : seo_page_title($seoTitle);
            }
            $seoDescription = self::clean(apply_site_brand((string) ($exact->seo_description ?: $exact->description)));
            if ($seoDescription !== '' && (mb_strlen($seoDescription) >= 20 || $description === '')) {
                $description = $seoDescription;
            }
        }

        if ($title === '') {
            $title = seo_home_title();
        }
        if ($description === '') {
            $description = seo_default_description();
        } elseif (mb_strlen($description) < 20) {
            // Mô tả placeholder quá ngắn: ghép tiêu đề trang với mô tả mặc định.
            $pageName = trim(explode(' | ', $title)[0]);
            $description = trim($pageName.'. '.seo_default_description(), '. ');
        }
        $description = self::truncate($description, 360);

        $canonical = canonical_url();
        $customCanonical = trim((string) ($exact?->canonical_url ?? ''));
        if ($customCanonical !== '') {
            $canonical = self::absolute($customCanonical);
        }

        $indexable = ! $this->noindex
            && ! $this->fallbackRoute
            && in_array($locale, $indexableLocales, true)
            && (! $this->entry || ($exact !== null && $this->entry->is_indexable !== false))
            && (! $this->translation || self::isLiveTranslation($this->translation))
            && (! $this->entry || ! self::isEmptyListing((string) $this->entry->type, (int) $this->entry->reference_id))
            && $this->hasTranslatedContent($locale);

        $alternates = [];
        if ($indexable && $customCanonical === '') {
            foreach ($indexableLocales as $code) {
                if (! $this->hasTranslatedContent($code)) {
                    continue;
                }
                $path = $this->pathForLocale($code);
                if ($path === null) {
                    continue;
                }
                $lang = Language::byCode($code);
                $alternates[(string) ($lang?->hreflang ?: $code)] = self::absolute($path);
            }
            if (count($alternates) > 1) {
                $defaultPath = $this->pathForLocale(default_locale());
                if ($defaultPath !== null) {
                    $alternates['x-default'] = self::absolute($defaultPath);
                }
            } else {
                $alternates = [];
            }
        }

        $image = $this->resolveImage(self::plain($sections['og_image'] ?? ''));
        $lang = Language::byCode($locale);
        $ogLocale = (string) ($lang?->og_locale ?: config("seo.site.locales.{$locale}", config('seo.site.locale_default', 'vi_VN')));

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $this->noindex ? null : $canonical,
            'robots' => $indexable ? 'index, follow, max-image-preview:large' : 'noindex, follow',
            'alternates' => $alternates,
            'image' => $image,
            'og_locale' => $ogLocale,
            'og_type' => $this->type ?? 'website',
            'site_name' => site_brand(),
            'twitter_site' => trim((string) config('seo.site.twitter_site', '')) ?: null,
            'published' => ($this->type ?? '') === 'article' ? $this->publishedAt() : '',
            'modified' => ($this->type ?? '') === 'article' ? $this->modifiedAt() : '',
        ];
    }

    private function publishedAt(): string
    {
        $value = $this->translation?->published_at ?? $this->entry?->published_at ?? $this->translation?->created_at;

        return $value ? date('c', strtotime((string) $value)) : '';
    }

    private function modifiedAt(): string
    {
        $value = $this->translation?->updated_at ?? $this->entry?->updated_at;

        return $value ? date('c', strtotime((string) $value)) : '';
    }

    private function resolveImage(string $fromSection): ?string
    {
        $override = trim((string) ($this->translation?->og_image_override ?? ''));
        if ($override !== '' && (str_starts_with($override, '/') || preg_match('#^https?://#i', $override))) {
            return self::absolute($override);
        }
        if ($this->entry?->og_image_id) {
            $url = media_url($this->entry->ogImage, 'lg');
            if ($url) {
                return self::absolute($url);
            }
        }
        if ($fromSection !== '') {
            return self::absolute($fromSection);
        }
        if ($this->image !== null) {
            return self::absolute($this->image);
        }

        $logo = site_logo_url();
        if (is_string($logo) && $logo !== '' && ! \App\Support\Share\ShareCard::isWeakSource($logo)) {
            return self::absolute($logo);
        }

        return $this->defaultImage();
    }

    /** Ảnh chia sẻ mặc định: slide trang chủ, banner điểm đến hoặc ảnh bìa tour của project. */
    private function defaultImage(): ?string
    {
        $project = \App\Support\ProjectContext::get();
        if (! $project || app()->runningInConsole()) {
            return null;
        }
        $stamp = \App\Support\HtmlCacheInvalidator::invalidatedAt(HtmlCacheService::projectCacheNamespace((string) $project->code));
        $url = Cache::remember('seo:og_default8:'.$project->id.':'.$stamp, 3600, static function (): string {
            $candidates = [];
            $desktop = [];
            $mobile = [];
            foreach (\App\Models\HomeSlide::query()->active()->with(['image', 'imageMobile'])->limit(8)->get() as $slide) {
                $wide = $slide->imageUrl('lg');
                if (is_string($wide) && $wide !== '') {
                    if (str_contains($wide, 'mobile') && ! str_contains($wide, 'desktop')) {
                        $mobile[] = $wide;
                    } else {
                        $desktop[] = $wide;
                    }
                }
                $narrow = $slide->imageMobileUrl('lg');
                if (is_string($narrow) && $narrow !== '' && $narrow !== $wide) {
                    $mobile[] = $narrow;
                }
            }
            $candidates = array_merge($desktop, $mobile);
            $country = \App\Models\Country::query()->active()->whereNotNull('banner_media_id')->with('banner')->first();
            $candidates[] = $country?->bannerUrl('lg');
            $serviceCategory = \App\Models\ServiceCategory::query()->active()->whereNotNull('cover_media_id')->with('cover')->first();
            $candidates[] = $serviceCategory?->coverUrl('lg');
            foreach (\App\Models\TourCategory::query()->where('is_active', true)->orderBy('sort')->limit(12)->get() as $tourCategory) {
                $candidates[] = $tourCategory->coverUrl('lg');
            }
            $candidates = array_merge($candidates, self::coverUrls(\App\Models\Package::query()->published()->orderBy('sort')->limit(40)->get()));
            $articleCovers = self::coverUrls(\App\Models\Article::query()->published()->orderByDesc('published_at')->limit(24)->get());
            usort($articleCovers, static fn (string $left, string $right): int => self::shareCoverScore($right) <=> self::shareCoverScore($left));
            $candidates = array_merge($candidates, $articleCovers);
            $candidates = array_merge($candidates, self::coverUrls(\App\Models\Service::query()->published()->orderBy('sort')->limit(12)->get()));
            foreach ($candidates as $candidate) {
                if (is_string($candidate) && $candidate !== '' && ! str_contains($candidate, 'crawler-gallery')) {
                    $readable = \App\Support\Share\ShareImage::from($candidate);
                    if ($readable !== '') {
                        return $readable;
                    }
                }
            }
            $owned = \App\Support\Share\OwnedShareImage::first();
            if ($owned !== '') {
                return $owned;
            }

            return '';
        });

        return $url !== '' ? self::absolute($url) : null;
    }

    /** Ảnh phong cảnh điểm đến được ưu tiên hơn ảnh hướng dẫn, sân bay hoặc infographic. */
    public static function shareCoverScore(string $url): int
    {
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?: $url));
        $score = 0;
        foreach (['ninh-kieu', 'cho-noi', 'dia-diem', 'vinh', 'loop', 'deo', 'thac', 'xuan-huong'] as $token) {
            if (self::pathHasToken($path, $token)) {
                $score += 8;
            }
        }
        foreach (['can-tho', 'da-lat', 'ha-long', 'ha-giang', 'rach-gia', 'phu-quoc', 'cat-ba', 'sa-pa', 'mui-ne'] as $token) {
            if (self::pathHasToken($path, $token)) {
                $score += 3;
            }
        }
        $landmark = self::pathHasToken($path, 'ninh-kieu') || self::pathHasToken($path, 'loop') || self::pathHasToken($path, 'dia-diem') || self::pathHasToken($path, 'vinh');
        foreach (['san-bay', 'so-che', 'ca-phe', 'benh-vien', 'tim-viec', 'nganh-nghe', 'viec-lam', 'spa', 'khach-san', 'gia-ve'] as $token) {
            if (self::pathHasToken($path, $token)) {
                $score -= 10;
            }
        }
        if (! $landmark && (self::pathHasToken($path, 'cach-di') || self::pathHasToken($path, 'ha-noi'))) {
            $score -= 10;
        }

        return $score;
    }

    private static function pathHasToken(string $path, string $token): bool
    {
        return (bool) preg_match('/(?:^|[^a-z0-9])'.preg_quote($token, '/').'(?:[^a-z0-9]|$)/', $path);
    }

    /**
     * @param  iterable<int, object>  $rows
     * @return list<string>
     */
    private static function coverUrls(iterable $rows): array
    {
        $urls = [];
        foreach ($rows as $row) {
            if (! is_object($row) || ! method_exists($row, 'coverUrl')) {
                continue;
            }
            $url = $row->coverUrl('lg');
            if (is_string($url) && $url !== '') {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    private static function absolute(string $url): string
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (str_starts_with($url, '//')) {
            return 'https:'.$url;
        }
        $path = ltrim($url, '/');

        return site_base_url().($path === '' ? '' : '/'.$path);
    }

    private static function plain(string $escaped): string
    {
        return self::clean(html_entity_decode($escaped, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function clean(string $text): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ' ', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function truncate(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $space = mb_strrpos($cut, ' ');

        $cut = $space !== false && $space > $max * 0.6 ? mb_substr($cut, 0, $space) : $cut;

        return preg_replace('/[\s,;:\-–—]+$/u', '', $cut).'…';
    }
}
