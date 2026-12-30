<?php

declare(strict_types=1);

namespace App\Services\Sitemap;

use App\Models\Article;
use App\Models\BlogCategory;
use App\Models\Country;
use App\Models\CruiseType;
use App\Models\Language;
use App\Models\Package;
use App\Models\Project;
use App\Models\SeoEntryTranslation;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaticPage;
use App\Models\TeamMember;
use App\Models\TourCategory;
use App\Services\PageSeo;
use App\Services\SeoService;
use App\Support\HubRegistry;
use App\Support\ProjectContext;
use App\Support\ProjectHostResolver;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Sinh sitemap XML theo project (multi-tenant), ưu tiên ngôn ngữ.
 *
 * Cây file / URL:
 *   sitemaps/{projectCode}/sitemap.xml                 → index phẳng trỏ thẳng tới mọi urlset
 *   sitemaps/{projectCode}/sitemap/{lang}.xml          → index riêng của một locale (tùy chọn)
 *   sitemaps/{projectCode}/sitemap/{lang}/pages.xml    → urlset trang cứng
 *   sitemaps/{projectCode}/sitemap/{lang}/{type}-{n}.xml
 */
final class SitemapGenerator
{
    /** SEO type → model nội dung phải còn tồn tại và đang xuất bản. */
    private const ENTITY_MODELS = [
        'country' => Country::class,
        'package_tour' => Package::class,
        'package_cruise' => Package::class,
        'tour_category' => TourCategory::class,
        'cruise_type' => CruiseType::class,
        'blog_category' => BlogCategory::class,
        'article' => Article::class,
        'team_member' => TeamMember::class,
        'service_category' => ServiceCategory::class,
        'service' => Service::class,
        'static_page' => StaticPage::class,
    ];

    /** @var array<string, true> */
    private array $written = [];

    /** @var array<string, true> */
    private array $seen = [];

    public function __construct(private readonly SeoService $seo) {}

    /**
     * @return array{locales: int, types: int, files: int, urls: int}
     */
    public function generateForProject(Project $project, ?string $baseUrl = null): array
    {
        return ProjectContext::run($project, function () use ($project, $baseUrl): array {
            $this->ensureStorageRoot();
            $this->written = [];

            $baseUrl = rtrim($baseUrl ?: $this->resolveBaseUrl($project), '/');
            $root = $this->projectRoot($project);
            $disk = $this->disk();
            $this->ensureRelativeDir($disk, $root.'/sitemap');

            $stats = ['locales' => 0, 'types' => 0, 'files' => 0, 'urls' => 0];
            $mainEntries = [];
            $typesSeen = [];
            $this->seen = [];

            PageSeo::forgetIndexableLocales((int) $project->id);
            foreach ($this->activeLocales() as $locale) {
                $languageId = Language::idByCode($locale);
                $langDir = $root.'/sitemap/'.$locale;
                $langIndexEntries = [];

                // Trang cứng theo từng locale (không phụ thuộc language_id DB)
                $pagesUrls = $this->buildStaticUrlsForLocale($baseUrl, $locale);
                if ($pagesUrls !== []) {
                    $this->writeAtomic($disk, $langDir.'/pages.xml', SitemapXml::urlset($pagesUrls));
                    $stats['files']++;
                    $stats['urls'] += count($pagesUrls);
                    $langIndexEntries[] = ['loc' => $baseUrl.'/sitemap/'.$locale.'/pages.xml'];
                }

                if ($languageId) {
                    foreach ($this->sitemapTypes() as $type) {
                        $chunks = $this->writeTypeLanguageChunks(
                            $disk,
                            $root,
                            $baseUrl,
                            $type,
                            $locale,
                            (int) $languageId,
                            $stats,
                        );

                        if ($chunks === []) {
                            continue;
                        }

                        $typesSeen[$type] = true;
                        foreach ($chunks as $i => $lastmod) {
                            $langIndexEntries[] = [
                                'loc' => $baseUrl.'/sitemap/'.$locale.'/'.$type.'-'.$i.'.xml',
                                'lastmod' => $lastmod,
                            ];
                        }
                    }
                }

                if ($langIndexEntries === []) {
                    continue;
                }

                // Index theo ngôn ngữ vẫn được giữ để nộp riêng, nhưng index gốc
                // trỏ thẳng tới urlset (chuẩn sitemap không cho phép index lồng index).
                $this->writeAtomic(
                    $disk,
                    $root.'/sitemap/'.$locale.'.xml',
                    SitemapXml::sitemapIndex($langIndexEntries),
                );
                $stats['files']++;
                $stats['locales']++;
                array_push($mainEntries, ...$langIndexEntries);
            }

            $stats['types'] = count($typesSeen);
            $this->writeAtomic($disk, $root.'/sitemap.xml', SitemapXml::sitemapIndex($mainEntries));
            $stats['files']++;

            $this->pruneStaleFiles($project, $disk, $root);

            return $stats;
        });
    }

