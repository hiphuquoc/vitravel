<?php

namespace App\Services;

use App\Models\Language;
use App\Support\HtmlCacheInvalidator;
use App\Support\HubRegistry;
use App\Support\ProjectContext;
use App\Support\ProjectHostResolver;
use App\Support\SchemaMemo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Chuẩn hoá liên kết nội bộ của project hiện tại về URL SEO đang sống.
 * Đi theo chuỗi redirect_info, nhận diện URL seed cũ (/tours, /cruises, /diem-den…)
 * và slug bài viết thiếu tiền tố hub.
 */
class InternalLinkResolver
{
    private const STATIC_PAGES = [
        'tim-kiem', 've-chung-toi', 'lien-he', 'thiet-ke-tour-rieng', 'doi-ngu',
        'cam-nhan-khach-hang', 'thu-vien-khoanh-khac', 'video-trai-nghiem',
    ];

    private const SYSTEM_PREFIXES = ['api', 'currency', 'leads', 'build', 'storage', 'up', 'sitemap', 'he-thong', 'images', 'assets'];

    private const ENTITIES = [
        'country' => ['countries', 'is_active'],
        'package_tour' => ['packages', 'status'],
        'package_cruise' => ['packages', 'status'],
        'tour_category' => ['tour_categories', 'is_active'],
        'cruise_type' => ['cruise_types', 'is_active'],
        'blog_category' => ['blog_categories', 'is_active'],
        'article' => ['articles', 'status'],
        'team_member' => ['team_members', 'is_active'],
        'service_category' => ['service_categories', 'is_active'],
        'service' => ['services', 'status'],
    ];

    private const HUB_CHILDREN = [
        'tours_hub' => ['country', 'tour_category', 'package_tour'],
        'cruises_hub' => ['cruise_type', 'package_cruise'],
        'guide_hub' => ['blog_category', 'article'],
    ];

    /** @var array<int, array<string, mixed>|null> */
    private array $indexes = [];

    /** @var array<string, ?string> */
    private array $memo = [];

    /** @var list<string>|null */
    private ?array $hosts = null;

    /** Project có dữ liệu SEO để đối chiếu hay không. */
    public function available(): bool
    {
        return $this->index() !== null;
    }

    /**
     * URL đích đang sống của một liên kết nội bộ.
     * Liên kết ngoài / không phải trang được giữ nguyên; null nếu trang đích không tồn tại.
     *
     * @param  bool  $localize  chuyển link không có tiền tố ngôn ngữ sang locale hiện tại
     */
    public function resolve(string $url, bool $localize = false): ?string
    {
        $url = trim($url);
        $parsed = $this->parse($url);
        if ($parsed === null) {
            return $url;
        }
        $index = $this->index();
        if ($index === null) {
            return $url;
        }

        [$origin, $path, $suffix] = $parsed;
        [$locale, $rest, $prefixed] = $this->split($path);
        $target = $localize && ! $prefixed ? app()->getLocale() : $locale;

        $key = $locale.'|'.$target.'|'.$rest;
        if (! array_key_exists($key, $this->memo)) {
            $this->memo[$key] = $this->resolvePath($index, $rest, $locale, $target);
        }
        $resolved = $this->memo[$key];
        if ($resolved === null) {
            return null;
        }
        if ($origin !== '' && $resolved === '/'.$path && str_starts_with($url, $origin)) {
            return $url;
        }

        return $origin.($origin !== '' && $resolved === '/' ? '' : $resolved).$suffix;
    }

    /**
     * [type, reference_id] của trang SEO mà URL trỏ tới.
     *
     * @return array{0: string, 1: int}|null
     */
    public function referenceFor(string $url): ?array
    {
        $parsed = $this->parse($url);
        $index = $parsed !== null ? $this->index() : null;
        if ($index === null) {
            return null;
        }
        [$locale, $rest] = $this->split($parsed[1]);
        $entry = $this->liveEntry($index, $rest, $locale);

        return $entry !== null ? [$index['types'][$entry], $index['refs'][$entry] ?? 0] : null;
    }

