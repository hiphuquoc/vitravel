<?php

use App\Models\Language;
use App\Models\Media;
use App\Models\SeoEntryTranslation;
use App\Services\MediaService;
use App\Services\SeoService;
use App\Services\ViewDataService;

if (! function_exists('view_data')) {
    function view_data(): ViewDataService
    {
        return app(ViewDataService::class);
    }
}

if (! function_exists('admin_app_url')) {
    /**
     * Absolute URL tới Admin Console (host riêng — ADMIN_APP_URL).
     */
    function admin_app_url(string $path = '/'): string
    {
        $base = rtrim((string) config('app.admin_url', env('ADMIN_APP_URL', 'https://admin.vitravel.dev')), '/');
        $path = '/'.ltrim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        return $base.($path === '/' ? '/' : $path);
    }
}

if (! function_exists('company')) {
    /**
     * Thông tin dự án runtime (DB company_profiles qua CompanyProfile::contact()).
     * Key dạng chấm: contact.email, name, social, …
     */
    function company(?string $key = null, mixed $default = null): mixed
    {
        $contact = \App\Models\CompanyProfile::contact();
        $nested = [
            'name' => $contact['name'],
            'legal_name' => $contact['legal_name'],
            'tagline' => $contact['tagline'],
            'slogan' => $contact['slogan'],
            'license_number' => $contact['license'],
            'contact' => [
                'email' => $contact['email'],
                'phone' => $contact['phone'],
                'whatsapp' => $contact['whatsapp'],
                'zalo' => $contact['zalo'],
                'hotline_label' => $contact['hotline_label'],
            ],
            'address' => $contact['address'],
            'social' => collect($contact['social'])->keyBy('key')->map(fn ($row) => [
                'label' => $row['label'],
                'icon' => $row['icon'],
                'url' => $row['url'],
            ])->all(),
            'schema' => $contact['schema'],
            'footer' => [
                'copyright' => $contact['footer_copyright'],
                'show_dmca_badge' => $contact['show_dmca_badge'],
            ],
        ];

        if ($key === null) {
            return $nested;
        }

        return data_get($nested, $key, $default);
    }
}