    /**
     * @return list<string>
     */
    public function sitemapTypes(): array
    {
        $configured = config('sitemap.types');
        $all = array_keys(config('seo.types', []));

        if (! is_array($configured) || $configured === []) {
            return $this->expandSitemapTypes($all);
        }

        if (array_is_list($configured)) {
            return $this->expandSitemapTypes(array_values(array_intersect($all, array_map('strval', $configured))));
        }

        $out = [];
        foreach ($all as $type) {
            if (($configured[$type] ?? true) === false) {
                continue;
            }
            $out[] = $type;
        }

        return $this->expandSitemapTypes($out);
    }

    /**
     * @param  list<string>  $types
     * @return list<string>
     */
    private function expandSitemapTypes(array $types): array
    {
        if (! (bool) config('sitemap.split_service_by_cluster', true)) {
            return $types;
        }

        $clusters = array_keys(config('services_catalog.clusters', []));
        $expanded = [];

        foreach ($types as $type) {
            if ($type === 'service') {
                foreach ($clusters as $cluster) {
                    $expanded[] = 'service_'.$cluster;
                }

                continue;
            }

            if ($type === 'service_category') {
                foreach ($clusters as $cluster) {
                    $expanded[] = 'service_category_'.$cluster;
                }

                continue;
            }

            $expanded[] = $type;
        }

        return $expanded;
    }

    /**
     * @return array{seo_type: string, cluster: ?string, reference_class: ?class-string}
     */
    private function resolveSitemapTypeFilter(string $type): array
    {
        $clusters = config('services_catalog.clusters', []);

        if (str_starts_with($type, 'service_category_')) {
            $cluster = substr($type, strlen('service_category_'));
            if (isset($clusters[$cluster])) {
                return [
                    'seo_type' => 'service_category',
                    'cluster' => $cluster,
                    'reference_class' => ServiceCategory::class,
                ];
            }
        }

        if (str_starts_with($type, 'service_')) {
            $cluster = substr($type, strlen('service_'));
            if (isset($clusters[$cluster])) {
                return [
                    'seo_type' => 'service',
                    'cluster' => $cluster,
                    'reference_class' => Service::class,
                ];
            }
        }

        return ['seo_type' => $type, 'cluster' => null, 'reference_class' => null];
    }

    public function projectRoot(Project $project): string
    {
        $code = preg_replace('/[^a-z0-9_-]/i', '-', (string) $project->code) ?: 'project';
        $code = trim(strtolower($code), '-') ?: 'project';
        $root = trim((string) config('sitemap.root', ''), '/');

        return $root !== '' ? $root.'/'.$code : $code;
    }

    /**
     * Đường dẫn đọc file (ưu tiên path mới, fallback path cũ khi migrate).
     *
     * @return list<string>
     */
    public function storagePathCandidates(Project $project, string $requestPath): array
    {
        $requestPath = ltrim($requestPath, '/');
        $primary = $this->storagePathFor($project, $requestPath);
        $code = basename(str_replace('\\', '/', $this->projectRoot($project)));

        return array_values(array_unique([
            $primary,
            'sitemaps/'.$code.'/'.$requestPath,
        ]));
    }

    public function resolveBaseUrl(Project $project): string
    {
        return ProjectHostResolver::canonicalBaseUrl($project);
    }

    public function hasSitemap(Project $project): bool
    {
        $disk = $this->disk();
        foreach ($this->storagePathCandidates($project, 'sitemap.xml') as $candidate) {
            if ($disk->exists($candidate) || Storage::disk('local')->exists($candidate)) {
                return true;
            }
        }

        return false;
    }