    /** URL trỏ tới một trang SEO có bản dịch đúng locale của URL đó. */
    public function isTranslated(string $url): bool
    {
        $parsed = $this->parse($url);
        $index = $parsed !== null ? $this->index() : null;
        if ($index === null) {
            return true;
        }
        [$locale, $rest] = $this->split($parsed[1]);
        $entry = $this->liveEntry($index, $rest, $locale);
        if ($entry === null) {
            return true;
        }
        $id = Language::idByCode($locale);

        return $id !== null && isset($index['entries'][$entry][$id])
            && (TranslatedContent::has((string) $index['types'][$entry], (int) ($index['refs'][$entry] ?? 0), (int) $id)
                || ! in_array($locale, PageSeo::indexableLocales(), true))
            && ! PageSeo::isEmptyListing((string) $index['types'][$entry], (int) ($index['refs'][$entry] ?? 0));
    }

    /** Giữ nguyên URL nếu không tìm được đích tốt hơn. */
    public function normalize(string $url, bool $localize = false): string
    {
        return $this->resolve($url, $localize) ?? $url;
    }

    /** Path nội bộ đang sống cho một path (không gồm locale), dùng cho fallback 301. */
    public function aliasFor(string $rest, string $locale): ?string
    {
        $index = $this->index();
        if ($index === null) {
            return null;
        }
        $rest = trim($rest, '/');
        $resolved = $this->resolvePath($index, $rest, $locale, $locale)
            ?? $this->removedCategoryHub($index, $rest, $locale);

        return $resolved !== null && $resolved !== $this->prefixed($rest, $locale) ? $resolved : null;
    }

    /** Danh mục đã gỡ nhưng các trang con của nó đã được 301 sang hub khác: về hub đó. */
    private function removedCategoryHub(array $index, string $rest, string $locale): ?string
    {
        $segments = explode('/', $rest);
        if (count($segments) !== 2) {
            return null;
        }
        $hub = $index['legacyHubs'][$segments[0]] ?? null;
        if ($hub === null) {
            $hop = $this->followRedirect($index, $segments[0], $locale);
            $parent = $hop ? $this->liveEntry($index, $hop[1], $hop[0]) : null;
            $type = $parent !== null ? (string) ($index['types'][$parent] ?? '') : '';
            $hub = str_ends_with($type, '_hub') ? $type : null;
        }
        if ($hub === null || ! isset($index['hubs'][$hub])) {
            return null;
        }
        $default = Language::defaultCode();
        $prefixes = [$this->prefixed($rest, $locale).'/'];
        foreach ($index['legacyHubs'] as $slug => $key) {
            if ($key === $hub) {
                $prefixes[] = '/'.$slug.'/'.$segments[1].'/';
            }
        }
        foreach ($index['redirects'] as $old => $new) {
            [$oldLocale, $oldRest] = $this->split((string) $old);
            if ($oldLocale === $default && $oldRest !== '' && ! str_contains($oldRest, '/')) {
                $hop = $this->followRedirect($index, $oldRest, $default);
                if ($hop && $this->liveEntry($index, $hop[1], $hop[0]) === $index['hubs'][$hub]) {
                    $prefixes[] = '/'.$oldRest.'/'.$segments[1].'/';
                }
            }
        }
        $prefixes = array_unique($prefixes);
        foreach ($index['redirects'] as $old => $new) {
            $old = (string) $old;
            foreach ($prefixes as $prefix) {
                if (! str_starts_with($old, $prefix)) {
                    continue;
                }
                [$l, $r] = $this->split($new);
                $child = $this->liveEntry($index, $r, $l);
                if ($child !== null) {
                    $path = $this->entryPath($index, $index['hubs'][$hub], $locale);

                    return $path !== null ? $this->prefixed($path, $locale) : null;
                }
                break;
            }
        }

        return null;
    }