if (! function_exists('site_brand')) {
    /**
     * Tên thương hiệu runtime theo dự án (company_profiles), không hardcode ViTravel.
     */
    function site_brand(): string
    {
        $name = trim((string) (\App\Models\CompanyProfile::contact()['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        $fallback = trim((string) (config('seo.site.name') ?? ''));

        return $fallback !== '' ? $fallback : 'ViTravel';
    }
}

if (! function_exists('site_base_url')) {
    /** Base URL chuẩn của project đang phục vụ (không có / cuối). */
    function site_base_url(): string
    {
        return \App\Support\ProjectHostResolver::currentBaseUrl();
    }
}

if (! function_exists('page_seo')) {
    /** Ngữ cảnh SEO của trang đang render. */
    function page_seo(): \App\Services\PageSeo
    {
        return app(\App\Services\PageSeo::class);
    }
}

if (! function_exists('seo_link')) {
    /**
     * Link tuyệt đối tới một item view-data: ưu tiên slugFull đã lưu, nếu không thì named route.
     *
     * @param  array<string, mixed>  $item
     */
    function seo_link(array $item, string $route, mixed $params = []): string
    {
        $slugFull = ltrim((string) ($item['slugFull'] ?? ''), '/');
        if ($slugFull !== '' && ! str_starts_with($slugFull, '__')) {
            return url(seo_url($slugFull));
        }

        return locale_route($route, $params);
    }
}

if (! function_exists('canonical_url')) {
    /** Canonical của trang hiện tại trên domain chuẩn của project. */
    function canonical_url(): string
    {
        $path = '/'.ltrim((string) parse_url(url()->current(), PHP_URL_PATH), '/');

        return site_base_url().($path === '/' ? '' : $path);
    }
}

if (! function_exists('site_logo_url')) {
    /**
     * Logo / OG mặc định từ cài đặt dự án (schema_settings.logo).
     * Trả về URL tuyệt đối hoặc null nếu chưa cấu hình.
     */
    function site_logo_url(): ?string
    {
        $raw = trim((string) (\App\Models\CompanyProfile::contact()['schema']['logo'] ?? ''));
        if ($raw === '') {
            $raw = trim((string) (config('seo.site.default_og_image') ?? ''));
        }
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }

        return url($raw);
    }
}

if (! function_exists('apply_site_brand')) {
    /**
     * Thay :brand / ViTravel trong chuỗi copy SEO·UI bằng brand dự án hiện tại.
     * Dùng cho fallback config/hub/chrome đã seed chung template.
     */
    function apply_site_brand(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $brand = site_brand();

        return str_replace([':brand', 'ViTravel'], $brand, $text);
    }
}

if (! function_exists('apply_site_brand_deep')) {
    /**
     * @param  mixed  $value
     * @return mixed
     */
    function apply_site_brand_deep(mixed $value): mixed
    {
        if (is_string($value)) {
            return apply_site_brand($value);
        }
        if (! is_array($value)) {
            return $value;
        }

        $out = [];
        foreach ($value as $k => $v) {
            $out[$k] = apply_site_brand_deep($v);
        }

        return $out;
    }
}

if (! function_exists('detail_is_internal_copy')) {
    /** Chuỗi nội bộ / placeholder dev — không hiển thị public. */
    function detail_is_internal_copy(?string $text): bool
    {
        $text = trim((string) $text);
        if ($text === '') {
            return false;
        }

        $lower = mb_strtolower($text);
        $markers = [
            'price_table_defaults',
            'copy khi tour mới',
            'ví dụ bảng giá chi tiết',
            'todo:',
            'lorem ipsum',
        ];

        foreach ($markers as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        return str_contains($text, '`');
    }
}

if (! function_exists('detail_lead_text')) {
    /** Lead tổng quan trang chi tiết — null nếu rỗng hoặc copy nội bộ. */
    function detail_lead_text(?string $text, bool $hideWhenHighlights = false, bool $hasHighlights = false): ?string
    {
        $text = trim((string) $text);
        if ($text === '' || detail_is_internal_copy($text)) {
            return null;
        }

        if ($hideWhenHighlights && $hasHighlights) {
            return null;
        }

        return $text;
    }
}

if (! function_exists('detail_price_table_notes')) {
    /** Ghi chú bảng giá public — null nếu rỗng hoặc copy nội bộ. */
    function detail_price_table_notes(?string $notes): ?string
    {
        $notes = trim((string) $notes);
        if ($notes === '' || detail_is_internal_copy($notes)) {
            return null;
        }

        return $notes;
    }
}

if (! function_exists('tour_listing_label')) {
    /**
     * Nhãn listing/menu tour: tối đa một lần "Tour " ở đầu.
     * Tên điểm đến/danh mục trong seed hoặc admin đã thường chứa "Tour" sẵn
     * (vd. "Tour kết hợp", "Tour Dương Đông Phú Quốc") — không ghép thêm lần nữa.
     *
     * @param  bool  $prefixIfMissing  true = luôn có tiền tố Tour (menu điểm đến).
     *                                 false = chỉ gỡ lặp "Tour Tour …", không thêm mới (H1 danh mục).
     */
    function tour_listing_label(?string $name, bool $prefixIfMissing = true): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return $prefixIfMissing ? 'Tour' : '';
        }

        $stripped = trim((string) preg_replace('/^(tours?\s+)+/iu', '', $name));
        $hadPrefix = strcasecmp($stripped, $name) !== 0;

        if ($stripped === '') {
            return 'Tour';
        }

        if ($prefixIfMissing || $hadPrefix) {
            return 'Tour '.$stripped;
        }

        return $name;
    }
}

if (! function_exists('seo_page_title')) {
    /**
     * Title trang: «{title} — {brand}» (không lặp brand nếu title đã chứa).
     */
    function seo_page_title(string $title): string
    {
        $brand = site_brand();
        $title = trim(apply_site_brand($title));
        if ($title === '') {
            return $brand;
        }
        if (str_contains($title, $brand)) {
            return $title;
        }

        return $title.' — '.$brand;
    }
}

if (! function_exists('seo_home_slide')) {
    /** Slide đầu tiên của trang chủ ở đúng ngôn ngữ hiện tại. */
    function seo_home_slide(): ?\App\Models\HomeSlideTranslation
    {
        $projectId = \App\Support\ProjectContext::id();
        $languageId = Language::idByCode(app()->getLocale());
        if (! $projectId || ! $languageId || ! \App\Support\SchemaMemo::hasTable('home_slide_translations')) {
            return null;
        }
        $key = 'seo_home_slide.'.$projectId.'.'.$languageId;
        $attrs = request()->attributes;
        if (! $attrs->has($key)) {
            $slideId = \App\Models\HomeSlide::query()->active()->value('id');
            $attrs->set($key, ($slideId ? \App\Models\HomeSlideTranslation::query()
                ->where('home_slide_id', $slideId)->where('language_id', $languageId)->first() : null) ?? false);
        }

        return $attrs->get($key) ?: null;
    }
}

if (! function_exists('seo_home_title')) {
    function seo_home_title(): string
    {
        $brand = site_brand();
        if (! is_default_locale() && filled($slide = seo_home_slide()?->title)) {
            return $brand.' — '.trim(strip_tags((string) $slide));
        }
        $contact = \App\Models\CompanyProfile::contact();
        $unquote = static fn (mixed $v): string => (string) preg_replace('/^[\s"“”\']+|[\s"“”\']+$/u', '', (string) $v);
        $tagline = $unquote($contact['tagline'] ?? '');
        if ($tagline === '') {
            $tagline = $unquote($contact['slogan'] ?? '');
        }

        return $tagline !== '' ? $brand.' — '.$tagline : $brand;
    }
}

if (! function_exists('seo_default_description')) {
    function seo_default_description(): string
    {
        if (! is_default_locale() && filled($slide = seo_home_slide()?->description)) {
            return trim(strip_tags((string) $slide));
        }
        $contact = \App\Models\CompanyProfile::contact();
        $brand = site_brand();
        $tagline = (string) preg_replace('/^[\s"“”\']+|[\s"“”\']+$/u', '', (string) ($contact['tagline'] ?? ''));
        if ($tagline !== '') {
            return $brand.' — '.$tagline;
        }

        $cfg = trim((string) (config('seo.site.default_description') ?? ''));
        if ($cfg !== '') {
            return apply_site_brand($cfg);
        }

        return $brand;
    }
}

if (! function_exists('current_locale')) {
    function current_locale(): string
    {
        return app()->getLocale();
    }
}

if (! function_exists('current_language')) {
    function current_language(): ?Language
    {
        return Language::byCode(current_locale());
    }
}

if (! function_exists('default_locale')) {
    function default_locale(): string
    {
        return (string) (config('language.default_code') ?: Language::defaultCode());
    }
}

if (! function_exists('is_default_locale')) {
    function is_default_locale(): bool
    {
        return current_locale() === default_locale();
    }
}

if (! function_exists('locale_url')) {
    /**
     * Chuyển URL hiện tại sang locale khác (language switcher).
     * Trả về path nội bộ (vd `/en/tours`, `/`).
     */
    function locale_url(string $targetLocale, $entityOrSeo = null, ?string $fallback = null): string
    {
        $page = page_seo();
        $defaultCode = default_locale();
        if ($page->entry()) {
            $resolved = $page->pathForLocale($targetLocale);
            if ($resolved !== null) {
                return $resolved;
            }
            // Locale đích chưa có bản dịch: về hub cùng loại hoặc trang chủ của locale đó.
            $hubPath = app(SeoService::class)->hubPathForEntry($page->entry(), $targetLocale);
            $prefix = $targetLocale === $defaultCode ? '' : '/'.$targetLocale;

            return $hubPath !== null ? $prefix.'/'.ltrim($hubPath, '/') : ($prefix === '' ? '/' : $prefix);
        }

        $path = '/'.ltrim(request()->path(), '/');
        $segs = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
        if (! empty($segs)) {
            $first = Language::byCode($segs[0]);
            if ($first) {
                array_shift($segs);
            }
        }

        $targetLang = Language::byCode($targetLocale);
        $isTargetDefault = $targetLang ? (bool) $targetLang->is_default : ($targetLocale === $defaultCode);
        $newPrefix = $isTargetDefault ? '' : '/'.$targetLocale;
        $rest = implode('/', $segs);

        if ($rest === '') {
            return $newPrefix === '' ? '/' : $newPrefix;
        }

        return $newPrefix.'/'.$rest;
    }
}

if (! function_exists('locale_route')) {
    /**
     * Named route with locale URL prefix for non-default locales.
     * SEO listing names resolve via current slug_full (Hitour catch-all).
     * Skips prefix for admin/api/currency paths.
     */
    function locale_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        if (! is_array($parameters) && is_string($parameters)) {
            $params = match ($name) {
                'tours.index', 'guide.country', 'guide.zone', 'guide.category' => ['country' => $parameters],
                'cruises.index' => ['type' => $parameters],
                default => [$parameters],
            };
        } else {
            $params = (array) $parameters;
        }

        if (isset($params['zone']) && ! isset($params['country'])) {
            $params['country'] = $params['zone'];
        }
        if (isset($params['category']) && ! isset($params['country'])) {
            $params['country'] = $params['category'];
        }

        // Chuỗi rỗng ≠ đủ tham số cho route SEO (tránh UrlGenerationException).
        foreach (['country', 'slug', 'type', 'category', 'cluster'] as $key) {
            if (array_key_exists($key, $params) && ! filled($params[$key])) {
                unset($params[$key]);
            }
        }

        $seoPath = app(\App\Services\SeoService::class)->namedSeoPath($name, $params);
        if (is_string($seoPath) && $seoPath !== '') {
            $path = '/'.ltrim($seoPath, '/');
            if (! is_default_locale()) {
                $path = '/'.current_locale().($path === '/' ? '' : $path);
            }

            return $absolute ? url($path) : $path;
        }

        // Route SEO chỉ là stub __seo/: không bao giờ sinh URL stub ra public.
        if (preg_match('/^(tours|cruises|guide|services)\./', $name, $m)) {
            $hub = match ($m[1]) {
                'tours' => 'tours.hub',
                'cruises' => 'cruises.hub',
                'guide' => 'guide.index',
                default => 'services.hub',
            };
            if ($hub !== $name && ($hub !== 'services.hub' || filled($params['cluster'] ?? null))) {
                return locale_route($hub, $hub === 'services.hub' ? ['cluster' => $params['cluster']] : [], $absolute);
            }

            return locale_route('home', [], $absolute);
        }

        $path = route($name, $params === [] ? $parameters : $params, false);

        if (! is_default_locale()) {
            $locale = current_locale();
            if (! preg_match('#^/'.preg_quote($locale, '#').'(/|$)#', $path)
                && ! preg_match('#^/(api|currency|up)(/|$)#', $path)) {
                $path = '/'.$locale.($path === '/' ? '' : $path);
            }
        }

        return $absolute ? url($path) : $path;
    }
}