    /** Xóa file sitemap cũ không còn thuộc cây vừa sinh (kể cả bản legacy). */
    private function pruneStaleFiles(Project $project, \Illuminate\Contracts\Filesystem\Filesystem $disk, string $root): void
    {
        foreach ($disk->allFiles($root) as $file) {
            if (! isset($this->written[$file]) && str_ends_with($file, '.xml')) {
                $disk->delete($file);
            }
        }

        $legacyRoot = 'sitemaps/'.basename($root);
        if ($legacyRoot !== $root && $disk->exists($legacyRoot)) {
            $disk->deleteDirectory($legacyRoot);
        }

        if ((string) config('sitemap.disk', 'sitemap') !== 'local') {
            $legacy = Storage::disk('local');
            if ($legacy->exists($legacyRoot)) {
                $legacy->deleteDirectory($legacyRoot);
            }
        }
    }

    public function storagePathFor(Project $project, string $requestPath): string
    {
        $requestPath = ltrim($requestPath, '/');
        if ($requestPath === '' || str_contains($requestPath, '..')) {
            return $this->projectRoot($project).'/sitemap.xml';
        }

        return $this->projectRoot($project).'/'.$requestPath;
    }

    /**
     * @return list<string>
     */
    private function activeLocales(): array
    {
        $fromDb = Language::active()->pluck('code')->filter()->values()->all();
        if ($fromDb !== []) {
            // Chỉ locale có nội dung thật — khớp với robots/hreflang của PageSeo.
            return PageSeo::indexableLocales();
        }

        return collect(config('language.list', []))
            ->filter(fn ($row) => ! empty($row['is_active']) && ! empty($row['code']))
            ->pluck('code')
            ->map(fn ($c) => (string) $c)
            ->values()
            ->all();
    }

    /**
     * @return list<array{loc: string, lastmod: string, changefreq: string, priority: string}>
     */
    private function buildStaticUrlsForLocale(string $baseUrl, string $locale): array
    {
        $paths = config('sitemap.static_paths', []);
        if (! is_array($paths) || $paths === []) {
            return [];
        }

        $defaultLocale = Language::defaultCode();
        $urls = [];

        foreach ($paths as $row) {
            $path = (string) ($row['path'] ?? '');
            if ($path === '' || ($path === '/doi-ngu' && ! HubRegistry::isEnabled('team_hub'))) {
                continue;
            }

            $isHome = ($path === '/');
            if ($locale === $defaultLocale) {
                $prefixed = $path;
            } elseif ($isHome) {
                $prefixed = '/'.$locale;
            } else {
                $prefixed = '/'.$locale.$path;
            }

            $loc = $baseUrl.($prefixed === '/' ? '/' : $prefixed);
            if (isset($this->seen[$loc])) {
                continue;
            }
            $this->seen[$loc] = true;

            $urls[] = [
                'loc' => $loc,
                'changefreq' => (string) ($row['changefreq'] ?? config('sitemap.defaults.changefreq', 'weekly')),
                'priority' => (string) ($row['priority'] ?? config('sitemap.priority_by_type.pages', '0.9')),
            ];
        }

        return $urls;
    }