    /** Link từ named route của seed/CMS; null nếu trang đích không tồn tại. */
    public function fromRoute(string $name, mixed $params = []): ?string
    {
        $params = is_array($params) ? $params : (filled($params) ? [$params] : []);
        if (isset($params['cluster']) && is_string($params['cluster'])) {
            $params['cluster'] = HubRegistry::normalizeCluster($params['cluster']);
        }
        if ($name === 'team' && ! HubRegistry::isEnabled('team_hub')) {
            return null;
        }
        if (! preg_match('/^(tours|cruises|guide|services)\./', $name)) {
            if (! \Illuminate\Support\Facades\Route::has($name)) {
                return null;
            }
            try {
                return locale_route($name, $params);
            } catch (\Throwable) {
                return null;
            }
        }

        $seo = app(SeoService::class);
        $path = $seo->namedSeoPath($name, $params);
        if ($path === null || $path === '') {
            return null;
        }
        $index = $this->index();
        if ($index === null) {
            return url(seo_url($path));
        }

        $locale = app()->getLocale();
        $rest = trim($path, '/');
        $resolved = $this->resolvePath($index, $rest, $locale, $locale);

        // Seed cũ lưu redirect theo hub mặc định (/tours/...).
        if ($resolved === null) {
            $hubKey = match (strstr($name, '.', true)) {
                'tours' => 'tours_hub',
                'cruises' => 'cruises_hub',
                'guide' => 'guide_hub',
                default => (string) config('services_catalog.clusters.'.($params['cluster'] ?? '').'.hub_key', ''),
            };
            $default = (string) config("seo.hubs.{$hubKey}.default_slug", '');
            if ($default !== '') {
                $hub = trim($seo->hubSlugFullPath($hubKey, $locale), '/');
                $legacy = str_starts_with($rest, $hub.'/') ? $default.substr($rest, strlen($hub)) : $default.'/'.$rest;
                $resolved = $this->resolvePath($index, $legacy, $locale, $locale);
            }
        }

        return $resolved !== null ? url($resolved) : null;
    }