if (! function_exists('locale_switch_url')) {
    /**
     * URL giữ nguyên trang hiện tại, đổi locale (URL subfolder strategy).
     */
    function locale_switch_url(string $locale): string
    {
        return locale_url($locale);
    }
}

if (! function_exists('seo_url')) {
    /**
     * Public URL from slug_full with locale prefix (Hitour pattern).
     */
    function seo_url(string $slugFull, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $prefix = $locale === default_locale() ? '' : '/'.$locale;

        return $prefix.'/'.ltrim($slugFull, '/');
    }
}

if (! function_exists('seo_public_url')) {
    function seo_public_url(?SeoEntryTranslation $translation, ?string $locale = null): string
    {
        return app(SeoService::class)->publicUrl($translation, $locale ?? app()->getLocale());
    }
}

if (! function_exists('media_url')) {
    /**
     * URL ảnh theo variant (thumb|card|lg|full hoặc alias avatar|hero|banner…).
     */
    function media_url(?Media $media, ?string $variant = null): ?string
    {
        return app(MediaService::class)->publicUrl($media, $variant);
    }
}

if (! function_exists('media_srcset')) {
    function media_srcset(?Media $media, ?array $variants = null): ?string
    {
        return app(MediaService::class)->srcset($media, $variants);
    }
}