    /**
     * @param  array{locales: int, types: int, files: int, urls: int}  $stats
     * @return array<int, string|null> số chunk => lastmod mới nhất
     */
    private function writeTypeLanguageChunks(
        $disk,
        string $root,
        string $baseUrl,
        string $type,
        string $locale,
        int $languageId,
        array &$stats,
    ): array {
        if (! Schema::hasTable('seo_entry_translations') || ! Schema::hasTable('seo_entries')) {
            return [];
        }

        $max = max(1, (int) config('sitemap.max_urls_per_file', 1000));
        $langDir = $root.'/sitemap/'.$locale;

        $changefreq = (string) config('sitemap.defaults.changefreq', 'weekly');
        $priority = (string) (
            config("sitemap.priority_by_type.{$type}")
            ?? (str_starts_with($type, 'service_category_')
                ? config('sitemap.priority_by_type.service_category')
                : (str_starts_with($type, 'service_')
                    ? config('sitemap.priority_by_type.service')
                    : null))
            ?? config('sitemap.defaults.priority', '0.8')
        );

        ['seo_type' => $seoType, 'cluster' => $cluster, 'reference_class' => $referenceClass] = $this->resolveSitemapTypeFilter($type);
        if (str_ends_with($seoType, '_hub') && in_array($seoType, PageSeo::emptyHubs(), true)) {
            return [];
        }
        $hub = HubRegistry::hubForType($seoType, $cluster);
        if ($hub !== null && ! HubRegistry::isEnabled($hub)) {
            return [];
        }
        $disabledClusters = $cluster === null && in_array($seoType, ['service', 'service_category'], true)
            ? HubRegistry::disabledClusters() : [];
        $model = $referenceClass ?? (self::ENTITY_MODELS[$seoType] ?? null);
        $modelInstance = $model ? new $model : null;
        $modelTable = $modelInstance?->getTable();
        if ($modelTable !== null && ! Schema::hasTable($modelTable)) {
            $modelInstance = null;
        }
        $statusColumn = null;
        if ($modelInstance !== null && ! $modelInstance instanceof StaticPage) {
            $statusColumn = Schema::hasColumn($modelTable, 'is_active')
                ? 'is_active'
                : (Schema::hasColumn($modelTable, 'status') ? 'status' : null);
        }

        $emptyIds = array_keys(PageSeo::emptyCategories()[$seoType] ?? []);

        $onlyIds = null;
        $translated = $locale !== Language::defaultCode() && $seoType !== 'static_page' ? \App\Services\TranslatedContent::map() : null;
        if ($translated !== null) {
            $set = $translated[$languageId][$seoType] ?? null;
            if ($set === null || $set === []) {
                return [];
            }
            if (is_array($set)) {
                $onlyIds = array_keys($set);
            }
        }

        $chunks = [];
        $buffer = [];
        $flush = function () use (
            &$buffer,
            &$chunks,
            &$stats,
            $disk,
            $langDir,
            $type,
        ): void {
            if ($buffer === []) {
                return;
            }
            $page = count($chunks) + 1;
            $dates = array_filter(array_column($buffer, 'lastmod'));
            $chunks[$page] = $dates === [] ? null : max($dates);
            $this->writeAtomic($disk, $langDir.'/'.$type.'-'.$page.'.xml', SitemapXml::urlset($buffer));
            $stats['files']++;
            $stats['urls'] += count($buffer);
            $buffer = [];
        };

        SeoEntryTranslation::query()
            ->withoutGlobalScopes()
            ->where('project_id', ProjectContext::id())
            ->where('language_id', $languageId)
            ->where('status', 'published')
            ->whereNotNull('slug_full')
            ->where('slug_full', '!=', '')
            ->where(fn ($q) => $q->whereNull('canonical_url')->orWhere('canonical_url', ''))
            ->whereHas('seoEntry', function ($q) use ($seoType, $cluster, $modelInstance, $modelTable, $statusColumn, $emptyIds, $disabledClusters, $onlyIds): void {
                $q->withoutGlobalScopes()
                    ->where('type', $seoType)
                    ->where('is_indexable', true);
                if ($onlyIds !== null) {
                    $q->whereIn('reference_id', $onlyIds);
                }
                if ($emptyIds !== []) {
                    $q->whereNotIn('reference_id', $emptyIds);
                }

                if ($modelInstance === null) {
                    return;
                }

                $q->whereIn('reference_type', array_unique([$modelInstance->getMorphClass(), $modelInstance::class]))
                    ->whereExists(function ($sub) use ($cluster, $modelTable, $statusColumn, $seoType, $disabledClusters): void {
                        $sub->selectRaw('1')
                            ->from($modelTable)
                            ->whereColumn($modelTable.'.id', 'seo_entries.reference_id')
                            ->where($modelTable.'.project_id', ProjectContext::id());
                        if ($cluster !== null) {
                            $sub->where($modelTable.'.cluster', $cluster);
                        }
                        if ($disabledClusters !== []) {
                            $sub->whereNotIn($modelTable.'.cluster', $disabledClusters);
                        }
                        if ($statusColumn === 'is_active') {
                            $sub->where($modelTable.'.is_active', true);
                        } elseif ($statusColumn === 'status') {
                            $sub->where($modelTable.'.status', 'published');
                        }
                        if ($seoType === 'static_page') {
                            $sub->whereIn($modelTable.'.template', [
                                'about', 've-chung-toi', 'contact', 'lien-he', 'customize', 'thiet-ke-tour-rieng',
                                'team', 'doi-ngu', 'reviews', 'cam-nhan-khach-hang', 'gallery', 'thu-vien-khoanh-khac',
                                'videos', 'video-trai-nghiem',
                            ]);
                        }
                    });
            })
            ->orderBy('id')
            ->select(['id', 'slug_full', 'updated_at', 'published_at'])
            ->chunkById(500, function ($rows) use (
                &$buffer,
                $flush,
                $max,
                $baseUrl,
                $locale,
                $changefreq,
                $priority,
            ): void {
                foreach ($rows as $row) {
                    $slugFull = ltrim((string) $row->slug_full, '/');
                    if ($slugFull === ''
                        || str_starts_with($slugFull, '__trashed-')
                        || str_starts_with($slugFull, '__orphaned-')) {
                        continue;
                    }

                    $path = $this->seo->publicUrl($row, $locale);
                    if ($path === '#' || $path === '') {
                        continue;
                    }

                    $loc = $baseUrl.'/'.ltrim($path, '/');
                    if (isset($this->seen[$loc])) {
                        continue;
                    }
                    $this->seen[$loc] = true;

                    $lastmod = $this->formatLastmod($row->updated_at ?? $row->published_at);

                    $buffer[] = [
                        'loc' => $loc,
                        'lastmod' => $lastmod,
                        'changefreq' => $changefreq,
                        'priority' => $priority,
                    ];

                    if (count($buffer) >= $max) {
                        $flush();
                    }
                }
            });

        $flush();

        return $chunks;
    }