    /**
     * Viết lại href của các thẻ <a>. $dropDead: gỡ thẻ <a> khi trang đích không còn.
     */
    public function rewriteHtml(string $html, bool $dropDead = false, bool $localize = false): string
    {
        if ($html === '' || stripos($html, '<a') === false || ! $this->available()) {
            return $html;
        }

        if ($dropDead) {
            return preg_replace_callback('#<a\b([^>]*)>(.*?)</a>#is', function (array $m) use ($localize): string {
                $attrs = $this->rewriteAttrs($m[1], $localize);
                if ($attrs !== null && preg_match('/(^|\s)href\s*=\s*(["\'])(.*?)\2/is', $attrs, $h)) {
                    $ref = $this->referenceFor(html_entity_decode($h[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($ref !== null && PageSeo::isEmptyListing($ref[0], $ref[1])) {
                        $attrs = null;
                    } elseif ($ref !== null) {
                        $attrs = str_replace(' rel="noopener noreferrer"', '', $attrs);
                    }
                }

                return $attrs === null ? $m[2] : '<a'.$attrs.'>'.$m[2].'</a>';
            }, $html) ?? $html;
        }

        return preg_replace_callback('#<a\b([^>]*)>#i', function (array $m) use ($localize): string {
            $attrs = $this->rewriteAttrs($m[1], $localize);

            return $attrs === null ? $m[0] : '<a'.$attrs.'>';
        }, $html) ?? $html;
    }

    private function rewriteAttrs(string $attrs, bool $localize): ?string
    {
        if (! preg_match('/(^|\s)href\s*=\s*(["\'])(.*?)\2/is', $attrs, $m)) {
            return $attrs;
        }
        $raw = $m[3];
        if ($raw === '' || $raw[0] === '#') {
            return $attrs;
        }
        $url = str_contains($raw, '&') ? html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $raw;
        $resolved = $this->resolve($url, $localize);
        if ($resolved === null) {
            return null;
        }
        if ($resolved === $url) {
            return $attrs;
        }

        return str_replace($m[0], $m[1].'href='.$m[2].e($resolved).$m[2], $attrs);
    }

    private function resolvePath(array $index, string $rest, string $source, string $target): ?string
    {
        if ($rest === '') {
            return $this->prefixed('', $target);
        }
        $segments = explode('/', $rest);
        $first = $segments[0];
        if (count($segments) === 1 && in_array($first, self::STATIC_PAGES, true)) {
            if ($first === 'doi-ngu' && ! HubRegistry::isEnabled('team_hub')) {
                return null;
            }

            return $this->prefixed($rest, $target);
        }

        $entry = $this->liveEntry($index, $rest, $source);
        if ($entry === null) {
            $hop = $this->followRedirect($index, $rest, $source);
            if ($hop !== null) {
                [$hopLocale, $hopRest] = $hop;
                if ($hopRest === '' || in_array($hopRest, self::STATIC_PAGES, true)) {
                    return $this->prefixed($hopRest, $target);
                }
                $entry = $this->liveEntry($index, $hopRest, $hopLocale);
            }
        }
        if ($entry === null && $source !== Language::defaultCode()) {
            // Link trên locale phụ thường giữ slug seed của locale mặc định.
            $default = Language::defaultCode();
            $hop = $this->followRedirect($index, $rest, $default);
            if ($hop !== null) {
                $entry = $this->liveEntry($index, $hop[1], $hop[0]);
            }
            $entry ??= $this->liveEntry($index, $rest, $default);
        }
        $entry ??= $this->aliasEntry($index, $segments, $source);
        if ($entry === null) {
            return null;
        }

        $path = $this->entryPath($index, $entry, $target);

        return $path !== null ? $this->prefixed($path, $target) : null;
    }

    private function liveEntry(array $index, string $rest, string $locale): ?int
    {
        foreach (Language::contentLanguageIdChain($locale) as $id) {
            if (isset($index['paths'][$id][$rest])) {
                return $index['paths'][$id][$rest];
            }
        }

        return null;
    }

    private function entryPath(array $index, int $entry, string $locale): ?string
    {
        foreach (Language::contentLanguageIdChain($locale) as $id) {
            if (isset($index['entries'][$entry][$id])) {
                return $index['entries'][$entry][$id];
            }
        }

        return null;
    }

    /** @return array{0: string, 1: string}|null */
    private function followRedirect(array $index, string $rest, string $locale): ?array
    {
        $current = $this->prefixed($rest, $locale);
        $seen = [$current => true];
        $result = null;
        for ($i = 0; $i < 6; $i++) {
            $next = $index['redirects'][$current] ?? null;
            if ($next === null || isset($seen[$next])) {
                break;
            }
            $seen[$next] = true;
            $current = $next;
            [$l, $r] = $this->split($next);
            $result = [$l, $r];
            if ($this->liveEntry($index, $r, $l) !== null) {
                break;
            }
        }

        return $result;
    }

    /** @param  list<string>  $segments */
    private function aliasEntry(array $index, array $segments, string $locale): ?int
    {
        $count = count($segments);
        $leaf = mb_strtolower($segments[$count - 1]);

        if ($count === 2 && in_array($segments[0], ['diem-den', 'destination', 'destinations'], true)) {
            $entry = $this->bySlug($index, ['country'], $leaf);
            if ($entry === null) {
                foreach (['tours/'.$leaf, $leaf] as $candidate) {
                    $hop = $this->followRedirect($index, $candidate, $locale)
                        ?? $this->followRedirect($index, $candidate, Language::defaultCode());
                    $entry = $hop ? $this->liveEntry($index, $hop[1], $hop[0]) : null;
                    if ($entry !== null) {
                        break;
                    }
                }
            }

            return $entry;
        }

        if ($count === 1) {
            $hub = $index['legacyHubs'][$leaf] ?? null;
            if ($hub !== null) {
                return $index['hubs'][$hub] ?? null;
            }
            // Slug bài viết bị ghi thiếu tiền tố hub.
            return substr_count($leaf, '-') >= 2 ? $this->bySlug($index, ['article', 'package_tour', 'package_cruise'], $leaf) : null;
        }

        $hub = $index['legacyHubs'][$segments[0]] ?? null;
        if ($hub === null) {
            $parent = $this->liveEntry($index, $segments[0], $locale) ?? $this->liveEntry($index, $segments[0], Language::defaultCode());
            $type = $parent !== null ? ($index['types'][$parent] ?? '') : '';
            if (str_ends_with($type, '_hub')) {
                $hub = $type;
            } elseif ($type === 'country') {
                return $this->bySlug($index, ['tour_category', 'package_tour'], $leaf);
            }
        }
        if ($hub === null || $count > 3) {
            return null;
        }

        $children = self::HUB_CHILDREN[$hub] ?? ['service_category', 'service'];
        $types = $count === 3 ? array_reverse($children) : $children;
        $entry = $this->bySlug($index, $types, $leaf);
        if ($entry !== null) {
            return $entry;
        }

        // Redirect lưu theo hub hiện hành của locale mặc định.
        $default = Language::defaultCode();
        $hubEntry = $index['hubs'][$hub] ?? null;
        $tail = implode('/', array_slice($segments, 1));
        $candidates = [];
        if ($hubEntry !== null && ($hubPath = $this->entryPath($index, $hubEntry, $default))) {
            $candidates[] = $hubPath.'/'.$tail;
        }
        if ($legacy = config("seo.hubs.{$hub}.default_slug")) {
            $candidates[] = $legacy.'/'.$tail;
        }
        foreach (array_unique($candidates) as $candidate) {
            $hop = $this->followRedirect($index, $candidate, $default);
            if ($hop && ($entry = $this->liveEntry($index, $hop[1], $hop[0])) !== null) {
                return $entry;
            }
        }

        return null;
    }

    /** @param  list<string>  $types */
    private function bySlug(array $index, array $types, string $slug): ?int
    {
        $bare = (string) preg_replace('/-\d{9,}$/', '', $slug);
        foreach ($types as $type) {
            $entry = $index['slugs'][$type][$slug] ?? $index['slugs'][$type][$bare] ?? null;
            if ($entry !== null) {
                return $entry;
            }
        }

        return null;
    }

    /** @return array{0: string, 1: string, 2: string}|null */
    private function parse(string $url): ?array
    {
        if ($url === '' || $url[0] === '#' || $url[0] === '?') {
            return null;
        }
        $origin = '';
        $rest = $url;
        if ($url[0] !== '/' || str_starts_with($url, '//')) {
            if (! preg_match('#^(?:https?:)?//([^/?\#]+)(.*)$#i', $url, $m)) {
                return null;
            }
            $host = strtolower((string) preg_replace('/:\d+$/', '', $m[1]));
            if (! in_array($host, $this->hosts(), true)) {
                return null;
            }
            $origin = rtrim(ProjectHostResolver::currentBaseUrl(), '/');
            $rest = $m[2];
        }

        $cut = strcspn($rest, '?#');
        $path = rawurldecode(substr($rest, 0, $cut));
        $suffix = substr($rest, $cut);
        $trimmed = trim($path, '/');
        if ($trimmed !== '') {
            $first = explode('/', $trimmed, 2)[0];
            if (in_array($first, self::SYSTEM_PREFIXES, true) || preg_match('/\.[a-z0-9]{2,5}$/i', $trimmed)) {
                return null;
            }
        }

        return [$origin, $trimmed, $suffix];
    }

    /** @return list<string> */
    private function hosts(): array
    {
        if ($this->hosts !== null) {
            return $this->hosts;
        }
        $hosts = [strtolower((string) parse_url(ProjectHostResolver::currentBaseUrl(), PHP_URL_HOST)), strtolower(request()->getHost())];
        $project = ProjectContext::get();
        if ($project) {
            foreach (ProjectHostResolver::collectProjectHosts($project) as $host) {
                foreach (ProjectHostResolver::hostAliases($host) as $alias) {
                    $hosts[] = strtolower($alias);
                }
            }
        }

        return $this->hosts = array_values(array_unique(array_filter($hosts)));
    }

    /** @return array{0: string, 1: string, 2: bool} */
    private function split(string $path): array
    {
        $path = trim($path, '/');
        $parts = explode('/', $path, 2);
        $default = Language::defaultCode();
        if ($parts[0] !== '' && $parts[0] !== $default && strlen($parts[0]) <= 5 && Language::byCode($parts[0])) {
            return [$parts[0], $parts[1] ?? '', true];
        }

        return [$default, $path, false];
    }

    private function prefixed(string $rest, string $locale): string
    {
        $prefix = $locale === Language::defaultCode() ? '' : '/'.$locale;
        $path = $prefix.($rest === '' ? '' : '/'.$rest);

        return $path === '' ? '/' : $path;
    }

    /** @return array<string, mixed>|null */
    private function index(): ?array
    {
        $project = ProjectContext::get();
        if (! $project) {
            return null;
        }
        $id = (int) $project->id;
        if (array_key_exists($id, $this->indexes)) {
            return $this->indexes[$id];
        }

        try {
            if (! SchemaMemo::hasTable('seo_entry_translations')) {
                return $this->indexes[$id] = null;
            }
            if (app()->runningInConsole()) {
                $index = $this->build($id);
            } else {
                $stamp = HtmlCacheInvalidator::invalidatedAt(HtmlCacheService::projectCacheNamespace((string) $project->code));
                $off = implode(',', HubRegistry::disabled($project));
                $index = Cache::remember('seo:links3:'.$id.':'.$stamp.':'.md5($off), 600, fn () => $this->build($id));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('InternalLinkResolver: '.$e->getMessage());
            $index = [];
        }

        return $this->indexes[$id] = ($index['entries'] ?? []) === [] ? null : $index;
    }

    /** @return array<string, mixed> */
    private function build(int $projectId): array
    {
        $rows = DB::table('seo_entry_translations as t')
            ->join('seo_entries as e', 'e.id', '=', 't.seo_entry_id')
            ->where('e.project_id', $projectId)
            ->where('t.status', 'published')
            ->get(['e.id', 'e.type', 'e.reference_type', 'e.reference_id', 't.language_id', 't.slug', 't.slug_full']);

        $refs = [];
        foreach ($rows as $row) {
            $type = (string) ($row->type ?: $row->reference_type);
            if (isset(self::ENTITIES[$type]) && $row->reference_id) {
                $refs[self::ENTITIES[$type][0]][(int) $row->reference_id] = true;
            }
        }
        $alive = [];
        foreach (self::ENTITIES as $type => [$table, $column]) {
            $key = $table.'.'.$column;
            if (isset($alive[$key]) || ! isset($refs[$table]) || ! SchemaMemo::hasTable($table)) {
                continue;
            }
            $q = DB::table($table)->whereIn('id', array_keys($refs[$table]));
            if (SchemaMemo::hasColumn($table, 'project_id')) {
                $q->where('project_id', $projectId);
            }
            $column === 'is_active' ? $q->where('is_active', 1) : $q->where('status', 'published');
            $alive[$key] = array_fill_keys($q->pluck('id')->map(fn ($v) => (int) $v)->all(), true);
        }

        $project = ProjectContext::get();
        $disabled = $project && (int) $project->id === $projectId ? HubRegistry::disabledReferences($project) : [];

        $index = ['entries' => [], 'paths' => [], 'types' => [], 'slugs' => [], 'hubs' => [], 'legacyHubs' => [], 'redirects' => []];
        foreach ($rows as $row) {
            $path = trim((string) $row->slug_full, '/');
            if ($path === '' || str_starts_with($path, '__')) {
                continue;
            }
            $type = (string) ($row->type ?: $row->reference_type);
            if ($disabled !== [] && HubRegistry::isDisabledReference($disabled, $type, (int) $row->reference_id)) {
                continue;
            }
            if (isset(self::ENTITIES[$type])) {
                $key = implode('.', self::ENTITIES[$type]);
                if (isset($alive[$key]) && ! isset($alive[$key][(int) $row->reference_id])) {
                    continue;
                }
            }
            $entry = (int) $row->id;
            $lang = (int) $row->language_id;
            $index['entries'][$entry][$lang] = $path;
            $index['paths'][$lang][$path] = $entry;
            $index['types'][$entry] = $type;
            $index['refs'][$entry] = (int) $row->reference_id;
            $slug = mb_strtolower((string) $row->slug);
            if ($slug !== '') {
                $index['slugs'][$type][$slug] ??= $entry;
                $bare = (string) preg_replace('/-\d{9,}$/', '', $slug);
                if ($bare !== $slug) {
                    $index['slugs'][$type][$bare] ??= $entry;
                }
            }
            if (str_ends_with($type, '_hub')) {
                $index['hubs'][$type] ??= $entry;
                $index['legacyHubs'][$path] ??= $type;
            }
        }
        foreach ((array) config('seo.hubs', []) as $hubKey => $cfg) {
            if (is_array($cfg) && filled($cfg['default_slug'] ?? null)) {
                $index['legacyHubs'][(string) $cfg['default_slug']] ??= (string) ($cfg['seo_type'] ?? $hubKey);
            }
        }
        foreach ((array) config('services_catalog.legacy_hub_slugs', []) as $slug => $hubKey) {
            $index['legacyHubs'][(string) $slug] ??= (string) $hubKey;
        }

        if (SchemaMemo::hasTable('redirect_info')) {
            foreach (DB::table('redirect_info')->where('project_id', $projectId)->get(['url_old', 'url_new']) as $r) {
                $old = '/'.trim((string) $r->url_old, '/');
                $new = (string) $r->url_new;
                if ($new === '' || preg_match('#^https?://#i', $new) || strpbrk($new, '?#') !== false) {
                    continue;
                }
                $index['redirects'][$old] = '/'.trim($new, '/');
            }
        }

        return $index;
    }
}