if (! function_exists('media_payload')) {
    /**
     * @return array{src: ?string, srcset: ?string, width: ?int, height: ?int, alt: ?string, variant: string}
     */
    function media_payload(?Media $media, string $variant = 'card'): array
    {
        return app(MediaService::class)->imagePayload($media, $variant);
    }
}

if (! function_exists('media_sizes')) {
    /** Preset sizes= từ config/media.php sizes_presets. */
    function media_sizes(string $preset): ?string
    {
        $presets = config('media.sizes_presets', []);

        return $presets[$preset] ?? null;
    }
}

if (! function_exists('schema')) {
    function schema(): \App\Services\SchemaService
    {
        return app(\App\Services\SchemaService::class);
    }
}

if (! function_exists('schema_ld')) {
    /**
     * Render a <script type="application/ld+json"> block (safe for </script> breakout).
     *
     * @param  array<string, mixed>|null  $payload
     */
    function schema_ld(?array $payload): string
    {
        if ($payload === null || $payload === []) {
            return '';
        }

        $json = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($json === false) {
            return '';
        }

        return '<script type="application/ld+json">'.$json.'</script>';
    }
}

if (! function_exists('blog_rich_text')) {
    /**
     * Allowlisted inline HTML for article block text (admin TipTap → public Blade).
     */
    function blog_rich_text(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $clean = strip_tags($html, '<strong><b><em><i><u><a><br><span>');

        return internal_links()->rewriteHtml((string) preg_replace_callback(
            '/<a\s+([^>]*?)>/i',
            static function (array $m): string {
                $attrs = $m[1];
                if (! preg_match('/href\s*=\s*(["\'])(.*?)\1/i', $attrs, $href)) {
                    return '<a>';
                }
                $url = html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! preg_match('~^(https?:|mailto:|/|#)~i', $url)) {
                    return '<a>';
                }

                return '<a href="'.e($url).'" rel="noopener noreferrer">';
            },
            $clean
        ), true, true);
    }
}