    private function formatLastmod(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('c');
        }

        if (is_string($value) && $value !== '') {
            $ts = strtotime($value);

            return $ts ? date('c', $ts) : null;
        }

        return null;
    }

    private function writeAtomic($disk, string $relativePath, string $contents): void
    {
        $this->written[$relativePath] = true;
        $dir = dirname($relativePath);
        if ($dir !== '.' && $dir !== '') {
            $this->ensureRelativeDir($disk, $dir);
        }

        $tmp = $dir.'/.tmp-'.basename($relativePath).'.'.uniqid('', true);
        $disk->put($tmp, $contents);

        try {
            $absoluteTmp = $disk->path($tmp);
            $absoluteFinal = $disk->path($relativePath);
            if (is_file($absoluteTmp)) {
                @rename($absoluteTmp, $absoluteFinal);
                @chmod($absoluteFinal, 0664);
                if (is_file($absoluteTmp)) {
                    $disk->put($relativePath, $contents);
                    $disk->delete($tmp);
                }

                return;
            }
        } catch (\Throwable) {
            // cloud disk
        }

        $disk->put($relativePath, $contents);
        $disk->delete($tmp);
    }

    private function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk((string) config('sitemap.disk', 'sitemap'));
    }

    public function ensureStorageRoot(): void
    {
        $diskName = (string) config('sitemap.disk', 'sitemap');
        if (config("filesystems.disks.{$diskName}.driver") !== 'local') {
            return;
        }

        $this->ensureAbsoluteDir($this->disk()->path(''));
    }

    private function ensureRelativeDir(\Illuminate\Contracts\Filesystem\Filesystem $disk, string $relativePath): void
    {
        try {
            $absolute = $disk->path($relativePath);
            $this->ensureAbsoluteDir($absolute);
        } catch (\Throwable) {
            $disk->makeDirectory($relativePath);
        }
    }

    private function ensureAbsoluteDir(string $absolutePath): void
    {
        if (is_dir($absolutePath)) {
            @chmod($absolutePath, 0775);

            return;
        }

        if (! @mkdir($absolutePath, 0775, true) && ! is_dir($absolutePath)) {
            throw new \RuntimeException(
                "Không tạo được thư mục sitemap: {$absolutePath}. "
                .'Chạy: sudo chown -R $USER:www-data storage && chmod -R 775 storage/app/sitemaps'
            );
        }

        @chmod($absolutePath, 0775);
    }
}