if (! function_exists('internal_links')) {
    function internal_links(): \App\Services\InternalLinkResolver
    {
        return app(\App\Services\InternalLinkResolver::class);
    }
}

if (! function_exists('blog_inline_link_url')) {
    /**
     * URL của một link trong block `links` của bài viết; null nếu không resolve được.
     *
     * @param  array<string, mixed>  $link
     */
    function blog_inline_link_url(array $link): ?string
    {
        $direct = $link['url'] ?? $link['href'] ?? null;
        if (is_string($direct) && preg_match('~^(https?://|/)~i', $direct)) {
            $url = internal_links()->resolve($direct, true);
        } else {
            $route = $link['route'] ?? null;
            $name = is_array($route) ? ($route[0] ?? null) : null;
            if (! is_string($name) || $name === '' || $name === '#') {
                return null;
            }
            try {
                $url = internal_links()->fromRoute($name, $route[1] ?? []);
            } catch (\Throwable) {
                return null;
            }
        }
        $ref = $url !== null ? internal_links()->referenceFor($url) : null;

        return $ref !== null && \App\Services\PageSeo::isEmptyListing($ref[0], $ref[1]) ? null : $url;
    }
}

if (! function_exists('blog_html_block')) {
    /**
     * Chuẩn hoá HTML khối từ Connect: bọc table tràn ngang, ảnh không bị ép chiều cao.
     */
    function blog_html_block(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // Trang chỉ có một H1 (tiêu đề bài): hạ H1 trong nội dung xuống H2.
        $html = (string) preg_replace('#<(/?)h1\b#i', '<$1h2', $html);

        // Bỏ height cố định / style height gây bóp ảnh trong body HTML.
        $html = (string) preg_replace(
            '/\s(height|width)\s*=\s*(["\'])\s*\d+\s*(px)?\s*\2/i',
            '',
            $html
        );
        $html = (string) preg_replace_callback(
            '/style\s*=\s*(["\'])(.*?)\1/is',
            static function (array $m): string {
                $style = (string) $m[2];
                $style = preg_replace('/(?:^|;)\s*(?:height|max-height|min-height)\s*:[^;]+/i', '', $style) ?? $style;
                $style = trim($style, " \t\n\r\0\x0B;");

                return $style === '' ? '' : 'style='.$m[1].$style.$m[1];
            },
            $html
        );

        // Bọc <table> chưa nằm trong scroll wrapper.
        if (stripos($html, '<table') !== false && stripos($html, 'blog-table-wrap') === false) {
            $html = (string) preg_replace(
                '/(<table\b[^>]*>.*?<\/table>)/is',
                '<div class="blog-table-wrap">$1</div>',
                $html
            );
        }

        // Lazy-load ảnh trong HTML block (first-view gallery đã cover LCP).
        $html = (string) preg_replace_callback(
            '/<img\b([^>]*)>/i',
            static function (array $m): string {
                $attrs = $m[1];
                if (! preg_match('/\bloading\s*=/i', $attrs)) {
                    $attrs .= ' loading="lazy"';
                }
                if (! preg_match('/\bdecoding\s*=/i', $attrs)) {
                    $attrs .= ' decoding="async"';
                }

                return '<img'.$attrs.'>';
            },
            $html
        );

        return internal_links()->rewriteHtml($html, true, true);
    }
}

if (! function_exists('rich_body_html')) {
    /**
     * Sanitize block-level HTML for public detail bodies (itinerary day, etc.).
     * Accepts TipTap HTML, legacy plain text, or article JSON blocks.
     */
    function rich_body_html(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        if (str_starts_with($raw, '[')) {
            $blocks = json_decode($raw, true);
            if (is_array($blocks)) {
                $raw = article_blocks_to_html($blocks);
            }
        }

        if ($raw === '' || $raw === '<p></p>') {
            return '';
        }

        // Gỡ citation markdown do AI web_search (đã lưu trước đó).
        $raw = (string) preg_replace('/\s*\(\[[^\]]*]\(\s*https?:\/\/[^)]+\)\s*\)/iu', '', $raw);
        $raw = (string) preg_replace('/\s*\[[^\]]*]\(\s*https?:\/\/[^)]+\)/iu', '', $raw);
        $raw = (string) preg_replace('/\s*\(\s*https?:\/\/[^)]*(?:utm_source=openai|chatgpt\.com)[^)]*\)/iu', '', $raw);

        if (! str_contains($raw, '<')) {
            return '<p>'.nl2br(e($raw), false).'</p>';
        }

        $raw = (string) preg_replace('#<(/?)h1\b#i', '<$1h2', $raw);
        $clean = strip_tags(
            $raw,
            '<p><br><strong><b><em><i><u><a><ul><ol><li><h2><h3><blockquote><span><figure><figcaption><img>'
        );

        $clean = (string) preg_replace_callback(
            '/<a\s+([^>]*?)>/i',
            static function (array $m): string {
                $attrs = $m[1];
                if (! preg_match('/href\s*=\s*(["\'])(.*?)\1/i', $attrs, $href)) {
                    return '<a>';
                }
                $url = html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! preg_match('~^(https?:|mailto:|/|#)~i', $url)) {
                    return '<a>';
                }

                return '<a href="'.e($url).'" rel="noopener noreferrer">';
            },
            $clean
        );
        $clean = internal_links()->rewriteHtml($clean, true, true);

        return (string) preg_replace_callback(
            '/<img\s+([^>]*?)\/?>/i',
            static function (array $m): string {
                $attrs = $m[1];
                if (! preg_match('/src\s*=\s*(["\'])(.*?)\1/i', $attrs, $src)) {
                    return '';
                }
                $url = html_entity_decode($src[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! preg_match('~^(https?:|/|#)~i', $url)) {
                    return '';
                }
                $alt = '';
                if (preg_match('/alt\s*=\s*(["\'])(.*?)\1/i', $attrs, $altMatch)) {
                    $alt = html_entity_decode($altMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }

                return '<img src="'.e($url).'" alt="'.e($alt).'" loading="lazy">';
            },
            $clean
        );
    }
}

if (! function_exists('article_blocks_to_html')) {
    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    function article_blocks_to_html(array $blocks): string
    {
        $parts = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || ! isset($block['type'])) {
                continue;
            }

            $type = (string) $block['type'];

            switch ($type) {
                case 'p':
                    $parts[] = '<p>'.blog_rich_text((string) ($block['text'] ?? '')).'</p>';
                    break;
                case 'h2':
                    $id = trim((string) ($block['id'] ?? ''));
                    $parts[] = $id !== ''
                        ? '<h2 id="'.e($id).'">'.blog_rich_text((string) ($block['text'] ?? '')).'</h2>'
                        : '<h2>'.blog_rich_text((string) ($block['text'] ?? '')).'</h2>';
                    break;
                case 'h3':
                    $id = trim((string) ($block['id'] ?? ''));
                    $parts[] = $id !== ''
                        ? '<h3 id="'.e($id).'">'.blog_rich_text((string) ($block['text'] ?? '')).'</h3>'
                        : '<h3>'.blog_rich_text((string) ($block['text'] ?? '')).'</h3>';
                    break;
                case 'ul':
                case 'ol':
                    $items = is_array($block['items'] ?? null) ? $block['items'] : [];
                    $lis = '';
                    foreach ($items as $item) {
                        $lis .= '<li>'.blog_rich_text((string) $item).'</li>';
                    }
                    $parts[] = '<'.$type.'>'.$lis.'</'.$type.'>';
                    break;
                case 'image':
                    $caption = (string) ($block['caption'] ?? '');
                    $src = trim((string) ($block['src'] ?? ''));
                    $img = $src !== ''
                        ? '<img src="'.e($src).'" alt="'.e($caption).'" loading="lazy">'
                        : '';
                    $parts[] = '<figure>'.$img.'<figcaption>'.e($caption).'</figcaption></figure>';
                    break;
                case 'html':
                    $raw = trim((string) ($block['html'] ?? ''));
                    if ($raw !== '') {
                        $parts[] = $raw;
                    }
                    break;
                default:
                    break;
            }
        }

        return implode('', $parts);
    }
}

if (! function_exists('live_listing_url')) {
    /** Trả URL nếu trang đích còn sống và không phải danh sách rỗng. */
    function live_listing_url(?string $url): ?string
    {
        if (! filled($url)) {
            return null;
        }
        $resolver = internal_links();
        if (! $resolver->available()) {
            return $url;
        }
        $resolved = $resolver->resolve($url);
        if ($resolved === null) {
            return null;
        }
        $ref = $resolver->referenceFor($resolved);

        return $ref !== null && \App\Services\PageSeo::isEmptyListing($ref[0], $ref[1]) ? null : $url;
    }
}

if (! function_exists('hub_enabled')) {
    /** Hub của dự án hiện tại đang bật. */
    function hub_enabled(string $hub): bool
    {
        return \App\Support\HubRegistry::isEnabled($hub);
    }
}
