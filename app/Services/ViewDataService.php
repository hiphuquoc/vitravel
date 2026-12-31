<?php

namespace App\Services;

use App\Models\Article;
use App\Models\BlogCategory;
use App\Models\CompanyProfile;
use App\Models\CompanyValue;
use App\Models\ContentTypeTag;
use App\Models\Country;
use App\Models\CruiseType;
use App\Models\ExperienceAlbum;
use App\Models\ExperienceVideo;
use App\Models\Faq;
use App\Models\HeroPill;
use App\Models\HomeFeaturedCountry;
use App\Models\HomeFeaturedCruise;
use App\Models\HomeFeaturedReview;
use App\Models\HomeFeaturedReviewPlatform;
use App\Models\HomeFeaturedService;
use App\Models\HomeFeaturedTeamMember;
use App\Models\HomeFeaturedTour;
use App\Models\HomeFeaturedVideo;
use App\Models\HomeSection;
use App\Models\NavigationItem;
use App\Models\KeywordTag;
use App\Models\Language;
use App\Models\Office;
use App\Models\Package;
use App\Models\ReasonToChooseUs;
use App\Models\ReferencePerson;
use App\Models\Review;
use App\Models\ReviewPlatform;
use App\Models\SeoEntryTranslation;
use App\Models\Media;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceTranslation;
use App\Models\StayCrawlItem;
use App\Models\StaticPage;
use App\Models\TeamMember;
use App\Models\TourCategory;
use App\Models\TravelStyle;
use App\Models\Usp;
use App\Support\HomeFeaturedSchema;
use App\Support\LocaleContent;
use App\Support\ProjectSeed;
use App\Support\SampleData;
use Illuminate\Database\Eloquent\Model;

class ViewDataService
{
    /** @var array<int, array<string, mixed>>|null */
    protected ?array $toursMemo = null;

    /** @var array<string, true> */
    protected array $footerReservedImages = [];

    /** @var array<int, array<string, mixed>>|null */
    protected ?array $cruisesMemo = null;

    /** @var array<string, array<string, mixed>>|null */
    protected ?array $homeSectionsMemo = null;

    /** @var array<string, mixed> */
    protected array $memo = [];

    /** Ghi nhớ kết quả trong phạm vi một request (theo project + locale). */
    protected function remember(string $key, \Closure $callback): mixed
    {
        // Worker/CLI chạy lâu: không giữ dữ liệu cũ giữa các job.
        if (app()->runningInConsole()) {
            return $callback();
        }
        $key = \App\Support\ProjectContext::id().':'.$this->locale().':'.$key;
        if (! array_key_exists($key, $this->memo)) {
            $this->memo[$key] = $callback();
        }

        return $this->memo[$key];
    }

    /** Cache liên request, tự hết hiệu lực khi nội dung project thay đổi. */
    protected function rememberShared(string $key, \Closure $callback): mixed
    {
        return $this->remember($key, function () use ($key, $callback) {
            $project = \App\Support\ProjectContext::get();
            if (! $project || app()->runningInConsole()) {
                return $callback();
            }
            $stamp = \App\Support\HtmlCacheInvalidator::invalidatedAt(HtmlCacheService::projectCacheNamespace((string) $project->code));
            $origin = md5(\App\Support\ProjectHostResolver::currentBaseUrl().'|'.implode(',', \App\Support\HubRegistry::disabled($project)).'|'.(int) \App\Support\HubRegistry::publicScopeEnabled());

            return \Illuminate\Support\Facades\Cache::remember(
                "vd3:{$project->id}:{$this->locale()}:{$origin}:{$stamp}:{$key}",
                600,
                $callback,
            );
        });
    }

    /** Entity mà RoutingController đã resolve cho URL hiện tại. */
    protected function routedReference(string $class, string $slug): ?Model
    {
        $entry = page_seo()->entry();
        $ref = $entry?->reference;
        if (! $ref instanceof $class) {
            return null;
        }
        $trans = $entry->relationLoaded('translation') ? $entry->getRelation('translation') : null;

        return $trans && (string) $trans->slug === $slug ? $ref : null;
    }

    /** Dữ liệu mẫu chỉ dùng khi project chưa có bất kỳ nội dung catalog nào. */
    protected function sampleCatalog(callable $sample, mixed $empty = []): mixed
    {
        $hasCatalog = $this->remember('hasCatalog', fn () => SeoEntryTranslation::query()
            ->where('status', 'published')
            ->whereHas('seoEntry', fn ($q) => $q->whereIn('type', ['package_tour', 'package_cruise', 'service', 'article']))
            ->exists());

        return $hasCatalog || \App\Support\HubRegistry::disabled() !== [] ? $empty : $sample();
    }

    protected function liveSlugFull(?SeoEntryTranslation $t): ?string
    {
        return PageSeo::isLiveTranslation($t) ? (string) $t->slug_full : null;
    }

    /** @return array<string, \Closure> */
    protected function coverOnly(string $prefix = ''): array
    {
        return [
            $prefix.'mediaAttachments' => fn ($q) => $q->where('role', 'cover')->with('media'),
        ];
    }

    protected function locale(): string
    {
        return app()->getLocale();
    }

    protected function languageId(): ?int
    {
        return Language::idByCode($this->locale());
    }

    /** @return list<int> */
    protected function languageIdChain(): array
    {
        return Language::contentLanguageIdChain($this->locale());
    }

    public function homeCountries(): array
    {
        $featured = HomeFeaturedCountry::query()
            ->orderBy('sort')
            ->with(['country.translations', 'country.banner', 'country.listingBanner', 'country.seoEntry.translations'])
            ->get();

        $mapped = $featured->isNotEmpty()
            ? $featured
                ->map(fn (HomeFeaturedCountry $row) => $row->country?->is_active ? $this->mapCountry($row->country) : null)
                ->filter()
                ->values()
            : collect($this->countries());

        $empty = PageSeo::emptyCategories()['country'] ?? [];
        if ($empty !== []) {
            $filled = $mapped->reject(fn (array $c) => isset($empty[(int) ($c['id'] ?? 0)]));
            $mapped = $filled->isNotEmpty() ? $filled : $mapped;
        }

        // Hero luôn là quốc gia size=large (Việt Nam) — đưa lên đầu danh sách.
        return $mapped
            ->sortByDesc(fn (array $c) => ($c['size'] ?? '') === 'large')
            ->values()
            ->all();
    }

    public function countries(): array
    {
        return $this->remember('countries', function () {
            $rows = Country::query()
                ->active()
                ->with(['translations', 'banner', 'listingBanner', 'seoEntry.translations'])
                ->get();
            if ($rows->isEmpty()) {
                return $this->sampleCatalog(fn () => SampleData::countries());
            }

            return $rows->map(fn (Country $country) => $this->mapCountry($country))->values()->all();
        });
    }

    public function country(string $slug): ?array
    {
        $ids = $this->languageIdChain();
        if ($ids === [] || $slug === '') {
            return null;
        }

        return $this->remember('country:'.$slug, function () use ($slug, $ids) {
            $country = Country::query()
                ->active()
                ->with(['translations', 'banner', 'listingBanner', 'seoEntry.translations'])
                ->where(function ($q) use ($ids, $slug) {
                    $q->whereHas('translations', fn ($t) => $t->whereIn('language_id', $ids)->where('slug', $slug))
                        ->orWhereHas('seoEntry.translations', fn ($t) => $t->whereIn('language_id', $ids)->where('slug', $slug));
                })
                ->first();

            if ($country) {
                return $this->mapCountry($country);
            }

            return Country::query()->active()->exists() ? null : $this->sampleCatalog(fn () => SampleData::country($slug), null);
        });
    }

    /**
     * Mục drawer menu Tour (header).
     * Lấy type theme + duration (chủ đề / thời lượng) — không lấy region / package.
     * Seed cũ / một số project lưu thời lượng là `duration`; seed mới dùng `theme`.
     *
     * @return list<array{slug: string, name: string, countrySlug: string, tagline: string, description: string, tourCount: int}>
     */
    public function tourThemesForNav(): array
    {
        $navTypes = [TourCategory::TYPE_THEME, TourCategory::TYPE_DURATION];

        return $this->remember('tourThemes', fn () => TourCategory::query()
            ->where('is_active', true)
            ->whereIn('type', $navTypes)
            ->with(['translations', 'country.translations', 'seoEntry.translations'])
            ->withCount(['packages as tour_count' => fn ($q) => $q->published()->tours()])
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(function (TourCategory $category) {
                $translation = $category->translation($this->locale());
                $countryTrans = $category->country?->translation($this->locale());

                return [
                    'slug' => (string) ($translation?->slug ?? ''),
                    'slugFull' => $this->liveSlugFull($category->seoEntry?->translation($this->locale())),
                    'name' => (string) ($translation?->name ?? ''),
                    'countrySlug' => (string) ($countryTrans?->slug ?? ''),
                    'tagline' => (string) ($translation?->description ?? ''),
                    'description' => (string) ($translation?->description ?? ''),
                    'tourCount' => (int) ($category->tour_count ?? 0),
                    'type' => (string) ($category->type ?? ''),
                ];
            })
            ->filter(fn (array $row) => $row['slug'] !== '' && ($row['countrySlug'] !== '' || $row['slugFull'] !== null))
            ->values()
            ->all());
    }

    public function travelStyles(): array
    {
        if (! TravelStyle::query()->where('is_active', true)->exists()) {
            return SampleData::travelStyles();
        }

        return TravelStyle::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with('translations')
            ->get()
            ->mapWithKeys(fn (TravelStyle $style) => [$style->code => $style->name])
            ->all();
    }

    public function durationBuckets(): array
    {
        return SampleData::durationBuckets();
    }

    public function homeSections(): array
    {
        if ($this->homeSectionsMemo !== null) {
            return $this->homeSectionsMemo;
        }

        if (! HomeSection::query()->active()->exists()) {
            return $this->homeSectionsMemo = apply_site_brand_deep(SampleData::homeSections());
        }

        return $this->homeSectionsMemo = apply_site_brand_deep(HomeSection::query()
            ->active()
            ->with(['translations', 'image'])
            ->get()
            ->mapWithKeys(fn (HomeSection $section) => [$section->key => $this->mapHomeSection($section)])
            ->all());
    }

    public function homeSection(string $key): array
    {
        $section = HomeSection::query()
            ->with(['translations', 'image'])
            ->where('key', $key)
            ->first();

        if ($section) {
            if (! $section->is_active) {
                return ['key' => $key, 'hidden' => true];
            }

            return apply_site_brand_deep($this->mapHomeSection($section));
        }

        return apply_site_brand_deep(SampleData::homeSection($key));
    }

    public function homeSlides(): array
    {
        if (! \App\Models\HomeSlide::query()->active()->exists()) {
            return SampleData::homeSlides();
        }

        $slides = \App\Models\HomeSlide::query()
            ->active()
            ->with(['translations', 'image', 'imageMobile'])
            ->get()
            ->map(fn (\App\Models\HomeSlide $slide) => $this->mapHomeSlide($slide))
            ->values()
            ->all();
        $withImage = array_values(array_filter(
            $slides,
            static fn (array $slide): bool => filled($slide['image'] ?? null) || filled($slide['imageMobile'] ?? null)
        ));

        return $withImage !== [] ? $withImage : $slides;
    }

    public function tours(): array
    {
        if ($this->toursMemo !== null) {
            return $this->toursMemo;
        }

        $rows = $this->packageListingQuery(Package::TYPE_TOUR)->get();
        if ($rows->isEmpty()) {
            return $this->toursMemo = $this->sampleCatalog(fn () => SampleData::tours());
        }

        return $this->toursMemo = $rows
            ->map(fn (Package $package) => $this->mapPackage($package, false, false))
            ->values()
            ->all();
    }

    public function tour(string $slug): ?array
    {
        return $this->remember('tour:'.$slug, function () use ($slug) {
            $package = $this->findPackageBySlug($slug, Package::TYPE_TOUR);
            if ($package) {
                return $this->mapPackage($package);
            }

            return Package::query()->published()->tours()->exists() ? null : $this->sampleCatalog(fn () => SampleData::tour($slug), null);
        });
    }

    public function featuredTours(int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));

        return array_slice($this->remember('featuredTours', fn () => $this->loadFeaturedTours(12)), 0, $limit);
    }

    protected function loadFeaturedTours(int $limit): array
    {
        $cardWith = [
            'package.translations',
            'package.country.translations',
            'package.countries.translations',
            'package.travelStyles',
            'package.seoEntry.translations',
        ] + $this->coverOnly('package.');

        $packages = HomeFeaturedTour::query()
            ->orderBy('sort')
            ->with($cardWith)
            ->get()
            ->map(fn (HomeFeaturedTour $row) => $row->package)
            ->filter(fn (?Package $package) => $package && $package->status === 'published' && $package->type === Package::TYPE_TOUR)
            ->take($limit);

        if ($packages->isNotEmpty()) {
            return $packages
                ->map(fn (Package $package) => $this->mapPackageCard($package, false))
                ->values()
                ->all();
        }

        return $this->sampleCatalog(
            fn () => SampleData::featuredTours($limit),
            null,
        ) ?? $this->packageCardQuery(Package::TYPE_TOUR)
            ->limit($limit)
            ->get()
            ->map(fn (Package $package) => $this->mapPackageCard($package, false))
            ->values()
            ->all();
    }

    public function featuredCruises(int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));
        $cardWith = [
            'package.translations',
            'package.country.translations',
            'package.countries.translations',
            'package.travelStyles',
            'package.seoEntry.translations',
        ] + $this->coverOnly('package.');

        $packages = HomeFeaturedCruise::query()
            ->orderBy('sort')
            ->with($cardWith)
            ->get()
            ->map(fn (HomeFeaturedCruise $row) => $row->package)
            ->filter(fn (?Package $package) => $package && $package->status === 'published' && $package->type === Package::TYPE_CRUISE)
            ->take($limit);

        if ($packages->isNotEmpty()) {
            return $packages
                ->map(fn (Package $package) => $this->mapPackageCard($package, true))
                ->values()
                ->all();
        }

        return $this->sampleCatalog(
            fn () => SampleData::featuredCruises($limit),
            null,
        ) ?? $this->packageCardQuery(Package::TYPE_CRUISE)
            ->limit($limit)
            ->get()
            ->map(fn (Package $package) => $this->mapPackageCard($package, true))
            ->values()
            ->all();
    }

    /**
     * Dịch vụ nổi bật theo cụm (home / merchandising).
     * Ưu tiên danh sách curated `home_featured_services`; không có thì is_featured + sort.
     *
     * @return list<array<string, mixed>>
     */
    public function featuredServices(string $cluster, int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));

        if (! config("services_catalog.clusters.{$cluster}")) {
            return [];
        }

        // Card-only — không FAQ / price table (home + listing compact)
        $with = [
            'translations', 'category', 'country.translations',
            'seoEntry.translations',
            'priceTable.periods.rates',
        ] + $this->coverOnly();

        if (HomeFeaturedSchema::hasServices()) {
            $curated = HomeFeaturedService::query()
                ->orderBy('sort')
                ->with(['service' => fn ($q) => $q->with($with)])
                ->whereHas(
                    'service',
                    fn ($q) => $q->published()->forCluster($cluster),
                )
                ->get()
                ->map(fn (HomeFeaturedService $row) => $row->service)
                ->filter()
                ->take($limit);

            if ($curated->isNotEmpty()) {
                return $curated
                    ->map(fn (Service $s) => $this->mapService($s, false))
                    ->values()
                    ->all();
            }
        }

        $query = Service::query()
            ->published()
            ->forCluster($cluster)
            ->with($with);

        if (! Service::query()->published()->forCluster($cluster)->exists()) {
            return $this->sampleCatalog(fn () => SampleData::featuredServices($cluster, $limit));
        }

        $featured = (clone $query)
            ->featured()
            ->orderBy('sort')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($featured->count() < $limit) {
            $exclude = $featured->pluck('id')->all();
            $fill = (clone $query)
                ->when($exclude !== [], fn ($q) => $q->whereNotIn('id', $exclude))
                ->orderBy('sort')
                ->orderByDesc('id')
                ->limit($limit - $featured->count())
                ->get();
            $featured = $featured->concat($fill);
        }

        return $featured
            ->map(fn (Service $s) => $this->mapService($s, false))
            ->values()
            ->all();
    }

    /**
     * Có curated dịch vụ bổ trợ trên trang chủ? (không hydrate payload — chỉ check tồn tại)
     */
    public function hasFeaturedSupportServices(): bool
    {
        if (! HomeFeaturedSchema::hasServices()) {
            return false;
        }

        $clusters = HomeFeaturedService::SUPPORT_CLUSTERS;

        return HomeFeaturedService::query()
            ->whereHas(
                'service',
                fn ($q) => $q->published()->whereIn('cluster', $clusters),
            )
            ->exists();
    }

    /**
     * Dịch vụ bổ trợ curated trên trang chủ (stay / experience / other).
     * Rỗng → blade giữ hub links mặc định.
     *
     * @return list<array<string, mixed>>
     */
    public function featuredSupportServices(int $limit = 12): array
    {
        $limit = max(1, min(12, $limit));
        $clusters = HomeFeaturedService::SUPPORT_CLUSTERS;

        $with = [
            'translations', 'category', 'country.translations',
            'seoEntry.translations',
            'priceTable.periods.rates',
        ] + $this->coverOnly();

        if (! HomeFeaturedSchema::hasServices()) {
            return [];
        }

        return HomeFeaturedService::query()
            ->orderBy('sort')
            ->with(['service' => fn ($q) => $q->with($with)])
            ->whereHas(
                'service',
                fn ($q) => $q->published()->whereIn('cluster', $clusters),
            )
            ->get()
            ->map(fn (HomeFeaturedService $row) => $row->service)
            ->filter()
            ->take($limit)
            ->map(fn (Service $s) => $this->mapService($s, false))
            ->values()
            ->all();
    }

    public function toursByCountry(string $countrySlug): array
    {
        if (! Package::query()->published()->tours()->exists()) {
            return $this->sampleCatalog(fn () => SampleData::toursByCountry($countrySlug));
        }

        $country = $this->findCountryBySlug($countrySlug);
        if (! $country) {
            return [];
        }

        return $this->packageListingQuery(Package::TYPE_TOUR)
            ->where(function ($q) use ($country) {
                $q->where('country_id', $country->id)
                    ->orWhereHas('countries', fn ($c) => $c->where('countries.id', $country->id));
            })
            ->get()
            ->map(fn (Package $package) => $this->mapPackage($package, false, false))
            ->values()
            ->all();
    }

    public function tourCategory(string $countrySlug, string $categorySlug): ?array
    {
        if ($categorySlug === '') {
            return null;
        }

        return $this->remember('tourCategory:'.$countrySlug.':'.$categorySlug, function () use ($countrySlug, $categorySlug) {
            $with = ['translations', 'country.translations', 'faqs.translations', 'mediaAttachments.media', 'seoEntry.translations'];
            $routed = $this->routedReference(TourCategory::class, $categorySlug);
            if ($routed) {
                return $this->mapTourCategory($routed->loadMissing($with));
            }

            $ids = $this->languageIdChain();
            $country = $countrySlug !== '' ? $this->findCountryBySlug($countrySlug) : null;
            $category = TourCategory::query()
                ->where('is_active', true)
                ->when($country, fn ($q) => $q->where('country_id', $country->id), fn ($q) => $q->whereNull('country_id'))
                ->where(function ($q) use ($ids, $categorySlug) {
                    $q->whereHas('translations', fn ($t) => $t->whereIn('language_id', $ids)->where('slug', $categorySlug))
                        ->orWhereHas('seoEntry.translations', fn ($t) => $t->whereIn('language_id', $ids)->where('slug', $categorySlug));
                })
                ->with($with)
                ->first();

            return $category ? $this->mapTourCategory($category) : null;
        });
    }

    public function toursByCategory(string $countrySlug, string $categorySlug): array
    {
        $category = $this->tourCategory($countrySlug, $categorySlug);
        if (! $category) {
            return [];
        }

        // Nguồn đúng = pivot package_tour_category (nhiều–nhiều).
        // Không khóa theo country/zone của trang danh mục: chủ đề gắn HUB zone
        // nhưng tour có thể thuộc huyện/combo khác.
        return $this->packageListingQuery(Package::TYPE_TOUR)
            ->whereHas('categories', function ($q) use ($category) {
                $q->where('tour_categories.id', $category['id']);
            })
            ->get()
            ->map(fn (Package $package) => $this->mapPackage($package, false, false))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapTourCategory(TourCategory $category): array
    {
        $translation = $category->translation($this->locale());
        $country = $category->country;
        $countryTrans = $country?->translation($this->locale());
        $seoTrans = $category->seoEntry?->translation($this->locale());
        $cover = $category->coverUrl('lg') ?: $category->coverUrl('card');
        $subtitle = trim((string) ($translation?->description ?? ''));
        $seoBody = trim((string) ($translation?->seo_intro ?? ''));

        return [
            'id' => $category->id,
            'kind' => 'tour_category',
            'slug' => $translation?->slug ?? '',
            'slugFull' => $this->liveSlugFull($seoTrans),
            'name' => $translation?->name ?? '',
            'title' => $translation?->name ?? '',
            'type' => $category->type,
            'subtitle' => $subtitle,
            'description' => $subtitle,
            'seoBody' => $seoBody,
            'seoIntro' => $seoBody,
            'seoTitle' => apply_site_brand((string) ($seoTrans?->seo_title ?? ($translation?->name ?? ''))),
            'seoDescription' => apply_site_brand((string) ($seoTrans?->seo_description ?: $subtitle)),
            'countrySlug' => $countryTrans?->slug ?? '',
            'countryName' => $countryTrans?->name ?? '',
            'banner' => $cover,
            'bannerSrcset' => $category->coverSrcset(),
            'faqs' => $category->faqs->where('is_active', true)->map(fn (Faq $faq) => [
                'q' => apply_site_brand($faq->question),
                'a' => apply_site_brand($faq->answer),
            ])->values()->all(),
        ];
    }

    public function cruiseType(string $slug): ?array
    {
        foreach ($this->cruiseTypes() as $type) {
            if (($type['slug'] ?? '') === $slug) {
                return $type;
            }
        }

        return null;
    }

    /** @return array<string, int> */
    protected function cruiseCountsByType(): array
    {
        return $this->remember('cruiseCounts', fn () => Package::query()
            ->published()
            ->cruises()
            ->selectRaw('cruise_type, count(*) as aggregate')
            ->groupBy('cruise_type')
            ->pluck('aggregate', 'cruise_type')
            ->map(fn ($n) => (int) $n)
            ->all());
    }

    public function cruiseTypes(): array
    {
        return $this->remember('cruiseTypes', fn () => $this->loadCruiseTypes());
    }

    protected function loadCruiseTypes(): array
    {
        $types = CruiseType::query()->active()->with(['banner', 'cover', 'seoEntry.translations'])->get();

        if ($types->isNotEmpty()) {
            return $types
                ->map(fn (CruiseType $type) => $this->mapCruiseType($type))
                ->values()
                ->all();
        }

        $counts = $this->cruiseCountsByType();
        if ($counts === []) {
            return array_map(
                fn (array $row) => $this->normalizeCruiseTypeRow($row),
                $this->sampleCatalog(fn () => SampleData::cruiseTypes()),
            );
        }

        $labels = [
            'du-thuyen-ha-long' => 'Du thuyền Hạ Long',
            'du-thuyen-mekong' => 'Du thuyền Mekong',
            'du-thuyen-lan-ha' => 'Du thuyền Lan Hạ',
        ];

        return collect(array_keys($counts))
            ->filter()
            ->map(fn ($type) => $this->normalizeCruiseTypeRow([
                'slug' => $type,
                'name' => $labels[$type] ?? ucfirst(str_replace('-', ' ', $type)),
                'count' => $counts[$type],
                'image' => null,
                'imageHero' => null,
                'imageSrcset' => null,
            ]))
            ->values()
            ->all();
    }

    /**
     * Seed và fallback cũ không có seoTitle; trang danh sách đọc khóa này.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function normalizeCruiseTypeRow(array $row): array
    {
        $name = (string) ($row['title'] ?? $row['name'] ?? '');
        $row['name'] = (string) ($row['name'] ?? $name);
        $row['title'] = $name;
        $row['seoTitle'] = (string) (($row['seoTitle'] ?? '') ?: ($name !== '' ? seo_page_title($name) : ''));
        $row['seoDescription'] = (string) ($row['seoDescription'] ?? $row['subtitle'] ?? $row['intro'] ?? '');

        return $row;
    }

    /**
     * @return array{slug: string, name: string, count: int, image: ?string, imageHero: ?string, imageSrcset: ?string}
     */
    protected function mapCruiseType(CruiseType $type): array
    {
        $cardImage = $type->coverUrl('card') ?: $type->bannerUrl('card');
        $heroImage = $type->bannerUrl('lg') ?: $type->bannerUrl('full') ?: $cardImage;
        $subtitle = trim((string) ($type->intro ?? ''));
        $seoBody = trim((string) ($type->seo_body ?: $type->intro ?? ''));
        $seoTrans = $type->seoEntry?->translation($this->locale());

        return [
            'slug' => $type->slug,
            'slugFull' => $this->liveSlugFull($seoTrans),
            'name' => $type->name,
            'title' => $type->name,
            'subtitle' => $subtitle,
            'seoBody' => $seoBody,
            'intro' => $subtitle,
            'seoTitle' => apply_site_brand((string) ($seoTrans?->seo_title ?? $type->name)),
            'seoDescription' => apply_site_brand((string) ($seoTrans?->seo_description ?: $subtitle)),
            'count' => $this->cruiseCountsByType()[$type->slug] ?? 0,
            'image' => $cardImage,
            'imageHero' => $heroImage,
            'banner' => $heroImage,
            'imageSrcset' => $type->coverSrcset() ?: $type->bannerSrcset(),
            'bannerSrcset' => $type->bannerSrcset() ?: $type->coverSrcset(),
        ];
    }

    public function cruises(): array
    {
        if ($this->cruisesMemo !== null) {
            return $this->cruisesMemo;
        }

        $rows = $this->packageListingQuery(Package::TYPE_CRUISE)->get();
        if ($rows->isEmpty()) {
            return $this->cruisesMemo = $this->sampleCatalog(fn () => SampleData::cruises());
        }

        return $this->cruisesMemo = $rows
            ->map(fn (Package $package) => $this->mapPackage($package, true, false))
            ->values()
            ->all();
    }

    public function cruise(string $slug): ?array
    {
        return $this->remember('cruise:'.$slug, function () use ($slug) {
            $package = $this->findPackageBySlug($slug, Package::TYPE_CRUISE);
            if ($package) {
                return $this->mapPackage($package, true);
            }

            return Package::query()->published()->cruises()->exists() ? null : $this->sampleCatalog(fn () => SampleData::cruise($slug), null);
        });
    }

    public function articles(): array
    {
        return $this->remember('articles', function () {
            $rows = $this->articleCardQuery()->get();
            if ($rows->isEmpty()) {
                return $this->sampleCatalog(fn () => SampleData::articles());
            }

            return $rows->map(fn (Article $article) => $this->mapArticle($article, false))->values()->all();
        });
    }

    public function article(string $slug): ?array
    {
        return $this->remember('article:'.$slug, function () use ($slug) {
            $article = $this->findArticleBySlug($slug);
            if ($article) {
                return $this->mapArticle($article);
            }

            return Article::query()->published()->exists() ? null : $this->sampleCatalog(fn () => SampleData::article($slug), null);
        });
    }

    /** Bài liên quan: chỉ nạp đúng số lượng cần hiển thị. */
    public function relatedArticles(array $article, int $limit = 2): array
    {
        $id = (int) ($article['id'] ?? 0);
        if ($id <= 0) {
            return array_slice(array_values(array_filter(
                $this->articles(),
                fn (array $a) => ($a['slug'] ?? '') !== ($article['slug'] ?? ''),
            )), 0, $limit);
        }

        $model = Article::query()->find($id, ['id', 'blog_category_id', 'country_id']);
        $rows = collect();
        foreach (['blog_category_id', 'country_id'] as $col) {
            if ($model?->{$col} && $rows->isEmpty()) {
                $rows = $this->articleCardQuery()
                    ->where($col, $model->{$col})
                    ->where('id', '!=', $id)
                    ->limit($limit)
                    ->get();
            }
        }
        if ($rows->isEmpty()) {
            $rows = $this->articleCardQuery()->where('id', '!=', $id)->limit($limit)->get();
        }

        return $rows->map(fn (Article $a) => $this->mapArticle($a, false))->values()->all();
    }

    public function articlesByCountry(string $countrySlug): array
    {
        if (! Article::query()->published()->exists()) {
            return $this->sampleCatalog(fn () => SampleData::articlesByCountry($countrySlug));
        }

        $country = $this->findCountryBySlug($countrySlug);
        if (! $country) {
            return [];
        }

        return $this->articleCardQuery()
            ->where('country_id', $country->id)
            ->get()
            ->map(fn (Article $article) => $this->mapArticle($article, false))
            ->values()
            ->all();
    }

    /** Điểm đến có bài cẩm nang (sidebar). */
    public function guideCountries(): array
    {
        return $this->remember('guideCountries', function () {
            $ids = Article::query()->published()->whereNotNull('country_id')->distinct()->pluck('country_id');
            if ($ids->isEmpty()) {
                return $this->sampleCatalog(fn () => $this->countries());
            }

            return Country::query()
                ->active()
                ->whereIn('id', $ids)
                ->with('translations')
                ->get()
                ->map(fn (Country $c) => [
                    'slug' => (string) ($c->translation($this->locale())?->slug ?? ''),
                    'name' => (string) ($c->translation($this->locale())?->name ?? ''),
                ])
                ->filter(fn (array $c) => $c['slug'] !== '' && $c['name'] !== '')
                ->values()
                ->all();
        });
    }

    public function blogCategoryBySlug(string $slug): ?array
    {
        foreach ($this->blogCategories() as $category) {
            if (($category['slug'] ?? '') === $slug) {
                return $category;
            }
        }

        return null;
    }

    public function articlesByCategorySlug(string $categorySlug): array
    {
        if ($categorySlug === '') {
            return [];
        }

        if (! Article::query()->published()->exists()) {
            return array_values(array_filter(
                $this->sampleCatalog(fn () => SampleData::articles()),
                fn ($a) => ($a['categorySlug'] ?? '') === $categorySlug
            ));
        }

        $ids = $this->languageIdChain();
        if ($ids === []) {
            return [];
        }

        $category = BlogCategory::query()
            ->where('is_active', true)
            ->whereHas('translations', fn ($q) => $q->whereIn('language_id', $ids)->where('slug', $categorySlug))
            ->first();

        if (! $category) {
            return [];
        }

        return $this->articleCardQuery()
            ->where('blog_category_id', $category->id)
            ->get()
            ->map(fn (Article $article) => $this->mapArticle($article, false))
            ->values()
            ->all();
    }

    public function blogCategories(): array
    {
        return $this->remember('blogCategories', function () {
            $rows = BlogCategory::query()
                ->where('is_active', true)
                ->orderBy('sort')
                ->with(['translations', 'country.translations', 'seoEntry.translations'])
                ->withCount(['articles as published_count' => fn ($q) => $q->published()])
                ->get();
            if ($rows->isEmpty()) {
                return $this->sampleCatalog(fn () => SampleData::blogCategories());
            }

            return $rows
                ->map(function (BlogCategory $category) {
                    $countryTranslation = $category->country?->translation($this->locale());
                    $translation = $category->translation($this->locale());
                    $seoTrans = $category->seoEntry?->translation($this->locale());
                    $description = trim((string) ($translation?->seo_intro ?? ''));

                    return [
                        'id' => (int) $category->id,
                        'slug' => $category->slug,
                        'slugFull' => $this->liveSlugFull($seoTrans),
                        'name' => $category->name,
                        'description' => $description,
                        'seoDescription' => apply_site_brand((string) ($seoTrans?->seo_description ?: $description)),
                        'countrySlug' => $countryTranslation?->slug ?? '',
                        'count' => (int) $category->published_count,
                    ];
                })
                ->values()
                ->all();
        });
    }

    public function contentTags(): array
    {
        if (! ContentTypeTag::query()->where('is_active', true)->exists()) {
            return SampleData::contentTags();
        }

        return ContentTypeTag::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with('translations')
            ->get()
            ->map(fn (ContentTypeTag $tag) => $tag->label)
            ->values()
            ->all();
    }

    public function popularKeywords(): array
    {
        if (! KeywordTag::query()->where('is_active', true)->exists()) {
            return SampleData::popularKeywords();
        }

        return KeywordTag::query()
            ->where('is_active', true)
            ->orderByDesc('weight')
            ->with('translations')
            ->get()
            ->map(fn (KeywordTag $tag) => $tag->label)
            ->values()
            ->all();
    }

    /**
     * Tìm kiếm toàn site (tour, điểm đến, bài viết, du thuyền).
     *
     * @return array{tours: list<array>, destinations: list<array>, articles: list<array>, cruises: list<array>}
     */
    public function search(string $q, int $limit = 24): array
    {
        $needle = mb_strtolower(trim($q));
        if ($needle === '') {
            return ['tours' => [], 'destinations' => [], 'articles' => [], 'cruises' => []];
        }

        $match = function (array $haystacks) use ($needle): bool {
            foreach ($haystacks as $text) {
                if ($text !== '' && mb_stripos((string) $text, $needle) !== false) {
                    return true;
                }
            }

            return false;
        };

        $destinations = array_values(array_filter(
            hub_enabled('tours_hub') ? $this->countries() : [],
            fn (array $c) => $match([$c['name'] ?? '', $c['tagline'] ?? '', $c['slug'] ?? ''])
        ));

        $tours = array_values(array_filter(
            $this->tours(),
            fn (array $t) => $match([
                $t['title'] ?? '',
                $t['country'] ?? '',
                $t['start'] ?? '',
                $t['end'] ?? '',
                implode(' ', $t['places'] ?? []),
                $t['quote']['text'] ?? '',
            ])
        ));

        $cruises = array_values(array_filter(
            $this->cruises(),
            fn (array $c) => $match([
                $c['title'] ?? '',
                $c['country'] ?? '',
                $c['start'] ?? '',
                $c['end'] ?? '',
            ])
        ));

        $articles = array_values(array_filter(
            $this->articles(),
            fn (array $a) => $match([
                $a['title'] ?? '',
                $a['excerpt'] ?? '',
                $a['country'] ?? '',
                $a['category'] ?? '',
                implode(' ', $a['tags'] ?? []),
            ])
        ));

        return [
            'destinations' => array_slice($destinations, 0, min(8, $limit)),
            'tours' => array_slice($tours, 0, $limit),
            'cruises' => array_slice($cruises, 0, min(12, $limit)),
            'articles' => array_slice($articles, 0, min(12, $limit)),
        ];
    }

    public function testimonials(bool $homeOnly = false, ?int $limit = null): array
    {
        if ($homeOnly && HomeFeaturedSchema::hasReviews()) {
            $curated = HomeFeaturedReview::query()
                ->orderBy('sort')
                ->with(['review.avatar', 'review.mediaAttachments.media', 'review.reviewable'])
                ->whereHas('review', fn ($q) => $q->published())
                ->when($limit, fn ($q) => $q->limit($limit))
                ->get()
                ->map(fn (HomeFeaturedReview $row) => $row->review)
                ->filter();

            if ($curated->isNotEmpty()) {
                $mapped = $curated
                    ->map(fn (Review $review) => $this->mapReview($review))
                    ->values()
                    ->all();

                return $limit ? array_slice($mapped, 0, $limit) : $mapped;
            }
        }

        if (! Review::query()->published()->exists()) {
            $sample = SampleData::testimonials();

            return $limit ? array_slice($sample, 0, $limit) : $sample;
        }

        $query = Review::query()
            ->published()
            ->with(['avatar', 'mediaAttachments.media', 'reviewable'])
            ->orderBy('sort')
            ->orderByDesc('id');

        if ($homeOnly && Review::query()->published()->where('show_on_home', true)->exists()) {
            $query->where('show_on_home', true);
        }

        if ($limit) {
            $query->limit(max(1, min(24, $limit)));
        }

        return $query
            ->get()
            ->map(fn (Review $review) => $this->mapReview($review))
            ->values()
            ->all();
    }

    /**
     * @return array{name: string, country: string, flag: string, rating: float, quote: string, photos: int, photoUrls: list<string>, avatar: ?string, trip: string, reviewedOn: ?string}
     */
    protected function mapReview(Review $review): array
    {
        $avatar = media_payload($review->avatar, 'thumb');
        $photos = $review->galleryPayloads(3, 'thumb');

        return [
            'name' => $review->author_name,
            'country' => $review->author_country ?? '',
            'flag' => $this->countryFlag($review->author_country_code),
            'rating' => (float) $review->rating,
            'quote' => $review->content,
            'photos' => $review->displayPhotosCount(),
            'photoUrls' => array_values(array_filter(array_column($photos, 'src'))),
            'photoSrcsets' => array_values(array_filter(array_column($photos, 'srcset'))),
            'avatar' => $avatar['src'],
            'avatarSrcset' => $avatar['srcset'],
            'trip' => $review->question_title
                ?? (is_object($review->reviewable) && isset($review->reviewable->title) ? (string) $review->reviewable->title : ''),
            'reviewedOn' => optional($review->reviewed_on)?->format('d/m/Y'),
        ];
    }

    public function team(): array
    {
        return $this->remember('team', fn () => $this->loadTeam());
    }

    protected function loadTeam(): array
    {
        if (! \App\Support\HubRegistry::isEnabled('team_hub')) {
            return [];
        }
        if (! TeamMember::query()->where('is_active', true)->exists()) {
            return array_map(fn (array $row) => $this->mapSampleTeamCard($row), SampleData::team());
        }

        return TeamMember::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with(['translations', 'avatar', 'seoEntry.translations'])
            ->get()
            ->map(fn (TeamMember $member) => $this->mapTeamCard($member))
            ->values()
            ->all();
    }

    public function teamForHome(): array
    {
        return $this->remember('teamForHome', fn () => $this->loadTeamForHome());
    }

    protected function loadTeamForHome(): array
    {
        if (! \App\Support\HubRegistry::isEnabled('team_hub')) {
            return [];
        }
        if (HomeFeaturedSchema::hasTeamMembers()) {
            $curated = HomeFeaturedTeamMember::query()
            ->orderBy('sort')
            ->with(['teamMember.translations', 'teamMember.avatar', 'teamMember.seoEntry.translations'])
            ->whereHas('teamMember', fn ($q) => $q->where('is_active', true))
            ->get()
            ->map(fn (HomeFeaturedTeamMember $row) => $row->teamMember)
            ->filter();

        if ($curated->isNotEmpty()) {
            return $curated
                ->map(fn (TeamMember $member) => $this->mapTeamCard($member))
                ->values()
                ->all();
        }
        }

        $members = TeamMember::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with(['translations', 'avatar', 'seoEntry.translations'])
            ->get();
        if ($members->isEmpty()) {
            return array_map(fn (array $row) => $this->mapSampleTeamCard($row), SampleData::team());
        }
        $onHome = $members->filter(fn (TeamMember $m) => (bool) $m->show_on_home);

        return ($onHome->isNotEmpty() ? $onHome : $members)
            ->map(fn (TeamMember $member) => $this->mapTeamCard($member))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapTeamCard(TeamMember $member): array
    {
        $locale = app()->getLocale();
        $seoTrans = $member->seoEntry?->translation($locale);

        return [
            'id' => $member->id,
            'name' => $member->name,
            'role' => $member->role,
            'bio' => $member->short_bio,
            'image' => $member->avatarUrl('thumb'),
            'imageSrcset' => $member->avatarSrcset(),
            'slug' => $seoTrans?->slug,
            'url' => $seoTrans ? seo_public_url($seoTrans, $locale) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function mapSampleTeamCard(array $row): array
    {
        return [
            'id' => null,
            'name' => $row['name'],
            'role' => $row['role'],
            'bio' => $row['bio'] ?? $row['short_bio'] ?? null,
            'image' => $row['image'] ?? null,
            'imageSrcset' => $row['imageSrcset'] ?? null,
            'slug' => $row['slug'] ?? null,
            'url' => $row['url'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatTeamMember(TeamMember $member): array
    {
        $locale = app()->getLocale();

        $member->loadMissing([
            'translations',
            'avatar',
            'seoEntry.translations',
            'achievements',
            'skills',
            'experiences.items',
            'degrees.items',
            'activityImages.media',
        ]);

        $seoTrans = $member->seoEntry?->translation($locale);
        $rating = (float) ($member->seoEntry?->rating_aggregate_star ?? 5);
        $ratingCount = (int) ($member->seoEntry?->rating_aggregate_count ?? 0);

        $languages = $member->languages;
        if (is_array($languages)) {
            $languagesLabel = implode(', ', array_filter(array_map('strval', $languages)));
        } else {
            $languagesLabel = is_string($languages) ? $languages : '';
        }

        return [
            'id' => $member->id,
            'name' => $member->name,
            'role' => $member->role,
            'short_bio' => $member->short_bio,
            'bio_html' => $member->bio_html,
            'image' => $member->avatarUrl('lg') ?? $member->avatarUrl('thumb'),
            'imageSrcset' => $member->avatarSrcset(),
            'phone' => $member->phone,
            // Email mẫu của seed (@*.dev) không hiển thị công khai.
            'email' => preg_match('/@[^@]+\.(dev|local|test)$/i', (string) $member->email) ? null : $member->email,
            'area' => $member->area,
            'years_experience' => $member->years_experience,
            'languages' => $languagesLabel,
            'stat_clients' => (int) $member->stat_clients,
            'stat_tours' => (int) $member->stat_tours,
            'stat_awards' => (int) $member->stat_awards,
            'is_verified' => (bool) $member->is_verified,
            'slug' => $seoTrans?->slug,
            'url' => $seoTrans ? seo_public_url($seoTrans, $locale) : null,
            'rating' => $rating,
            'rating_count' => $ratingCount,
            'achievements' => $member->achievements->map(fn ($a) => [
                'content' => $a->content,
            ])->values()->all(),
            'skills' => $member->skills->map(fn ($s) => [
                'skill' => $s->skill,
                'percent' => (int) $s->percent,
            ])->values()->all(),
            'experiences' => $member->experiences->map(fn ($e) => [
                'title' => $e->title,
                'company' => $e->company,
                'items' => $e->items->pluck('content')->values()->all(),
            ])->values()->all(),
            'degrees' => $member->degrees->map(fn ($d) => [
                'title' => $d->title,
                'school' => $d->school,
                'items' => $d->items->pluck('content')->values()->all(),
            ])->values()->all(),
            'activity_images' => $member->activityImages->map(fn ($img) => [
                'url' => $img->imageUrl('lg') ?? $img->imageUrl(),
                'thumb' => $img->thumbUrl() ?? $img->imageUrl('thumb'),
            ])->filter(fn ($row) => filled($row['url']))->values()->all(),
        ];
    }

    public function offices(): array
    {
        if (! Office::query()->where('is_active', true)->exists()) {
            return SampleData::offices();
        }

        return Office::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with('translations')
            ->get()
            ->map(fn (Office $office) => [
                'city' => $office->city_label,
                'address' => $office->address_line,
                'phone' => $office->phone ?? '',
            ])
            ->values()
            ->all();
    }

    public function usps(): array
    {
        if (! Usp::query()->where('is_active', true)->exists()) {
            return SampleData::usps();
        }

        return Usp::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with('translations')
            ->get()
            ->map(fn (Usp $usp) => [
                'icon' => Usp::normalizeIcon($usp->icon),
                'title' => $usp->title,
                'desc' => $usp->description,
            ])
            ->values()
            ->all();
    }

    public function heroPills(): array
    {
        if (! HeroPill::query()->where('is_active', true)->exists()) {
            return $this->sampleCatalog(fn () => SampleData::heroPills());
        }

        return HeroPill::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with(['translations', 'tourCategory.country.translations', 'tourCategory.translations', 'tourCategory.seoEntry.translations', 'country.translations', 'country.seoEntry.translations'])
            ->get()
            ->map(fn (HeroPill $pill) => [
                'label' => $pill->resolveDefaultLabel($this->locale()),
                'url' => $pill->resolveUrl($this->locale()),
            ])
            // Pill chưa gắn đích hoặc trỏ tới trang đã gỡ không hiển thị.
            ->filter(fn (array $pill) => $pill['url'] !== '' && $pill['url'] !== '#' && $this->liveLink((string) $pill['url']) !== null)
            ->values()
            ->all();
    }

    /** Liên kết do CMS cấu hình; null khi trang đích đã gỡ, thuộc hub tắt hoặc là danh mục trống. */
    protected function liveLink(?string $url): ?string
    {
        if (! filled($url)) {
            return null;
        }
        $resolver = internal_links();
        $resolved = $resolver->resolve($url);
        if ($resolved === null) {
            return null;
        }
        $ref = $resolver->referenceFor($resolved);

        return $ref !== null && PageSeo::isEmptyListing($ref[0], $ref[1]) ? null : $url;
    }

    public function values(): array
    {
        if (! CompanyValue::query()->where('is_active', true)->exists()) {
            return SampleData::values();
        }

        return CompanyValue::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with('translations')
            ->get()
            ->map(fn (CompanyValue $value) => [
                'name' => $value->name,
                'desc' => $value->description,
            ])
            ->values()
            ->all();
    }

    public function reasons(): array
    {
        if (! ReasonToChooseUs::query()->where('is_active', true)->exists()) {
            return SampleData::reasons();
        }

        return ReasonToChooseUs::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with('translations')
            ->get()
            ->map(fn (ReasonToChooseUs $reason) => [
                'title' => $reason->title,
                'desc' => $reason->description,
            ])
            ->values()
            ->all();
    }

    public function referencePersons(): array
    {
        if (! ReferencePerson::query()->where('is_active', true)->exists()) {
            return SampleData::referencePersons();
        }

        return ReferencePerson::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with(['country.translations', 'photo'])
            ->get()
            ->map(fn (ReferencePerson $person) => [
                'name' => $person->name,
                'country' => $person->country?->name ?? '',
                'email' => $person->email ?? '',
                'phone' => $person->phone ?? '',
                'skype' => $person->skype ?? '',
                'image' => $person->photoUrl('card'),
                'imageSrcset' => $person->photoSrcset(),
            ])
            ->values()
            ->all();
    }

    /**
     * Nội dung CMS trang Về chúng tôi (SEO, chrome sections, mission/vision/policy).
     *
     * @return array<string, mixed>
     */
    public function aboutPage(): array
    {
        $fallback = SampleData::aboutPage();
        $profile = CompanyProfile::current();

        if (! $profile) {
            return $fallback;
        }

        $pick = function (?string $value, string $key) use ($fallback): string {
            return filled($value) ? (string) $value : (string) ($fallback[$key] ?? '');
        };

        $nested = function (?string $value, string $section, string $key) use ($fallback): string {
            $fallbackValue = $fallback[$section][$key] ?? '';

            return filled($value) ? (string) $value : (string) $fallbackValue;
        };

        return [
            'seo_title' => $pick($profile->about_seo_title, 'seo_title'),
            'seo_description' => $pick($profile->about_seo_description, 'seo_description'),
            'page_title' => $pick($profile->about_page_title, 'page_title'),
            'page_subtitle' => $pick($profile->about_page_subtitle, 'page_subtitle'),
            'banner' => [
                'src' => $profile->mediaUrl('aboutBanner', 'lg'),
                'srcset' => $profile->mediaSrcset('aboutBanner'),
                'alt' => $fallback['banner']['alt'] ?? $pick($profile->about_page_title, 'page_title'),
            ],
            'mission' => [
                'title' => $nested($profile->mission_title, 'mission', 'title'),
                'text' => $nested($profile->mission_text, 'mission', 'text'),
                'image' => $profile->mediaUrl('missionImage', 'lg'),
                'imageSrcset' => $profile->mediaSrcset('missionImage'),
            ],
            'vision' => [
                'title' => $nested($profile->vision_title, 'vision', 'title'),
                'text' => $nested($profile->vision_text, 'vision', 'text'),
                'image' => $profile->mediaUrl('visionImage', 'lg'),
                'imageSrcset' => $profile->mediaSrcset('visionImage'),
            ],
            'sales_policy' => [
                'title' => $nested($profile->sales_policy_title, 'sales_policy', 'title'),
                'content' => $nested($profile->sales_policy_content, 'sales_policy', 'content'),
                'cta_label' => $nested($profile->sales_policy_cta_label, 'sales_policy', 'cta_label'),
                'cta_url' => filled($profile->sales_policy_cta_url)
                    ? (string) $profile->sales_policy_cta_url
                    : null,
                'image' => $profile->mediaUrl('policyImage', 'lg'),
                'imageSrcset' => $profile->mediaSrcset('policyImage'),
            ],
            'values_section' => [
                'title' => $nested($profile->values_section_title, 'values_section', 'title'),
                'hub_label' => $nested($profile->values_hub_label, 'values_section', 'hub_label'),
                'eyebrow' => (string) ($fallback['values_section']['eyebrow'] ?? ''),
                'subtitle' => (string) ($fallback['values_section']['subtitle'] ?? ''),
            ],
            'reasons_section' => [
                'title' => $nested($profile->reasons_section_title, 'reasons_section', 'title'),
                'cta_label' => $nested($profile->reasons_cta_label, 'reasons_section', 'cta_label'),
                'cta_url' => filled($profile->reasons_cta_url)
                    ? (string) $profile->reasons_cta_url
                    : null,
                'image' => $profile->mediaUrl('reasonsImage', 'lg'),
                'imageSrcset' => $profile->mediaSrcset('reasonsImage'),
                'eyebrow' => (string) ($fallback['reasons_section']['eyebrow'] ?? ''),
                'subtitle' => (string) ($fallback['reasons_section']['subtitle'] ?? ''),
            ],
            'reference_section' => [
                'title' => $nested($profile->reference_section_title, 'reference_section', 'title'),
                'subtitle' => $nested($profile->reference_section_subtitle, 'reference_section', 'subtitle'),
                'eyebrow' => (string) ($fallback['reference_section']['eyebrow'] ?? ''),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function pageChrome(string $key): array
    {
        $chrome = SampleData::pageChrome($key);
        if ($key !== 'team') {
            return $chrome;
        }

        // Nội dung Hub Đội ngũ chỉ ghi đè khi đã được tùy chỉnh khác mặc định.
        $cfg = (array) config('seo.hubs.team_hub', []);
        $hub = $this->listingHub('team_hub');
        $custom = static fn (?string $value, ?string $default): ?string => filled($value)
            && trim((string) $value) !== trim(apply_site_brand((string) $default)) ? (string) $value : null;

        if ($v = $custom($hub['title'], $cfg['default_title'] ?? null)) {
            $chrome['page_title'] = $v;
        }
        if ($v = $custom($hub['subtitle'], $cfg['default_subtitle'] ?? null)) {
            $chrome['page_subtitle'] = $v;
        }
        if ($v = $custom($hub['seoTitle'], $cfg['default_seo_title'] ?? null)) {
            $chrome['seo_title'] = $v;
        }
        if ($v = $custom($hub['seoDescription'], $cfg['default_seo_description'] ?? null)) {
            $chrome['seo_description'] = $v;
        }
        $chrome['banner'] = $hub['listingBanner'];
        $chrome['banner_srcset'] = $hub['listingBannerSrcset'];
        $chrome['seo_body'] = $hub['seoBody'];

        return $chrome;
    }

    public function reviewPlatforms(): array
    {
        $featured = HomeFeaturedReviewPlatform::query()
            ->orderBy('sort')
            ->with('platform')
            ->get()
            ->pluck('platform')
            ->filter(fn ($p) => $p && $p->is_active);

        $platforms = $featured->isNotEmpty()
            ? $featured
            : ReviewPlatform::query()->where('is_active', true)->where('show_on_home', true)->orderBy('sort')->get();

        if ($platforms->isEmpty()) {
            return SampleData::reviewPlatforms();
        }

        return $platforms
            ->map(fn (ReviewPlatform $platform) => [
                'name' => $platform->name,
                'rating' => (float) ($platform->rating ?? 5),
                'quote' => $platform->quote
                    ?: "{$platform->rating}/5 từ {$platform->review_count} đánh giá.",
                'link' => $platform->link_label
                    ?: "Đọc đánh giá trên {$platform->name}",
                'url' => $platform->url ?: '#',
            ])
            ->values()
            ->all();
    }

    public function companyContact(): array
    {
        return \App\Models\CompanyProfile::contact();
    }

    public function quickInquiry(): array
    {
        return $this->homeSection('quick_inquiry');
    }

    /**
     * Tuỳ chọn form «Tour riêng» — label + điểm đến + lưu trú theo seed dự án.
     * Điểm đến mặc định lấy từ countries/zones có show_in_customize_form.
     *
     * @return array{
     *   brand: string,
     *   destinations_label: string,
     *   destinations: list<string>,
     *   accommodation_label: string,
     *   accommodation: list<string>,
     *   budget_note: string
     * }
     */
    public function customizeForm(): array
    {
        $seed = [];
        try {
            $raw = ProjectSeed::get('customize_form', []);
            $seed = is_array($raw) ? $raw : [];
        } catch (\Throwable) {
            $seed = [];
        }

        $pickText = function (string $key, string $fallback) use ($seed): string {
            $val = $seed[$key] ?? null;
            if (is_string($val) && $val !== '') {
                return $val;
            }
            if (is_array($val)) {
                $picked = LocaleContent::pick($val, $this->locale(), null);
                if (is_string($picked) && $picked !== '') {
                    return $picked;
                }
            }

            return $fallback;
        };

        $pickList = function (string $key) use ($seed): array {
            $val = $seed[$key] ?? null;
            if (! is_array($val) || $val === []) {
                return [];
            }
            // { vi: [...], en: [...] } hoặc list phẳng
            if (array_is_list($val)) {
                return array_values(array_filter(array_map('strval', $val)));
            }
            $picked = LocaleContent::pick($val, $this->locale(), $val['vi'] ?? []);
            if (! is_array($picked)) {
                return [];
            }

            return array_values(array_filter(array_map('strval', $picked)));
        };

        $destinations = $pickList('destinations');
        if ($destinations === []) {
            $destinations = $this->customizeFormDestinationsFromCountries();
        }

        $accommodation = $pickList('accommodation');
        if ($accommodation === []) {
            $accommodation = [
                'Tiêu chuẩn (khách sạn 3*)',
                'Cao cấp (khách sạn 4*)',
                'Sang trọng (khách sạn 5*)',
                'Nhờ tư vấn giúp tôi',
            ];
        }

        $brand = (string) ($this->companyContact()['name'] ?? site_brand());

        $isIsland = ($this->serviceCluster('train')['icon'] ?? '') === 'ship';

        return [
            'brand' => $brand,
            'destinations_label' => $pickText(
                'destinations_label',
                $isIsland ? 'Bạn muốn khám phá khu vực nào trên đảo?' : 'Bạn muốn ghé thăm quốc gia nào?'
            ),
            'destinations' => $destinations,
            'accommodation_label' => $pickText('accommodation_label', 'Bạn thích loại lưu trú nào?'),
            'accommodation' => $accommodation,
            'budget_note' => $pickText(
                'budget_note',
                $isIsland
                    ? 'Ngân sách dự kiến (chưa gồm vé tàu cao tốc / đưa đón cửa ngõ)'
                    : 'Ngân sách dự kiến (chưa gồm vé máy bay quốc tế)'
            ),
        ];
    }

    /**
     * Nhãn header / tìm kiếm theo dự án (seed `nav`, không qua admin).
     * `nav.cruise` đổi «Du thuyền» ↔ «Thuyền câu / trải nghiệm biển» tuỳ profile.
     *
     * @return array{
     *   brand: string,
     *   tagline: string,
     *   about_group: string,
     *   tours: array{label: string},
     *   cruise: array{label: string, all_label: string, all_meta: string, search_hint: string, search_placeholder: string, hub_title: string, hub_subtitle: string}
     * }
     */
    public function siteNav(): array
    {
        $contact = $this->companyContact();
        $brand = (string) ($contact['name'] ?? site_brand());
        $tagline = (string) ($contact['tagline'] ?? '');
        if ($tagline === '') {
            $tagline = trim((string) ($contact['slogan'] ?? ''), " \t\n\r\0\x0B\"'");
        }

        return app(NavigationMenuService::class)->siteNavBundle($brand, $tagline, $this->locale());
    }

    /** @return list<array<string, mixed>> */
    public function moreNavItems(): array
    {
        return app(NavigationMenuService::class)->moreMenuItems($this->locale());
    }

    /** @return array<string, mixed>|null */
    public function headerCta(): ?array
    {
        return app(NavigationMenuService::class)->ctaItem($this->locale());
    }

    /** @return list<string> */
    protected function customizeFormDestinationsFromCountries(): array
    {
        if (! Country::query()->active()->exists()) {
            return array_values(array_filter(array_map(
                fn ($c) => (string) ($c['name'] ?? ''),
                array_filter(
                    SampleData::countries(),
                    fn ($c) => ($c['slug'] ?? '') !== 'tour-ket-hop'
                )
            )));
        }

        return Country::query()
            ->active()
            ->where('show_in_customize_form', true)
            ->with('translations')
            ->orderBy('sort')
            ->get()
            ->map(fn (Country $country) => (string) ($country->translation($this->locale())?->name ?? ''))
            ->filter()
            ->values()
            ->all();
    }

    public function toursHub(): array
    {
        return $this->listingHub('tours_hub');
    }

    public function cruisesHub(): array
    {
        return $this->listingHub('cruises_hub');
    }

    public function guideHub(): array
    {
        return $this->listingHub('guide_hub');
    }

    /** @return list<array<string, mixed>> */
    public function serviceClusters(): array
    {
        return $this->remember('serviceClusters', fn () => app(NavigationMenuService::class)->serviceClusters($this->locale()));
    }

    /**
     * Menu chính header — nhãn + drawer danh mục (lọc theo cấu hình admin).
     *
     * @return list<array<string, mixed>>
     */
    public function mainNavDrawers(): array
    {
        $menu = app(NavigationMenuService::class);
        $items = $menu->mainBarItems($this->locale());
        $clustersByCode = collect($this->serviceClusters())->keyBy('code');
        $onMain = collect($items)
            ->filter(static fn (array $row): bool => ($row['kind'] ?? '') === NavigationItem::KIND_SERVICE_CLUSTER)
            ->map(static fn (array $row): string => (string) ($row['reference'] ?? ''))
            ->all();
        // Hub đang bật nhưng không có mục riêng trên menu: gắn liên kết vào menu Dịch vụ.
        $unlisted = $clustersByCode->keys()->diff($onMain)->values()->all();
        $drawers = [];

        foreach ($items as $item) {
            $kind = (string) ($item['kind'] ?? '');
            $slugs = $item['category_slugs'] ?? null;

            if ($kind === NavigationItem::KIND_TOURS_MENU) {
                $allThemes = $this->tourThemesForNav();
                $entries = $this->filterNavEntriesBySlugs($allThemes, $slugs, 'slug');
                // Whitelist rỗng / không khớp mục nào → hiện đủ theme+duration.
                if ($entries === [] && $allThemes !== []) {
                    $entries = $allThemes;
                }
                $drawers[] = [
                    'menu_key' => 'dest',
                    'kind' => $kind,
                    'label' => (string) ($item['label'] ?: 'Tour trọn gói'),
                    'lead_label' => (string) ($item['lead_label'] ?: 'Tất cả tour'),
                    'meta' => (string) ($item['meta'] ?: 'Xem toàn bộ hành trình'),
                    'hub_url' => locale_route('tours.hub'),
                    'flyout' => 'wide',
                    'icon' => 'map-pin',
                    'entries' => $this->mapTourNavEntries($entries),
                    'extras' => [],
                ];

                continue;
            }

            if ($kind === NavigationItem::KIND_CRUISE_MENU) {
                $entries = $this->filterNavEntriesBySlugs($this->cruiseTypes(), $slugs, 'slug');
                $drawers[] = [
                    'menu_key' => 'cruise',
                    'kind' => $kind,
                    'label' => (string) ($item['label'] ?: 'Du thuyền'),
                    'lead_label' => (string) ($item['lead_label'] ?: 'Tất cả du thuyền'),
                    'meta' => (string) ($item['meta'] ?: 'Xem toàn bộ lịch trình du thuyền'),
                    'hub_url' => locale_route('cruises.hub'),
                    'flyout' => 'wide',
                    'icon' => 'cruise',
                    'entries' => $this->mapCruiseNavEntries($entries),
                    'extras' => [],
                ];

                continue;
            }

            if ($kind !== NavigationItem::KIND_SERVICE_CLUSTER) {
                continue;
            }

            $code = (string) ($item['reference'] ?? '');
            if ($code === '') {
                continue;
            }

            $cluster = $clustersByCode->get($code, []);
            $entries = $this->filterNavEntriesBySlugs($this->serviceCategories($code), $slugs, 'slug');
            $extras = [];

            if ($code === 'other') {
                foreach ($unlisted as $other) {
                    $count = $this->serviceCount((string) $other);
                    if ($count < 1) {
                        continue;
                    }
                    $extras[] = [
                        'label' => (string) ($clustersByCode->get($other)['nav_label'] ?? $other),
                        'url' => locale_route('services.hub', ['cluster' => $other]),
                        'count' => $count,
                    ];
                }
            }

            $drawers[] = [
                'menu_key' => 'svc-'.$code,
                'kind' => $kind,
                'cluster' => $code,
                'label' => (string) ($item['label'] ?: ($cluster['nav_label'] ?? $code)),
                'lead_label' => (string) ($item['lead_label'] ?: ('Tất cả '.strtolower((string) ($cluster['nav_label'] ?? $code)))),
                'meta' => (string) ($item['meta'] ?: ($cluster['label'] ?? '')),
                'hub_url' => locale_route('services.hub', ['cluster' => $code]),
                'flyout' => 'sm',
                'icon' => (string) ($cluster['icon'] ?? 'briefcase'),
                'entries' => $this->mapServiceNavEntries($entries, $code),
                'extras' => $extras,
            ];
        }

        $resolver = app(InternalLinkResolver::class);
        if (! $resolver->available()) {
            return $drawers;
        }
        $filled = static function (string $url) use ($resolver): bool {
            $ref = $resolver->referenceFor($url);

            return $ref === null || ! PageSeo::isEmptyListing((string) $ref[0], (int) $ref[1]);
        };

        $visible = [];
        foreach ($drawers as $drawer) {
            if (! $filled((string) $drawer['hub_url'])) {
                continue;
            }
            $drawer['entries'] = array_values(array_filter($drawer['entries'], fn (array $e) => $filled((string) $e['url'])));
            $drawer['extras'] = array_values(array_filter($drawer['extras'], fn (array $e) => $filled((string) $e['url'])));
            $visible[] = $drawer;
        }

        // Không có menu Dịch vụ: đưa các hub chưa có mục riêng lên menu chính.
        if (! in_array('other', array_column($visible, 'cluster'), true)) {
            foreach ($unlisted as $other) {
                $url = locale_route('services.hub', ['cluster' => $other]);
                if ($this->serviceCount((string) $other) < 1 || ! $filled($url)) {
                    continue;
                }
                $cluster = $clustersByCode->get($other);
                $visible[] = [
                    'menu_key' => 'svc-'.$other,
                    'kind' => NavigationItem::KIND_SERVICE_CLUSTER,
                    'cluster' => $other,
                    'label' => (string) $cluster['nav_label'],
                    'lead_label' => (string) ($cluster['lead_label'] ?: ('Tất cả '.mb_strtolower((string) $cluster['nav_label']))),
                    'meta' => (string) $cluster['label'],
                    'hub_url' => $url,
                    'flyout' => 'sm',
                    'icon' => (string) $cluster['icon'],
                    'entries' => array_values(array_filter(
                        $this->mapServiceNavEntries($this->serviceCategories((string) $other), (string) $other),
                        fn (array $e) => $filled((string) $e['url']),
                    )),
                    'extras' => [],
                ];
            }
        }

        return $visible;
    }

    /** Chuyên mục cẩm nang có bài viết, dùng cho menu và sidebar. */
    public function filledBlogCategories(): array
    {
        $empty = PageSeo::emptyCategories()['blog_category'] ?? [];
        $rows = $this->blogCategories();

        return $empty === [] ? $rows : array_values(array_filter($rows, fn (array $c) => ! isset($empty[(int) ($c['id'] ?? 0)])));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>|null  $slugs
     * @return list<array<string, mixed>>
     */
    protected function filterNavEntriesBySlugs(array $rows, ?array $slugs, string $key): array
    {
        if (! is_array($slugs) || $slugs === []) {
            return $rows;
        }

        $allowed = array_flip($slugs);

        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => isset($allowed[(string) ($row[$key] ?? '')]),
        ));
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function mapTourNavEntries(array $rows): array
    {
        return array_values(array_map(fn (array $row): array => [
            'name' => tour_listing_label((string) ($row['name'] ?? ''), prefixIfMissing: false),
            'url' => seo_link($row, 'tours.category', [
                'country' => (string) ($row['countrySlug'] ?? ''),
                'slug' => (string) ($row['slug'] ?? ''),
            ]),
            'meta' => (string) ($row['tagline'] ?? $row['description'] ?? ''),
            'count' => (int) ($row['tourCount'] ?? 0),
        ], $rows));
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function mapCruiseNavEntries(array $rows): array
    {
        return array_values(array_map(fn (array $row): array => [
            'name' => (string) ($row['name'] ?? ''),
            'url' => seo_link($row, 'cruises.index', (string) ($row['slug'] ?? '')),
            'meta' => '',
            'count' => (int) ($row['count'] ?? 0),
        ], $rows));
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function mapServiceNavEntries(array $rows, string $cluster): array
    {
        return array_values(array_map(fn (array $row): array => [
            'name' => (string) ($row['name'] ?? ''),
            'url' => seo_link($row, 'services.index', ['cluster' => $cluster, 'category' => (string) ($row['slug'] ?? '')]),
            'meta' => '',
            'count' => (int) ($row['count'] ?? 0),
        ], $rows));
    }

    public function serviceCluster(string $code): ?array
    {
        return collect($this->serviceClusters())->firstWhere('code', $code);
    }

    /** @return list<string> */
    public function serviceClusterCodes(): array
    {
        return collect($this->serviceClusters())
            ->pluck('code')
            ->filter(fn ($code) => is_string($code) && $code !== '')
            ->values()
            ->all();
    }

    /** Chuẩn hoá ?cluster= cho admin theo danh mục cụm cố định. */
    public function resolveAdminServiceCluster(?string $requested): string
    {
        $catalog = array_keys(config('services_catalog.clusters', []));
        $requested = \App\Support\HubRegistry::normalizeCluster($requested);

        return in_array($requested, $catalog, true) ? $requested : ($catalog[0] ?? 'stay');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function adminServiceClusterOptions(): array
    {
        return collect(app(NavigationMenuService::class)->serviceClusters($this->locale(), true))
            ->map(fn (array $c) => [
                'value' => (string) $c['code'],
                'label' => (string) config('services_catalog.clusters.'.$c['code'].'.label', $c['code']).($c['enabled'] ? '' : ' (đã tắt)'),
            ])
            ->values()
            ->all();
    }

    /** Cụm di chuyển nổi bật trên trang chủ. */
    public function featuredTransportCluster(): string
    {
        return Service::CLUSTER_TRAIN;
    }

    /** Số dịch vụ published theo cluster (cho badge menu). */
    public function serviceCount(?string $cluster = null): int
    {
        $counts = $this->remember('serviceCounts', fn () => Service::query()
            ->published()
            ->selectRaw('cluster, count(*) as aggregate')
            ->groupBy('cluster')
            ->pluck('aggregate', 'cluster')
            ->map(fn ($n) => (int) $n)
            ->all());

        $count = $cluster ? ($counts[$cluster] ?? 0) : array_sum($counts);
        if ($count > 0) {
            return $count;
        }

        if ($counts === [] && ! $this->remember('hasServices', fn () => Service::query()->exists())) {
            return count($this->sampleCatalog(fn () => SampleData::services($cluster)));
        }

        return 0;
    }

    public function serviceHub(string $cluster): array
    {
        $hubKey = config("services_catalog.clusters.{$cluster}.hub_key");
        if (! $hubKey) {
            abort(404);
        }

        $hub = $this->listingHub($hubKey);
        $cfg = config("services_catalog.clusters.{$cluster}", []);

        return array_merge($hub, [
            'cluster' => $cluster,
            'navLabel' => $cfg['nav_label'] ?? ($hub['title'] ?? ''),
            'icon' => $cfg['icon'] ?? 'sparkles',
            'unitLabel' => $cfg['unit_label'] ?? 'dịch vụ',
        ]);
    }

    /** @return list<array<string, mixed>> */
    /**
     * Dịch vụ chỉ gắn danh mục qua service_category_id, chưa có dòng pivot.
     *
     * @return array<int, int>
     */
    protected function unpivotedServiceCounts(): array
    {
        return $this->remember('unpivotedServiceCounts', fn () => Service::query()
            ->published()
            ->whereNotNull('service_category_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('service_category_service')
                ->whereColumn('service_category_service.service_id', 'services.id')
                ->whereColumn('service_category_service.service_category_id', 'services.service_category_id'))
            ->selectRaw('service_category_id, count(*) as aggregate')
            ->groupBy('service_category_id')
            ->pluck('aggregate', 'service_category_id')
            ->map(fn ($n) => (int) $n)
            ->all());
    }

    public function serviceCategories(?string $cluster = null): array
    {
        $all = $this->remember('serviceCategories', fn () => ServiceCategory::query()
            ->active()
            ->with(['banner', 'cover', 'seoEntry.translations'])
            ->withCount(['services' => fn ($q) => $q->published()])
            ->get()
            ->map(fn (ServiceCategory $cat) => $this->mapServiceCategory($cat))
            ->values()
            ->all());

        $rows = $cluster
            ? array_values(array_filter($all, fn (array $c) => ($c['cluster'] ?? '') === $cluster))
            : $all;

        return $rows !== [] || $all !== [] ? $rows : $this->sampleCatalog(fn () => SampleData::serviceCategories($cluster));
    }

    /**
     * Danh mục hiển thị trên hub của cụm.
     *
     * @return list<array<string, mixed>>
     */
    public function serviceCategoriesForHub(string $cluster): array
    {
        return $this->serviceCategories($cluster);
    }

    /**
     * Dịch vụ trên hub của cụm.
     *
     * @return list<array<string, mixed>>
     */
    public function servicesForHub(string $cluster): array
    {
        return $this->services($cluster);
    }

    public function serviceCategory(string $cluster, string $slug): ?array
    {
        foreach ($this->serviceCategories($cluster) as $cat) {
            if (($cat['slug'] ?? '') === $slug) {
                return $cat;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    
    /**
     * Lấy dịch vụ liên quan cùng danh mục — card-light mapping (không attachStayPayload).
     */
    public function relatedServicesForCategory(string $cluster, ?int $categoryId, ?int $excludeServiceId = null, int $limit = 3): array
    {
        if (! $categoryId) {
            return [];
        }

        $limit = max(1, min(12, $limit));
        $excludeIds = array_values(array_filter([$excludeServiceId]));

        $query = Service::query()
            ->published()
            ->where('cluster', $cluster)
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->with([
                'translations',
                'category',
                'country.translations',
                'seoEntry.translations',
                'priceTable.periods.rates',
            ] + $this->coverOnly())
            ->select('services.*')
            ->withMin('options as min_option_price', 'price_from')
            ->withCount('options as options_count');

        $byFk = (clone $query)
            ->where('service_category_id', $categoryId)
            ->orderBy('sort')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $items = $byFk;
        if ($items->count() < $limit) {
            $need = $limit - $items->count();
            $gotIds = $items->pluck('id')->all();
            $m2m = (clone $query)
                ->whereHas('categories', fn ($cq) => $cq->where('service_categories.id', $categoryId))
                ->when($gotIds !== [], fn ($q) => $q->whereNotIn('id', $gotIds))
                ->orderBy('sort')
                ->orderByDesc('id')
                ->limit($need)
                ->get();
            $items = $items->concat($m2m)->unique('id');
        }

        if ($cluster === Service::CLUSTER_STAY && $items->count() < $limit && $excludeServiceId) {
            $seed = Service::query()->find($excludeServiceId);
            $areaId = $seed?->stay_area_id;
            if ($areaId) {
                $need = $limit - $items->count();
                $gotIds = $items->pluck('id')->all();
                $byArea = (clone $query)
                    ->where('stay_area_id', $areaId)
                    ->when($gotIds !== [], fn ($q) => $q->whereNotIn('id', $gotIds))
                    ->orderBy('sort')
                    ->orderByDesc('id')
                    ->limit($need)
                    ->get();
                $items = $items->concat($byArea)->unique('id');
            }
        }

        return $items->take($limit)
            ->map(fn (\App\Models\Service $s) => $this->mapService($s, false))
            ->values()
            ->all();
    }

    /**
     * Tour liên quan (card-light) — không load itinerary/FAQ/price table.
     *
     * @return list<array<string, mixed>>
     */
    /**
     * Card liên quan cho trang chi tiết (dùng chung SSR và API).
     *
     * @param  array<string, mixed>  $params
     * @return list<array<string, mixed>>
     */
    public function relatedForDetail(array $params, int $limit = 3): array
    {
        $limit = max(1, min(6, $limit));
        $get = static function (string $key, string $default = '') use ($params): string {
            $value = $params[$key] ?? $default;
            $value = is_array($value) ? (reset($value) ?: '') : $value;

            return is_scalar($value) ? (string) $value : $default;
        };
        $kind = $get('kind', 'tour');

        if ($kind === 'service' || $kind === 'stay') {
            $cluster = $get('cluster', 'stay');
            $categoryId = (int) $get('category_id');
            $serviceId = (int) $get('service_id') ?: null;
            if (! $categoryId && $get('category') !== '') {
                $categoryId = (int) ($this->serviceCategory($cluster, $get('category'))['id'] ?? 0);
            }

            return $categoryId ? $this->relatedServicesForCategory($cluster, $categoryId, $serviceId, $limit) : [];
        }

        if ($kind === 'cruise') {
            return $this->relatedCruisesForDetail($get('exclude'), $get('type') ?: null, $limit);
        }

        return $this->relatedToursForDetail($get('exclude'), $get('country') ?: null, $limit);
    }

    public function relatedToursForDetail(string $excludeSlug = '', ?string $countrySlug = null, int $limit = 3): array
    {
        return $this->relatedPackagesForDetail(Package::TYPE_TOUR, $excludeSlug, countrySlug: $countrySlug, limit: $limit);
    }

    /**
     * Cruise liên quan (card-light).
     *
     * @return list<array<string, mixed>>
     */
    public function relatedCruisesForDetail(string $excludeSlug = '', ?string $typeSlug = null, int $limit = 3): array
    {
        return $this->relatedPackagesForDetail(Package::TYPE_CRUISE, $excludeSlug, typeSlug: $typeSlug, limit: $limit);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function relatedPackagesForDetail(
        string $type,
        string $excludeSlug = '',
        ?string $countrySlug = null,
        ?string $typeSlug = null,
        int $limit = 3,
    ): array {
        $limit = max(1, min(12, $limit));
        $ids = $this->languageIdChain();

        $query = $this->packageCardQuery($type);

        if ($type === Package::TYPE_TOUR && filled($countrySlug)) {
            $country = $this->findCountryBySlug($countrySlug);
            if ($country) {
                $query->where(function ($q) use ($country) {
                    $q->where('country_id', $country->id)
                        ->orWhereHas('countries', fn ($c) => $c->where('countries.id', $country->id));
                });
            }
        }

        if ($type === Package::TYPE_CRUISE && filled($typeSlug)) {
            $query->where('cruise_type', $typeSlug);
        }

        if ($excludeSlug !== '' && $ids !== []) {
            $query->whereDoesntHave('seoEntry.translations', fn ($q) => $q
                ->whereIn('language_id', $ids)
                ->where('slug', $excludeSlug));
        }

        $isCruise = $type === Package::TYPE_CRUISE;

        return $query->limit($limit)->get()
            ->map(fn (Package $package) => $this->mapPackageCard($package, $isCruise))
            ->filter(fn (array $row) => ($row['slug'] ?? '') !== '' && ($excludeSlug === '' || ($row['slug'] ?? '') !== $excludeSlug))
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Schema Items siêu nhẹ cho Hub & Category Listing (Zero Overhead, chỉ lấy title + url).
     *
     * @return list<array{name: string, url: string}>
     */
    public function serviceSchemaItems(?string $cluster = null, ?string $categorySlug = null): array
    {
        $query = Service::query()
            ->published()
            ->with([
                'translations:id,service_id,language_id,title',
                'seoEntry.translations:id,seo_entry_id,language_id,slug,slug_full,status',
            ])
            ->select(['id', 'project_id', 'cluster', 'service_category_id', 'code', 'status', 'sort'])
            ->orderBy('sort')
            ->orderByDesc('id')
            ->limit(30);

        if ($cluster) {
            $query->forCluster($cluster);
        }

        if ($categorySlug) {
            $this->whereServiceCategories($query, [$categorySlug]);
        }

        $locale = $this->locale();

        return $query->get()->map(function (Service $s) use ($locale) {
            $tr = $s->translation($locale) ?? $s->translations->first();
            $slugFull = $this->liveSlugFull($s->seoEntry?->translation($locale));

            return [
                'name' => (string) ($tr?->title ?? ''),
                'url' => $slugFull ? url(seo_url($slugFull, $locale)) : '',
            ];
        })->filter(fn ($item) => $item['name'] !== '' && $item['url'] !== '')->values()->all();
    }

    /**
     * Tối ưu hóa truy vấn listing (Card danh mục dịch vụ / lưu trú) trực tiếp bằng SQL:
     * - Lọc SQL trực tiếp theo cluster, category, từ khóa.
     * - Phân trang SQL (count + offset/limit/cursor), không load toàn bộ bảng vào RAM.
     * - Eager-load chọn lọc đúng các trường tối thiểu, zero-overhead.
     * - Tự động fallback giá từ hạng phòng options (min_option_price).
     * - Pre-resolve slugFull và href để Blade không bị N+1 query từ locale_route.
     *
     * @param  array<string>  $categories
     * @return array{count: int, items: list<array<string, mixed>>, offset: int, limit: int, next_offset: int, cursor: ?string, next_cursor: ?string, has_more: bool}
     */
    public function servicesForListing(
        string $cluster,
        array $categories = [],
        ?string $search = null,
        int $offset = 0,
        int $limit = 10,
        ?string $after = null,
        string $variant = 'wide',
        array $propertyTypes = [],
        array $priceRanges = [],
        array $amenities = [],
        array $stars = [],
        ?float $minPrice = null,
        ?float $maxPrice = null,
        string $sort = 'popular'
    ): array {
        $locale = $this->locale();
        $langIds = $this->languageIdChain() ?: [1];

        $query = Service::query()
            ->published();

        $query->forCluster($cluster);

        // 1. Lọc danh mục / khu vực
        $categorySlugs = array_values(array_filter($categories, fn ($cat) => ! str_starts_with((string) $cat, '_cluster_')));
        if ($categorySlugs !== []) {
            $query->where(fn ($q) => $this->whereServiceCategories($q, $categorySlugs));
        }

        // 2. Loại hình lưu trú — ưu tiên JSON path / contains (index-friendly hơn LIKE toàn attrs)
        if ($propertyTypes !== []) {
            $query->where(function ($q) use ($propertyTypes, $cluster) {
                foreach ($propertyTypes as $pt) {
                    $q->orWhere('attrs->property_type', $pt)
                      ->orWhereJsonContains('attrs->property_types', $pt);
                }
                if ($cluster === Service::CLUSTER_STAY && (bool) config('stay.catalog.enabled', false)) {
                    $q->orWhereHas('stayProperty', fn ($pq) => $pq->whereIn('property_type', $propertyTypes));
                }
            });
        }

        // 3. Khoảng giá
        if ($minPrice !== null || $maxPrice !== null) {
            $query->where(function ($q) use ($minPrice, $maxPrice) {
                $q->where(function ($sub) use ($minPrice, $maxPrice) {
                    if ($minPrice !== null && $minPrice > 0) {
                        $sub->where('price_from', '>=', $minPrice);
                    }
                    if ($maxPrice !== null && $maxPrice > 0) {
                        $sub->where('price_from', '<=', $maxPrice);
                    }
                })->orWhereHas('options', function ($qo) use ($minPrice, $maxPrice) {
                    if ($minPrice !== null && $minPrice > 0) {
                        $qo->where('price_from', '>=', $minPrice);
                    }
                    if ($maxPrice !== null && $maxPrice > 0) {
                        $qo->where('price_from', '<=', $maxPrice);
                    }
                });
            });
        } elseif ($priceRanges !== []) {
            $query->where(function ($q) use ($priceRanges) {
                foreach ($priceRanges as $pr) {
                    if ($pr === 'under_1m') {
                        $q->orWhere(function ($sub) {
                            $sub->where(function ($s1) {
                                $s1->whereNotNull('price_from')->where('price_from', '<', 1000000);
                            })->orWhereHas('options', fn ($qo) => $qo->where('price_from', '<', 1000000));
                        });
                    } elseif ($pr === '1m_2m') {
                        $q->orWhere(function ($sub) {
                            $sub->whereBetween('price_from', [1000000, 2000000])
                                ->orWhereHas('options', fn ($qo) => $qo->whereBetween('price_from', [1000000, 2000000]));
                        });
                    } elseif ($pr === '2m_4m') {
                        $q->orWhere(function ($sub) {
                            $sub->whereBetween('price_from', [2000000, 4000000])
                                ->orWhereHas('options', fn ($qo) => $qo->whereBetween('price_from', [2000000, 4000000]));
                        });
                    } elseif ($pr === 'above_4m') {
                        $q->orWhere(function ($sub) {
                            $sub->where('price_from', '>=', 4000000)
                                ->orWhereHas('options', fn ($qo) => $qo->where('price_from', '>=', 4000000));
                        });
                    }
                }
            });
        }

        // 4. Tiện ích — JSON contains / amenity keys trước, keyword LIKE chỉ khi cần
        if ($amenities !== []) {
            $query->where(function ($q) use ($amenities) {
                foreach ($amenities as $am) {
                    $keywords = match ($am) {
                        'pool' => ['hồ bơi', 'pool', 'bơi'],
                        'beach' => ['biển', 'beach', 'bãi biển'],
                        'breakfast' => ['breakfast', 'bữa sáng', 'ăn sáng'],
                        'spa' => ['spa', 'massage'],
                        'gym' => ['gym', 'fitness'],
                        'shuttle' => ['shuttle', 'đưa đón', 'sân bay'],
                        default => [$am],
                    };

                    $q->where(function ($sub) use ($am, $keywords) {
                        $sub->whereJsonContains('attrs->amenities', $am)
                            ->orWhere('attrs->amenities', 'like', '%"'.$am.'"%');
                        foreach ($keywords as $kw) {
                            $sub->orWhere('attrs', 'like', '%'.$kw.'%');
                        }
                    });
                }
            });
        }

        // 5. Hạng sao — dùng cột star_rating (index được), fallback property_type
        if ($stars !== []) {
            $query->where(function ($q) use ($stars) {
                foreach ($stars as $st) {
                    if ($st === '5_star' || $st === '5') {
                        $q->orWhere('star_rating', '>=', 5)
                            ->orWhere(function ($sub) {
                                $sub->whereNull('star_rating')->where('attrs->property_type', 'resort');
                            });
                    } elseif ($st === '4_star' || $st === '4') {
                        $q->orWhere('star_rating', 4)
                            ->orWhere(function ($sub) {
                                $sub->whereNull('star_rating')->where('attrs->property_type', 'boutique');
                            });
                    } elseif ($st === '3_star' || $st === '3') {
                        $q->orWhere('star_rating', 3)
                            ->orWhere(function ($sub) {
                                $sub->whereNull('star_rating')->where('attrs->property_type', 'hotel');
                            });
                    } elseif ($st === 'homestay') {
                        $q->orWhereIn('attrs->property_type', ['homestay', 'bungalow', 'camping'])
                            ->orWhere(function ($sub) {
                                $sub->whereNotNull('star_rating')->where('star_rating', '<=', 2);
                            });
                    }
                }
            });
        }

        // 6. Tìm kiếm
        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('translations', function ($qt) use ($search) {
                    $qt->where('title', 'like', "%{$search}%")
                        ->orWhere('location_label', 'like', "%{$search}%");
                })->orWhere('code', 'like', "%{$search}%");
            });
        }

        $this->applyServiceListingSort($query, $sort);

        // Count trên tập đã lọc (trước keyset) — tránh pluck toàn bộ ID
        $totalCount = (clone $query)->reorder()->count();

        $useKeyset = false;
        if ($after !== null && $after !== '' && $totalCount > 0) {
            $anchor = Service::query()
                ->select(['id', 'sort', 'price_from', 'rating', 'star_rating', 'created_at'])
                ->when(is_numeric($after), fn ($q) => $q->where('id', (int) $after))
                ->when(! is_numeric($after), fn ($q) => $q->where('code', $after))
                ->first();

            if ($anchor) {
                if ($sort === 'popular' || $sort === 'newest' || $sort === 'rating_desc') {
                    $useKeyset = true;
                    $this->applyServiceListingKeyset($query, $sort, $anchor);
                    $offset = 0;
                } else {
                    // Sort phức tạp (giá nulls): seek bằng count hàng đứng trước — vẫn O(1) index scan, không pluck all IDs
                    $offset = $this->serviceListingOffsetAfter($query, $sort, $anchor);
                }
            }
        }

        if ($totalCount === 0) {
            // Fallback SampleData chỉ khi catalog trống (bootstrap) —
            // người dùng lọc ra 0 kết quả phải thấy đúng "không có kết quả".
            $hasActiveFilters = $categories !== []
                || $propertyTypes !== []
                || $priceRanges !== []
                || $amenities !== []
                || $stars !== []
                || $minPrice !== null
                || $maxPrice !== null
                || ($search !== null && $search !== '');

            if ($hasActiveFilters) {
                return [
                    'count' => 0,
                    'items' => [],
                    'offset' => $offset,
                    'limit' => $limit,
                    'next_offset' => $offset,
                    'cursor' => null,
                    'next_cursor' => null,
                    'has_more' => false,
                ];
            }

            $sampleItems = $this->sampleCatalog(fn () => SampleData::services($cluster));

            return [
                'count' => count($sampleItems),
                'items' => array_slice($sampleItems, $offset, $limit),
                'offset' => $offset,
                'limit' => $limit,
                'next_offset' => $offset + min($limit, count($sampleItems)),
                'cursor' => null,
                'next_cursor' => null,
                'has_more' => false,
            ];
        }

        $items = $query
            ->select([
                'id', 'project_id', 'cluster', 'service_category_id', 'country_id',
                'code', 'price_from', 'currency', 'rating', 'review_count',
                'star_rating', 'discount_badge', 'is_featured', 'is_hot_deal',
                'attrs', 'sort', 'status', 'created_at',
            ])
            ->with([
                'translations' => fn ($q) => $q->whereIn('language_id', $langIds)->select([
                    'id', 'service_id', 'language_id', 'title', 'location_label',
                    'featured_quote_text', 'featured_quote_author', 'highlights',
                ]),
                'category' => fn ($q) => $q->select(['id', 'slug', 'name']),
                'country.translations' => fn ($q) => $q->whereIn('language_id', $langIds)->select(['id', 'country_id', 'language_id', 'slug']),
                'seoEntry' => fn ($q) => $q->select(['id', 'reference_type', 'reference_id']),
                'seoEntry.translations' => fn ($q) => $q->whereIn('language_id', $langIds)->select(['id', 'seo_entry_id', 'language_id', 'slug', 'slug_full', 'status']),
            ] + $this->coverOnly())
            ->when(! $useKeyset, fn ($q) => $q->skip($offset))
            ->take($useKeyset ? $limit + 1 : $limit)
            ->get();

        $keysetHasMore = $useKeyset && $items->count() > $limit;
        // Tổng hợp option chỉ cho các dòng của trang hiện tại.
        $optionStats = $items->isEmpty() ? collect() : \Illuminate\Support\Facades\DB::table('service_options')
            ->whereIn('service_id', $items->modelKeys())
            ->groupBy('service_id')
            ->selectRaw('service_id, min(price_from) as min_price, count(*) as total')
            ->get()
            ->keyBy('service_id');
        foreach ($items as $item) {
            $stat = $optionStats->get($item->id);
            $item->setAttribute('min_option_price', $stat?->min_price);
            $item->setAttribute('options_count', (int) ($stat?->total ?? 0));
        }
        $mappedItems = $items->take($limit)->map(fn (Service $s) => $this->mapServiceForListingCard($s, $locale))->values()->all();

        $pagedCount = count($mappedItems);
        $nextOffset = $offset + $pagedCount;
        $hasMore = $useKeyset ? $keysetHasMore : ($nextOffset < $totalCount);
        $lastItem = end($mappedItems);
        $nextCursor = $lastItem ? (string) ($lastItem['id'] ?? $lastItem['code'] ?? $nextOffset) : null;

        return [
            'count' => $totalCount,
            'items' => $mappedItems,
            'offset' => $offset,
            'limit' => $limit,
            'next_offset' => $nextOffset,
            'cursor' => $nextCursor,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    /**
     * Lọc dịch vụ theo slug danh mục (cả quan hệ chính và pivot) bằng danh sách ID.
     *
     * @param  list<string>  $slugs
     */
    protected function whereServiceCategories($query, array $slugs): void
    {
        $ids = ServiceCategory::query()->whereIn('slug', $slugs)->pluck('id')->all();
        $query->where(function ($sq) use ($ids) {
            if ($ids === []) {
                $sq->whereRaw('1 = 0');

                return;
            }
            $sq->whereIn('services.service_category_id', $ids)
                ->orWhereIn('services.id', \Illuminate\Support\Facades\DB::table('service_category_service')
                    ->select('service_id')
                    ->whereIn('service_category_id', $ids));
        });
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Service>  $query
     */
    protected function applyServiceListingSort($query, string $sort): void
    {
        match ($sort) {
            'newest' => $query->orderByDesc('id'),
            'price_asc' => $query->orderByRaw('price_from is null')->orderBy('price_from')->orderByDesc('id'),
            'price_desc' => $query->orderByRaw('price_from is null')->orderByDesc('price_from')->orderByDesc('id'),
            'rating_desc' => $query->orderByDesc('rating')->orderByDesc('id'),
            default => $query->orderBy('sort')->orderByDesc('id'),
        };
    }

    /**
     * Keyset seek (popular / newest / rating) — không pluck toàn bộ ID.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Service>  $query
     */
    protected function applyServiceListingKeyset($query, string $sort, Service $anchor): void
    {
        $id = (int) $anchor->id;

        match ($sort) {
            'newest' => $query->where('id', '<', $id),
            'rating_desc' => $query->where(function ($q) use ($anchor, $id) {
                $rating = (float) ($anchor->rating ?? 0);
                $q->where('rating', '<', $rating)
                    ->orWhere(function ($q2) use ($rating, $id) {
                        $q2->where('rating', $rating)->where('id', '<', $id);
                    });
            }),
            default => $query->where(function ($q) use ($anchor, $id) {
                $sortVal = (int) ($anchor->sort ?? 0);
                $q->where('sort', '>', $sortVal)
                    ->orWhere(function ($q2) use ($sortVal, $id) {
                        $q2->where('sort', $sortVal)->where('id', '<', $id);
                    });
            }),
        };
    }

    /**
     * Offset sau cursor khi sort có nulls (price) — COUNT index thay vì pluck all.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Service>  $query
     */
    protected function serviceListingOffsetAfter($query, string $sort, Service $anchor): int
    {
        $id = (int) $anchor->id;
        $before = (clone $query)->where(function ($q) use ($sort, $anchor, $id) {
            if ($sort === 'price_asc') {
                $price = $anchor->price_from;
                if ($price === null) {
                    $q->whereNotNull('price_from')
                        ->orWhere(function ($q2) use ($id) {
                            $q2->whereNull('price_from')->where('id', '>', $id);
                        });
                } else {
                    $q->whereNotNull('price_from')->where('price_from', '<', $price)
                        ->orWhere(function ($q2) use ($price, $id) {
                            $q2->where('price_from', $price)->where('id', '>', $id);
                        });
                }
            } elseif ($sort === 'price_desc') {
                $price = $anchor->price_from;
                if ($price === null) {
                    $q->whereNotNull('price_from')
                        ->orWhere(function ($q2) use ($id) {
                            $q2->whereNull('price_from')->where('id', '>', $id);
                        });
                } else {
                    $q->whereNotNull('price_from')->where('price_from', '>', $price)
                        ->orWhere(function ($q2) use ($price, $id) {
                            $q2->where('price_from', $price)->where('id', '>', $id);
                        });
                }
            } else {
                $q->where('id', '>', $id);
            }
        })->count();

        return $before + 1;
    }

    /**
     * Payload siêu nhẹ cho card danh mục dịch vụ / khách sạn:
     * - Zero N+1: Tự tạo sẵn href & slugFull từ quan hệ SEO/category đã eager load.
     * - Tự động fallback Giá từ: ưu tiên price_from, fallback min_option_price từ bảng room options.
     * - Chỉ lấy đúng 3 điểm nhấn highlights, không parse toàn bộ FAQ/rich content/price tables/galleries.
     *
     * @param  Service  $service
     * @param  string  $locale
     * @return array<string, mixed>
     */
    public function mapServiceForListingCard(Service $service, string $locale): array
    {
        $translation = $service->relationLoaded('translations')
            ? (LocaleContent::firstTranslation($service->translations, $locale) ?? $service->translations->first())
            : null;
        $seoRows = $service->relationLoaded('seoEntry') ? $service->seoEntry?->translations : null;
        $seoTranslation = $seoRows ? (LocaleContent::firstTranslation($seoRows, $locale) ?? $seoRows->first()) : null;
        $category = $service->relationLoaded('category') ? $service->category : null;
        $cfg = config("services_catalog.clusters.{$service->cluster}", []);

        $highlights = $translation?->highlights ?? [];
        if (is_string($highlights)) {
            $decoded = json_decode($highlights, true);
            $highlights = is_array($decoded) ? $decoded : [];
        }

        // Tự động tính giá từ: ưu tiên giá trên Service model, nếu null/0 thì fallback giá thấp nhất từ options (min_option_price)
        $priceFrom = $service->price_from !== null && (float) $service->price_from > 0
            ? (float) $service->price_from
            : ($service->min_option_price !== null && (float) $service->min_option_price > 0
                ? (float) $service->min_option_price
                : null);

        $priceLabel = null;
        if ($priceFrom !== null && $priceFrom > 0) {
            $priceLabel = $this->formatMoney($priceFrom, $service->currency ?? 'VND');
        } elseif ($priceFrom !== null && $priceFrom <= 0) {
            $priceLabel = 'Liên hệ';
        }

        $slug = $seoTranslation?->slug ?? ($service->code ?? '');
        $slugFull = $this->liveSlugFull($seoTranslation);
        if (! $slugFull) {
            $hubKey = (string) config("services_catalog.clusters.{$service->cluster}.hub_key", 'stays_hub');
            $hub = rtrim($this->seoService()->hubSlugFullPath($hubKey, $locale), '/');
            $slugFull = $category?->slug ? $hub.'/'.$category->slug.'/'.$slug : $hub;
        }
        $href = url(seo_url($slugFull, $locale));

        $attrs = is_array($service->attrs) ? $service->attrs : [];
        $propertyType = (string) ($attrs['property_type'] ?? 'hotel');
        $fullAddress = (string) ($attrs['address'] ?? '');
        $location = $fullAddress ?: ($translation?->location_label ?? '');

        $mediaService = app(\App\Services\MediaService::class);
        $image = null;
        $imageSrcset = null;

        // 1. Ưu tiên media attachment có role = 'cover', nếu không có fallback lấy attachment đầu tiên (gallery/photo)
        if ($service->relationLoaded('mediaAttachments') && $service->mediaAttachments->isNotEmpty()) {
            $coverAttachment = $service->mediaAttachments->firstWhere('role', 'cover')
                ?? $service->mediaAttachments->first();
            $coverMedia = $coverAttachment?->media;
            if ($coverMedia) {
                $image = $mediaService->publicUrl($coverMedia, 'card');
                $imageSrcset = $mediaService->srcset($coverMedia);
            }
        }

        // 2. Fallback: coverUrl từ model (hỗ trợ direct attachment hoặc model methods)
        if (! filled($image)) {
            $image = $service->coverUrl('card');
            $imageSrcset = $service->coverSrcset();
        }

        // 3. Fallback: lấy ảnh từ JSON attrs (attrs.photos, attrs.image, attrs.cover từ crawl/seed)
        if (! filled($image) && is_array($service->attrs)) {
            $photos = is_array($service->attrs['photos'] ?? null) ? $service->attrs['photos'] : [];
            if (! empty($photos)) {
                $firstPhoto = $photos[0];
                $rawUrl = is_string($firstPhoto) ? $firstPhoto : ($firstPhoto['url'] ?? $firstPhoto['src'] ?? null);
                if (filled($rawUrl)) {
                    $image = $rawUrl;
                }
            }
            if (! filled($image) && filled($service->attrs['image'] ?? null)) {
                $image = (string) $service->attrs['image'];
            } elseif (! filled($image) && filled($service->attrs['cover'] ?? null)) {
                $image = (string) $service->attrs['cover'];
            }
        }

        $isStay = $service->cluster === Service::CLUSTER_STAY;

        return [
            'id' => $service->id,
            'slug' => $slug,
            'slugFull' => $slugFull,
            'href' => $href,
            'code' => $service->code,
            'title' => $translation?->title ?? $service->code,
            'cluster' => $service->cluster,
            'clusterLabel' => $cfg['label'] ?? $service->cluster,
            'clusterIcon' => $cfg['icon'] ?? ($isStay ? 'building' : 'briefcase'),
            'categorySlug' => $category?->slug ?? '',
            'categoryName' => $category?->name ?? '',
            'countrySlug' => $service->country?->translation($locale)?->slug ?? '',
            'location' => $location,
            'places' => array_values(array_filter([$location])),
            'start' => $attrs['from'] ?? '',
            'end' => $attrs['to'] ?? '',
            'duration' => $this->serviceDurationLabel($service),
            'priceFrom' => $priceFrom,
            'currency' => $service->currency ?? 'VND',
            'priceFormatted' => $priceLabel,
            'priceUnitLabel' => $isStay ? '/ đêm' : null,
            'rating' => (float) $service->rating,
            'reviewCount' => (int) $service->review_count,
            'starRating' => $service->star_rating,
            'badge' => $service->discount_badge,
            'isFeatured' => (bool) $service->is_featured,
            'isHotDeal' => (bool) $service->is_hot_deal,
            'image' => $image,
            'imageSrcset' => $imageSrcset,
            'highlights' => is_array($highlights) ? array_slice($highlights, 0, 3) : [],
            'isStay' => $isStay,
            'propertyType' => $propertyType,
            'propertyTypeLabel' => config("stay.property_types.{$propertyType}") ?? ucfirst($propertyType),
            'totalRooms' => isset($attrs['total_rooms']) ? (int) $attrs['total_rooms'] : null,
            // Số hạng phòng (service_options) — badge góc phải dưới trên ảnh card
            'roomsCount' => isset($service->options_count)
                ? (int) $service->options_count
                : ($service->relationLoaded('options') ? $service->options->count() : null),
            'quote' => $this->serviceQuote($service, $translation),
        ];
    }

    public function services(?string $cluster = null): array
    {
        $query = Service::query()
            ->published()
            ->with([
                'translations', 'category', 'country.translations',
                'seoEntry.translations',
                'priceTable.periods.rates',
            ] + $this->coverOnly())
            ->orderBy('sort')
            ->orderByDesc('id');

        if ($cluster) {
            $query->forCluster($cluster);
        }

        $res = $query->get();
        if ($res->isEmpty()) {
            return $this->sampleCatalog(fn () => SampleData::services($cluster));
        }

        return $res->map(fn (Service $s) => $this->mapService($s, false))->values()->all();
    }

    public function service(string $slug, ?string $cluster = null): ?array
    {
        return $this->remember('service:'.$cluster.':'.$slug, fn () => $this->loadService($slug, $cluster));
    }

    protected function loadService(string $slug, ?string $cluster): ?array
    {
        $preview = app()->environment('local') && request()?->boolean('preview');
        $ids = $this->languageIdChain();
        $with = [
                'translations',
                'category',
                'country.translations',
                'seoEntry',
                'seoEntry.translations',
                'faqs.translations',
                'options',
                'options.translations',
                'mediaAttachments.media',
                'priceTable.variants.translations',
                'priceTable.periods.rates',
            ];

        $routed = $this->routedReference(Service::class, $slug);
        if ($routed) {
            return $this->mapService($routed->loadMissing($with), true);
        }

        $seoIds = $ids === [] ? [] : SeoEntryTranslation::query()
            ->join('seo_entries as se', 'se.id', '=', 'seo_entry_translations.seo_entry_id')
            ->where('se.reference_type', (new Service)->getMorphClass())
            ->whereIn('seo_entry_translations.language_id', $ids)
            ->where('seo_entry_translations.slug', $slug)
            ->pluck('se.reference_id')
            ->all();

        $query = Service::query()
            ->when(! $preview, fn ($q) => $q->published())
            ->where(function ($q) use ($slug, $seoIds) {
                $q->where('code', $slug);
                if ($seoIds !== []) {
                    $q->orWhereIn('id', $seoIds);
                }
            });

        if ($cluster) {
            $query->forCluster($cluster);
        }

        // Nhiều bản draft trùng slug (crawl lại) — ưu tiên published, rồi id mới nhất.
        $service = $query
            ->orderByRaw("status = 'published' desc")
            ->orderByDesc('id')
            ->with($with)
            ->first();

        if ($service) {
            return $this->mapService($service, true);
        }

        $hasCatalog = Service::query()->published()->when($cluster, fn ($q) => $q->forCluster($cluster))->exists();

        return $hasCatalog ? null : $this->sampleCatalog(fn () => SampleData::service($slug, $cluster), null);
    }

    /** @return list<array{q: string, a: string}> */
    public function serviceListingFaqs(): array
    {
        $faqs = ProjectSeed::get('service_listing_faqs', []);
        if (is_array($faqs) && $faqs !== []) {
            return array_values(array_map(fn ($f) => [
                'q' => $f['q'] ?? $f['question'] ?? '',
                'a' => $f['a'] ?? $f['answer'] ?? '',
            ], $faqs));
        }

        return $this->listingFaqs();
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapServiceCategory(ServiceCategory $cat): array
    {
        $cardImage = $cat->coverUrl('card') ?: $cat->bannerUrl('card');

        $seoTrans = $cat->seoEntry?->translation($this->locale());
        $subtitle = trim((string) ($cat->intro ?? ''));
        $seoBody = trim((string) ($cat->seo_body ?: $cat->intro ?? ''));

        return [
            'id' => $cat->id,
            'slug' => $cat->slug,
            'slugFull' => $this->liveSlugFull($seoTrans),
            'name' => $cat->name,
            'title' => $cat->name,
            'intro' => $subtitle,
            'subtitle' => $subtitle,
            'seoBody' => $seoBody,
            'seoTitle' => apply_site_brand((string) ($seoTrans?->seo_title ?? $cat->name)),
            'seoDescription' => apply_site_brand((string) ($seoTrans?->seo_description ?: $subtitle)),
            'cluster' => $cat->cluster,
            'count' => (int) ($cat->services_count ?? $cat->services()->published()->count())
                + ($this->unpivotedServiceCounts()[$cat->id] ?? 0),
            'image' => $cardImage,
            'imageHero' => $cat->bannerUrl('lg') ?: $cat->bannerUrl('full') ?: $cardImage,
            'banner' => $cat->bannerUrl('lg') ?: $cat->bannerUrl('full') ?: $cardImage,
            'imageSrcset' => $cat->coverSrcset() ?: $cat->bannerSrcset(),
            'bannerSrcset' => $cat->bannerSrcset() ?: $cat->coverSrcset(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapService(Service $service, bool $isDetail = true): array
    {
        $translation = $service->translation($this->locale())
            ?? ($service->relationLoaded('translations') ? $service->translations->first() : $service->translations()->first());
        $seoTranslation = $service->seoEntry?->translation($this->locale())
            ?? ($service->relationLoaded('seoEntry') ? $service->seoEntry?->translations?->first() : $service->seoEntry?->translations()->first());
        $category = $service->relationLoaded('category') ? $service->category : $service->category;
        $cfg = config("services_catalog.clusters.{$service->cluster}", []);

        $highlights = $translation?->highlights ?? [];
        if (is_string($highlights)) {
            $decoded = json_decode($highlights, true);
            $highlights = is_array($decoded) ? $decoded : [];
        }

        $priceFrom = $service->price_from !== null ? (float) $service->price_from : null;
        $priceLabel = null;
        if ($priceFrom !== null && $priceFrom > 0) {
            $priceLabel = $this->formatMoney($priceFrom, $service->currency ?? 'VND');
        } elseif ($priceFrom !== null && $priceFrom <= 0) {
            $priceLabel = 'Liên hệ';
        }

        $payload = [
            'id' => $service->id,
            'categoryId' => $service->service_category_id ? (int) $service->service_category_id : null,
            'slug' => $seoTranslation?->slug ?? ($service->code ?? ''),
            'slugFull' => $this->liveSlugFull($seoTranslation),
            'code' => $service->code,
            'title' => $translation?->title ?? '',
            'cluster' => $service->cluster,
            'clusterLabel' => $cfg['label'] ?? $service->cluster,
            'clusterIcon' => $cfg['icon'] ?? 'sparkles',
            'categorySlug' => $category?->slug ?? '',
            'categoryName' => $category?->name ?? '',
            'countrySlug' => $service->country?->translation($this->locale())?->slug ?? '',
            'location' => $translation?->location_label ?? '',
            'places' => array_values(array_filter([$translation?->location_label])),
            'start' => is_array($service->attrs) ? ($service->attrs['from'] ?? '') : '',
            'end' => is_array($service->attrs) ? ($service->attrs['to'] ?? '') : '',
            'duration' => $this->serviceDurationLabel($service),
            'priceFrom' => $priceFrom,
            'currency' => $service->currency ?? 'VND',
            'priceFormatted' => $priceLabel,
            'priceUnitLabel' => $service->cluster === 'stay' ? '/ đêm' : null,
            'rating' => (float) $service->rating,
            'reviewCount' => (int) $service->review_count,
            'starRating' => $service->star_rating,
            'badge' => $service->discount_badge,
            'isFeatured' => (bool) $service->is_featured,
            'isHotDeal' => (bool) $service->is_hot_deal,
            'image' => $service->coverUrl('card'),
            'imageSrcset' => $service->coverSrcset(),
            'imageDetail' => $service->coverUrl('lg'),
            'imageDetailSrcset' => $service->coverSrcset(),
            'summary' => $isDetail ? ($translation?->summary ?? '') : '',
            'highlightsIntro' => $isDetail ? ($translation?->summary ?? '') : '',
            'highlights' => $isDetail && is_array($highlights) ? $highlights : (is_array($highlights) ? array_slice($highlights, 0, 3) : []),
            'inclusions' => $isDetail ? ($translation?->inclusions ?? []) : [],
            'exclusions' => $isDetail ? ($translation?->exclusions ?? []) : [],
            'notes' => $isDetail ? ($translation?->notes ?? []) : [],
            'content' => $isDetail ? ($translation?->content ?? '') : '',
            'attrs' => is_array($service->attrs) ? $service->attrs : [],
            'faqs' => $isDetail
                ? $service->faqs->where('is_active', true)->map(fn (Faq $faq) => [
                    'q' => apply_site_brand($faq->question),
                    'a' => apply_site_brand($faq->answer),
                ])->values()->all()
                : [],
            'quote' => $this->serviceQuote($service, $translation),
            'styles' => [],
            'seoDescription' => apply_site_brand(trim((string) (
                $seoTranslation?->seo_description
                ?: ($translation?->summary ?? '')
            ))),
            'gallery' => $isDetail ? $this->mapGalleryAttachments($service) : [],
            'galleryCount' => $isDetail ? $this->galleryAttachmentCount($service) : 0,
        ];

        $payload = $this->attachPriceTable($payload, $service, $isDetail);

        if ($service->cluster === Service::CLUSTER_STAY) {
            return $isDetail
                ? $this->attachStayPayload($payload, $service, $translation)
                : $this->attachStayListingPayload($payload, $service, $translation);
        }

        return $payload;
    }

    /**
     * Payload siêu nhẹ cho card danh mục lưu trú / khách sạn (Không N+1 query, không parse rooms nặng).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function attachStayListingPayload(array $payload, Service $service, ?ServiceTranslation $translation): array
    {
        $attrs = is_array($service->attrs) ? $service->attrs : [];
        try {
            $catalogAttrs = \App\Services\StayCatalog\StayCatalogFacts::attrs($service);
            if ($catalogAttrs !== []) {
                $attrs = \App\Support\StayFacilities::overlayRicherStayAttrs($attrs, $catalogAttrs);
            }
        } catch (\Throwable) {
        }
        $propertyType = (string) ($attrs['property_type'] ?? 'hotel');

        $payload['isStay'] = true;
        $payload['summary'] = '';
        $payload['highlightsIntro'] = '';
        $payload['highlights'] = [];
        $payload['propertyType'] = $propertyType;
        $payload['propertyTypeLabel'] = config("stay.property_types.{$propertyType}") ?? ucfirst($propertyType);

        $fullAddress = (string) ($attrs['address'] ?? '');
        if (filled($fullAddress)) {
            $payload['address'] = $fullAddress;
            $payload['location'] = $fullAddress;
            $payload['places'] = [$fullAddress];
        }

        $payload['totalRooms'] = isset($attrs['total_rooms']) ? (int) $attrs['total_rooms'] : null;
        $payload['roomsCount'] = $service->relationLoaded('options')
            ? $service->options->count()
            : (isset($service->options_count) ? (int) $service->options_count : null);

        // Giá từ: ưu tiên giá trên Service model, nếu chưa có thì tìm giá thấp nhất từ options (min_option_price) hoặc options đã load
        if ($payload['priceFrom'] === null || $payload['priceFrom'] <= 0) {
            if (isset($service->min_option_price) && $service->min_option_price !== null && (float) $service->min_option_price > 0) {
                $payload['priceFrom'] = (float) $service->min_option_price;
                $payload['priceFormatted'] = $this->formatMoney((float) $service->min_option_price, $service->currency ?? 'VND');
            } elseif ($service->relationLoaded('options')) {
                $lowest = null;
                foreach ($service->options as $opt) {
                    if ($opt->price_from !== null && (float) $opt->price_from > 0) {
                        if ($lowest === null || (float) $opt->price_from < $lowest) {
                            $lowest = (float) $opt->price_from;
                        }
                    }
                }
                if ($lowest !== null && $lowest > 0) {
                    $payload['priceFrom'] = $lowest;
                    $payload['priceFormatted'] = $this->formatMoney($lowest, $service->currency ?? 'VND');
                }
            }
        }

        return $payload;
    }

    /**
     * Bổ sung payload trang chi tiết lưu trú (Booking-style).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function attachStayPayload(array $payload, Service $service, ?ServiceTranslation $translation): array
    {
        $attrs = \App\Support\StayFacilities::normalizeStayAttrs(
            is_array($service->attrs) ? $service->attrs : [],
        );
        try {
            $catalogAttrs = \App\Services\StayCatalog\StayCatalogFacts::attrs($service);
            if ($catalogAttrs !== [] && $catalogAttrs !== $attrs) {
                $attrs = \App\Support\StayFacilities::overlayRicherStayAttrs($attrs, $catalogAttrs);
            }
        } catch (\Throwable) {
        }
        try {
            $crawlAttrs = $this->stayCrawlMappedAttrs($service, $attrs);
            if ($crawlAttrs !== []) {
                $attrs = \App\Support\StayFacilities::overlayRicherStayAttrs($attrs, $crawlAttrs);
            }
        } catch (\Throwable) {
            // Crawl overlay chỉ để hiển thị — không được làm rơi trang public.
        }
        $propertyType = (string) ($attrs['property_type'] ?? 'hotel');
        // Ưu tiên dữ liệu từ relations (StayTaxonomyService), fallback JSON attrs
        $taxonomyData = app(\App\Services\StayTaxonomyService::class)->resolvePublicData($service, $this->locale());
        $sections = \App\Support\StayFacilities::resolvePublicSections($attrs);

        $payload['isStay'] = true;
        $payload['summary'] = '';
        $payload['highlightsIntro'] = '';
        $payload['highlights'] = [];
        $payload['propertyType'] = $propertyType;
        $payload['propertyTypeLabel'] = config("stay.property_types.{$propertyType}") ?? ucfirst($propertyType);
        $fullAddress = (string) ($attrs['address'] ?? '');
        $payload['address'] = $fullAddress;
        if (filled($fullAddress)) {
            $payload['location'] = $fullAddress;
            $payload['places'] = [$fullAddress];
        }
        $payload['checkIn'] = (string) ($attrs['check_in'] ?? '15:00');
        $payload['checkOut'] = (string) ($attrs['check_out'] ?? '12:00');
        $payload['amenities'] = [];
        $payload['highlightBadges'] = ! empty($taxonomyData['highlightBadges'])
            ? $taxonomyData['highlightBadges']
            : \App\Support\StayFacilities::stringList($attrs['highlight_badges'] ?? $attrs['most_popular'] ?? null);
        $payload['amenityGroups'] = ! empty($taxonomyData['amenityGroups'])
            ? $taxonomyData['amenityGroups']
            : $sections['amenityGroups'];
        $payload['nearbyGroups'] = ! empty($taxonomyData['nearbyGroups'])
            ? $taxonomyData['nearbyGroups']
            : $sections['nearbyGroups'];
        $payload['reviewScores'] = $sections['reviewScores'];
        $payload['attrs'] = $attrs;
        $payload['totalRooms'] = isset($attrs['total_rooms']) ? (int) $attrs['total_rooms'] : null;
        $payload['languages'] = is_array($attrs['languages'] ?? null) ? $attrs['languages'] : [];
        $rooms = $this->mapStayRooms($service);
        $payload['rooms'] = $rooms;
        $payload['roomsCount'] = count($rooms);

        // Tính giá thấp nhất (Giá từ) dựa trên tất cả các options / hạng phòng
        $lowestPrice = null;
        foreach ($rooms as $rm) {
            $rPrice = $rm['priceFrom'] ?? ($rm['price_from'] ?? null);
            if ($rPrice !== null && (float) $rPrice > 0) {
                if ($lowestPrice === null || (float) $rPrice < $lowestPrice) {
                    $lowestPrice = (float) $rPrice;
                }
            }
            // Check rateOptions if any
            foreach ($rm['rateOptions'] ?? [] as $rate) {
                $rtPrice = $rate['price'] ?? ($rate['priceTotal'] ?? null);
                if ($rtPrice !== null && (float) $rtPrice > 0) {
                    if ($lowestPrice === null || (float) $rtPrice < $lowestPrice) {
                        $lowestPrice = (float) $rtPrice;
                    }
                }
            }
        }

        if ($lowestPrice !== null && $lowestPrice > 0) {
            $payload['priceFrom'] = $lowestPrice;
            $payload['priceFormatted'] = $this->formatMoney($lowestPrice, $service->currency ?? 'VND');
        }
        $payload['policies'] = [
            'check_in' => $payload['checkIn'],
            'check_out' => $payload['checkOut'],
            'cancellation' => (string) ($attrs['cancellation_policy'] ?? ''),
            'child' => (string) ($attrs['child_policy'] ?? ''),
            'extra_bed' => (string) ($attrs['extra_bed_policy'] ?? ''),
            'age_restriction' => (string) ($attrs['age_restriction'] ?? ''),
            'pet' => (string) ($attrs['pet_policy'] ?? ''),
            'smoking' => (string) ($attrs['smoking_policy'] ?? ''),
            'payment' => (string) ($attrs['payment_policy'] ?? ''),
            'payment_cards' => is_array($attrs['payment_cards'] ?? null)
                ? implode(', ', $attrs['payment_cards'])
                : (string) ($attrs['payment_cards'] ?? ''),
            'id_required' => (string) ($attrs['id_required_policy'] ?? ''),
        ];
        $payload['featuredQuote'] = ['text' => '', 'author' => ''];

        $remoteGallery = $this->mapStayRemotePhotos(is_array($attrs['photos'] ?? null) ? $attrs['photos'] : []);
        app(MediaService::class)->hydrateStayGalleryAttachments($service);
        if (! $service->relationLoaded('mediaAttachments')) {
            $service->load('mediaAttachments.media');
        }
        // Stay: giữ cover trong gallery (lightbox đủ ảnh); tour vẫn lọc cover để tránh trùng.
        $attachedGallery = $this->mapGalleryAttachments($service, includeCover: true);
        $mergedGallery = $this->mergeStayGallery(
            $attachedGallery,
            $remoteGallery !== [] ? $remoteGallery : (is_array($payload['gallery'] ?? null) ? $payload['gallery'] : []),
        );
        if ($mergedGallery !== []) {
            $payload['gallery'] = $mergedGallery;
        }
        $payload['galleryCount'] = count($mergedGallery !== [] ? $mergedGallery : $attachedGallery);
        // Chỉ đổ hero từ gallery khi chưa có cover media.
        $hasCover = filled($payload['imageDetail'] ?? null) || filled($payload['image'] ?? null);
        if (! $hasCover && $mergedGallery !== []) {
            $hero = $mergedGallery[0];
            $heroSrc = (string) ($hero['full'] ?? $hero['src'] ?? '');
            if ($heroSrc !== '') {
                $payload['image'] = $heroSrc;
                $payload['imageDetail'] = $heroSrc;
                $payload['imageSrcset'] = $hero['srcset'] ?? null;
                $payload['imageDetailSrcset'] = $hero['fullSrcset'] ?? ($hero['srcset'] ?? null);
            }
        }
        $payload['policySections'] = \App\Support\StayFacilities::policySections($attrs);
        $payload['paymentCards'] = is_array($attrs['payment_cards'] ?? null)
            ? array_values(array_filter($attrs['payment_cards'], fn ($c) => filled($c)))
            : array_values(array_filter(preg_split('/[\n,]+/', (string) ($attrs['payment_cards'] ?? '')) ?: [], fn ($c) => filled(trim($c))));

        return $payload;
    }

    public function stayScoreIcon(string $tagOrLabel): string
    {
        $tag = mb_strtolower(trim($tagOrLabel));
        $icons = config('stay.review_score_icons', []);
        if (isset($icons[$tag])) {
            return (string) $icons[$tag];
        }

        $labels = array_flip(config('stay.review_score_tags', []));
        $lowerLabels = [];
        foreach ($labels as $lbl => $tTag) {
            $lowerLabels[mb_strtolower((string) $lbl)] = (string) $tTag;
        }

        if (isset($lowerLabels[$tag], $icons[$lowerLabels[$tag]])) {
            return (string) $icons[$lowerLabels[$tag]];
        }

        return 'star';
    }

    public function stayAmenityIcon(string $label): string
    {
        $lower = mb_strtolower($label);
        foreach (config('stay.amenity_icons', []) as $needle => $icon) {
            if (str_contains($lower, (string) $needle)) {
                return (string) $icon;
            }
        }

        return 'check';
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function mapStayRooms(Service $service): array
    {
        if (! $service->relationLoaded('options')) {
            $service->load('options.translations');
        }

        $locale = $this->locale();
        $currency = $service->currency ?? 'VND';
        $crawlRooms = [];
        try {
            $crawlRooms = $this->stayCrawlRoomPhotos($service);
        } catch (\Throwable) {
            $crawlRooms = [];
        }

        if ($service->options->isEmpty()) {
            $catalogRows = \App\Services\StayCatalog\StayCatalogFacts::optionRows($service);
            if ($catalogRows !== []) {
                return array_values(array_map(
                    fn (array $opt) => \App\Support\StayFacilities::mapRoom($opt, $currency, fn ($amount, $cur) => $this->formatMoney($amount, $cur)),
                    $catalogRows,
                ));
            }
        }

        return $service->options->map(function ($opt) use ($locale, $currency, $crawlRooms) {
            $t = $opt->translation($locale);
            $attrs = is_array($opt->attrs) ? $opt->attrs : [];
            if (empty($attrs['photos'])) {
                $code = (string) $opt->code;
                $name = mb_strtolower((string) ($t?->name ?? ''));
                $photos = $crawlRooms['code:'.$code] ?? $crawlRooms['name:'.$name] ?? [];
                if ($photos !== []) {
                    $attrs['photos'] = $photos;
                }
            }

            return \App\Support\StayFacilities::mapRoom([
                'code' => $opt->code,
                'name' => $t?->name ?? '',
                'description' => $t?->description ?? '',
                'price_from' => $opt->price_from,
                'capacity' => $opt->capacity,
                'amenities' => is_array($t?->amenities) ? $t->amenities : [],
                'attrs' => $attrs,
            ], $currency, fn ($amount, $cur) => $this->formatMoney($amount, $cur));
        })->values()->all();
    }

    protected array $memoCrawlItems = [];

    protected function stayCrawlItemForService(Service $service): ?\App\Models\StayCrawlItem
    {
        $id = $service->id;
        if (array_key_exists($id, $this->memoCrawlItems)) {
            return $this->memoCrawlItems[$id];
        }

        $itemId = (int) data_get($service->attrs, 'crawl.item_id', 0);
        $cols = ['id', 'service_id', 'ai_json'];
        $item = $itemId > 0 ? \App\Models\StayCrawlItem::query()->find($itemId, $cols) : null;
        if (! $item) {
            $item = \App\Models\StayCrawlItem::query()->where('service_id', $service->id)->latest('id')->first($cols);
        }

        return $this->memoCrawlItems[$id] = $item;
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function stayCrawlRoomPhotos(Service $service): array
    {
        $item = $this->stayCrawlItemForService($service);
        if (! $item || ! is_array($item->ai_json)) {
            return [];
        }
        $out = [];
        foreach (is_array($item->ai_json['options'] ?? null) ? $item->ai_json['options'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $photos = is_array($row['photos'] ?? null) ? $row['photos'] : [];
            if ($photos === [] && is_array($row['attrs']['photos'] ?? null)) {
                $photos = $row['attrs']['photos'];
            }
            if ($photos === []) {
                continue;
            }
            $code = trim((string) ($row['code'] ?? ''));
            $name = mb_strtolower(trim((string) ($row['name'] ?? '')));
            if ($code !== '') {
                $out['code:'.$code] = $photos;
            }
            if ($name !== '') {
                $out['name:'.$name] = $photos;
            }
        }

        return $out;
    }

    /**
     * attrs đã map từ crawl (ai_json) — bổ sung amenity_groups / nearby / photos nếu service.attrs thiếu.
     *
     * @param  array<string, mixed>  $attrs
     * @return array<string, mixed>
     */
    protected function stayCrawlMappedAttrs(Service $service, array $attrs): array
    {
        $item = $this->stayCrawlItemForService($service);
        if (! $item || ! is_array($item->ai_json)) {
            return [];
        }

        return is_array($item->ai_json['attrs'] ?? null) ? $item->ai_json['attrs'] : [];
    }

    /**
     * @return array{text: string, author: string}
     */
    protected function serviceQuote(Service $service, ?ServiceTranslation $translation): array
    {
        $text = trim((string) ($translation?->featured_quote_text ?? ''));
        $author = trim((string) ($translation?->featured_quote_author ?? ''));

        if ($text === '') {
            $fallback = $this->fallbackServiceQuote($service);
            $text = $fallback['text'];
            $author = $author !== '' ? $author : $fallback['author'];
        }

        return [
            'text' => $text,
            'author' => $author,
        ];
    }

    /**
     * Quote dự phòng theo cụm — dùng khi seed/CMS chưa có featured quote.
     *
     * @return array{text: string, author: string}
     */
    protected function fallbackServiceQuote(Service $service): array
    {
        $pool = match ($service->cluster) {
            'train' => [
                ['text' => 'Đặt vé qua :brand rất nhanh, vé điện tử rõ ràng và hỗ trợ đổi ngày linh hoạt.', 'author' => 'Anh Tuấn'],
                ['text' => 'Chỗ ngồi thoải mái, hướng dẫn điểm đón rõ ràng nên chuyến đi rất nhẹ nhàng.', 'author' => 'Chị Hương'],
                ['text' => 'Nhân viên tư vấn rõ lịch trình và gửi vé đúng hẹn.', 'author' => 'Anh Đức'],
            ],
            'flight' => [
                ['text' => 'Giá vé máy bay minh bạch, xác nhận nhanh và hỗ trợ chọn giờ bay hợp lịch trình.', 'author' => 'Chị Mai'],
                ['text' => 'Đặt combo bay + tour rất tiện, không phải tự so sánh nhiều hãng.', 'author' => 'Anh Khoa'],
                ['text' => 'Đổi lịch bay được hỗ trợ kịp thời trước ngày khởi hành.', 'author' => 'Chị Lan'],
            ],
            'stay' => [
                ['text' => 'Resort đúng như mô tả, phòng sạch và view đẹp — book qua :brand được giá tốt.', 'author' => 'Gia đình Anh Nam'],
                ['text' => 'Check-in suôn sẻ, đội ngũ tư vấn chọn hạng phòng rất hợp nhu cầu.', 'author' => 'Chị Trang'],
                ['text' => 'Vị trí thuận tiện, bữa sáng ổn và nhân viên khách sạn nhiệt tình.', 'author' => 'Anh Minh'],
            ],
            'experience' => [
                ['text' => 'Vé vào cửa nhận nhanh bằng QR, không xếp hàng lâu như mua tại chỗ.', 'author' => 'Chị Hà'],
                ['text' => 'Trải nghiệm đáng tiền, hướng dẫn rõ ràng trước giờ tham quan.', 'author' => 'Anh Phong'],
                ['text' => 'Đặt trước rất tiện, đặc biệt vào cuối tuần đông khách.', 'author' => 'Chị My'],
            ],
            default => [
                ['text' => 'Dịch vụ đúng cam kết, hỗ trợ nhanh và giá rõ ràng từ đầu.', 'author' => 'Anh Long'],
                ['text' => 'Đặt qua :brand tiện hơn tự tìm — có người đồng hành khi cần hỗ trợ.', 'author' => 'Chị Ngọc'],
                ['text' => 'Phản hồi nhanh, điều chỉnh theo nhu cầu đoàn rất linh hoạt.', 'author' => 'Anh Việt'],
            ],
        };

        $index = abs(crc32((string) ($service->code ?: $service->id))) % count($pool);
        $pick = $pool[$index];

        return [
            'text' => apply_site_brand($pick['text']),
            'author' => $pick['author'],
        ];
    }

    protected function serviceDurationLabel(Service $service): string
    {
        $attrs = is_array($service->attrs) ? $service->attrs : [];
        if (! empty($attrs['duration_hours'])) {
            return ((int) $attrs['duration_hours']).' giờ';
        }
        if (! empty($attrs['flight_time'])) {
            return (string) $attrs['flight_time'];
        }
        if ($service->cluster === 'stay') {
            return 'Theo đêm';
        }

        return '';
    }

    /**
     * Hub cấp 1 từ config('seo.hubs.{hubKey}').
     *
     * @return array{title: string, subtitle: string, seoBody: string, listingBanner: ?string, listingBannerSrcset: ?string, seoTitle: ?string, seoDescription: ?string}
     */
    public function listingHub(string $hubKey): array
    {
        $cfg = config("seo.hubs.{$hubKey}");
        if (! is_array($cfg)) {
            return [
                'title' => 'Hub',
                'subtitle' => '',
                'seoBody' => '',
                'listingBanner' => null,
                'listingBannerSrcset' => null,
                'cover' => null,
                'coverSrcset' => null,
                'seoTitle' => null,
                'seoDescription' => null,
            ];
        }

        // Seed-only override cho cụm cruise (du thuyền / thuyền câu…) — không qua admin.
        if ($hubKey === 'cruises_hub') {
            $cruiseNav = $this->siteNav()['cruise'] ?? [];
            if (! empty($cruiseNav['hub_title'])) {
                $cfg['default_title'] = $cruiseNav['hub_title'];
            }
            if (! empty($cruiseNav['hub_subtitle'])) {
                $cfg['default_subtitle'] = $cruiseNav['hub_subtitle'];
            }
            if (! empty($cruiseNav['hub_title'])) {
                $cfg['default_seo_title'] = $cruiseNav['hub_title'];
            }
        }

        $page = \App\Models\StaticPage::query()
            ->with(['translations', 'banner', 'cover', 'seoEntry.translations'])
            ->where('template', $cfg['template'])
            ->first();

        if (! $page) {
            return [
                'title' => $cfg['default_title'] ?? 'Hub',
                'subtitle' => $cfg['default_subtitle'] ?? '',
                'seoBody' => \App\Support\ListingHubCopy::seoBody($hubKey, $this->locale()),
                'listingBanner' => null,
                'listingBannerSrcset' => null,
                'cover' => null,
                'coverSrcset' => null,
                'seoTitle' => apply_site_brand((string) ($cfg['default_seo_title'] ?? '')),
                'seoDescription' => apply_site_brand((string) ($cfg['default_seo_description'] ?? '')),
            ];
        }

        $translation = $page->translation($this->locale());
        $seoTrans = $page->seoEntry?->translation($this->locale());
        $banner = $page->bannerUrl('lg') ?: $page->bannerUrl('full');
        $subtitleRaw = $translation?->body ?: ($cfg['default_subtitle'] ?? '');
        // null = chưa set → lấy seed; '' = admin cố ý ẩn.
        if ($translation !== null && $translation->seo_body !== null) {
            $seoBody = trim((string) $translation->seo_body);
        } else {
            $seoBody = \App\Support\ListingHubCopy::seoBody($hubKey, $this->locale());
        }

        $title = $translation?->title ?: ($cfg['default_title'] ?? 'Hub');
        // Nếu static page vẫn mang title mặc định «Du thuyền» của ViTravel → ưu tiên seed dự án.
        if ($hubKey === 'cruises_hub' && ! empty($cfg['default_title']) && in_array($title, ['Du thuyền', 'Cruises'], true)) {
            $title = $cfg['default_title'];
        }

        return [
            'title' => $title,
            'subtitle' => trim(html_entity_decode(strip_tags((string) $subtitleRaw), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'seoBody' => $seoBody,
            'listingBanner' => $banner,
            'listingBannerSrcset' => $page->bannerSrcset(),
            'cover' => $page->coverUrl('card') ?: $page->coverUrl(),
            'coverSrcset' => $page->coverSrcset(),
            'seoTitle' => apply_site_brand((string) ($seoTrans?->seo_title ?? ($cfg['default_seo_title'] ?? ''))),
            'seoDescription' => apply_site_brand((string) ($seoTrans?->seo_description ?? ($cfg['default_seo_description'] ?? ''))),
        ];
    }

    protected function seoService(): \App\Services\SeoService
    {
        return app(\App\Services\SeoService::class);
    }

    public function listingFaqs(): array
    {
        $page = StaticPage::query()->where('template', 'listing_faqs')->whereHas('faqs')->orderBy('id')->first()
            ?? StaticPage::query()->where('template', 'listing_faqs')->orderBy('id')->first();
        if ($page) {
            $page->load(['faqs.translations']);
            $faqs = $page->faqs
                ->where('is_active', true)
                ->map(fn (Faq $faq) => ['q' => $faq->question, 'a' => $faq->answer])
                ->values()
                ->all();
            if ($faqs !== []) {
                return $faqs;
            }
        }

        return SampleData::listingFaqs();
    }

    public function galleryAlbums(): array
    {
        if (! ExperienceAlbum::query()->where('status', 'published')->exists()) {
            return array_map(function (array $album) {
                $title = (string) ($album['title'] ?? '');

                return [
                    'title' => $title,
                    'description' => $album['description'] ?? null,
                    'photos' => (int) ($album['photos'] ?? 0),
                    'date' => $album['date'] ?? '',
                    'image' => $album['image'] ?? null,
                    'imageSrcset' => $album['imageSrcset'] ?? null,
                    'tag' => $album['tag'] ?? null,
                    'slides' => [[
                        'type' => 'image',
                        'src' => $album['image'] ?? null,
                        'srcset' => $album['imageSrcset'] ?? null,
                        'title' => $title,
                        'description' => $album['description'] ?? null,
                        'caption' => $album['date'] ?? null,
                    ]],
                ];
            }, SampleData::galleryAlbums());
        }

        return ExperienceAlbum::query()
            ->where('status', 'published')
            ->orderBy('sort')
            ->with(['translations', 'cover', 'photos.media', 'country.translations'])
            ->get()
            ->map(fn (ExperienceAlbum $album) => $this->mapGalleryAlbum($album))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapGalleryAlbum(ExperienceAlbum $album): array
    {
        $title = (string) ($album->title ?? '');
        $description = $album->description;
        $coverUrl = $album->cover ? media_url($album->cover, 'card') : null;
        $coverSrcset = $album->cover ? media_srcset($album->cover) : null;

        $slides = $album->photos
            ->map(function ($photo) use ($title) {
                $media = $photo->media;
                if (! $media) {
                    return null;
                }

                return [
                    'type' => 'image',
                    'src' => media_url($media, 'lg') ?: media_url($media, 'full') ?: media_url($media, 'card'),
                    'srcset' => media_srcset($media),
                    'title' => $title,
                    'description' => $photo->caption,
                    'caption' => $photo->caption,
                ];
            })
            ->filter()
            ->values()
            ->all();

        if ($slides === [] && $coverUrl) {
            $slides[] = [
                'type' => 'image',
                'src' => media_url($album->cover, 'lg') ?: media_url($album->cover, 'full') ?: $coverUrl,
                'srcset' => $coverSrcset,
                'title' => $title,
                'description' => $description,
                'caption' => optional($album->trip_date)?->format('m/Y'),
            ];
        }

        if ($slides === []) {
            $slides[] = [
                'type' => 'image',
                'src' => null,
                'srcset' => null,
                'title' => $title,
                'description' => $description,
                'caption' => optional($album->trip_date)?->format('m/Y'),
            ];
        }

        return [
            'title' => $title,
            'description' => $description,
            'photos' => (int) ($album->photo_count ?: count($slides)),
            'date' => optional($album->trip_date)?->format('m/Y') ?? '',
            'image' => $coverUrl,
            'imageSrcset' => $coverSrcset,
            'tag' => $album->country?->translation($this->locale())?->name,
            'slides' => $slides,
        ];
    }

    public function videos(bool $homeOnly = false, int $limit = 24): array
    {
        $limit = max(1, min(12, $limit));

        if ($homeOnly && HomeFeaturedSchema::hasVideos()) {
            $curated = HomeFeaturedVideo::query()
                ->orderBy('sort')
                ->with(['video.translations', 'video.thumbnail', 'video.videoFile', 'video.country.translations'])
                ->whereHas('video', fn ($q) => $q->published())
                ->get()
                ->map(fn (HomeFeaturedVideo $row) => $row->video)
                ->filter()
                ->take($limit);

            if ($curated->isNotEmpty()) {
                return $curated
                    ->map(fn (ExperienceVideo $video) => $this->mapVideo($video))
                    ->values()
                    ->all();
            }
        }

        $query = ExperienceVideo::query()->published()->orderBy('sort')->orderByDesc('id');

        if ($homeOnly) {
            $query->where('show_on_home', true);
        }

        if (! (clone $query)->exists()) {
            $samples = SampleData::videos();

            return $homeOnly ? array_slice($samples, 0, min(4, $limit)) : array_slice($samples, 0, $limit);
        }

        return $query
            ->with(['translations', 'thumbnail', 'videoFile', 'country.translations'])
            ->limit($limit)
            ->get()
            ->map(fn (ExperienceVideo $video) => $this->mapVideo($video))
            ->values()
            ->all();
    }

    /**
     * @return array{title: string, description: ?string, date: string, duration: ?string, tag: ?string, image: ?string, imageSrcset: ?string, embedUrl: ?string, provider: ?string, youtubeId: ?string, type: string}
     */
    protected function mapVideo(ExperienceVideo $video): array
    {
        return [
            'type' => 'video',
            'title' => $video->title,
            'description' => $video->description,
            'date' => optional($video->published_at)?->format('d/m/Y') ?? '',
            'duration' => $video->duration,
            'tag' => $video->tag ?: ($video->country?->name),
            'image' => $video->thumbnailUrl('card'),
            'imageSrcset' => $video->thumbnailSrcset(),
            'embedUrl' => $video->embedUrl(),
            'provider' => $video->provider(),
            'youtubeId' => $video->resolvedYoutubeId(),
        ];
    }

    public function footerColumns(): array
    {
        return $this->rememberShared('footerColumns.v8', function () {
            $seed = array_values(array_filter((array) SampleData::footerColumns(), 'is_array'));
            $brand = (string) (\App\Support\ProjectContext::get()?->name ?: 'Du lịch');
            $columns = [];

            $about = $this->footerCompanyLinks();
            if ($about !== []) {
                $columns[] = ['title' => (string) ($seed[0]['title'] ?? $brand), 'links' => $about, 'variant' => 'list'];
            }

            [$popularTitle, $popular] = $this->footerPopularLinks();
            $this->footerReservedImages = [];
            foreach ($popular as $link) {
                $image = trim((string) ($link['image'] ?? ''));
                if ($image !== '') {
                    $this->footerReservedImages[$image] = true;
                }
            }
            if ($popular !== []) {
                $columns[] = ['title' => (string) ($seed[1]['title'] ?? $popularTitle), 'links' => $popular, 'variant' => 'media'];
            }

            $places = $this->footerPlaceLinks();
            if ($places !== []) {
                $columns[] = ['title' => (string) ($seed[2]['title'] ?? 'Điểm đến nổi bật'), 'links' => $places, 'variant' => 'media'];
            }

            $guides = $this->footerGuideLinks();
            if ($guides !== []) {
                $guideTitle = hub_enabled('guide_hub')
                    ? (string) ($seed[3]['title'] ?? 'Cẩm nang du lịch')
                    : 'Dịch vụ';
                $columns[] = ['title' => $guideTitle, 'links' => $guides, 'variant' => 'media'];
            }

            return $columns;
        });
    }

    public function footerSeoLinks(): array
    {
        return $this->rememberShared('footerSeoLinks.v2', function () {
            $links = [];
            $seen = [];
            $add = function (?array $link) use (&$links, &$seen): void {
                if ($link === null || isset($seen[$link['url']]) || count($links) >= 8) {
                    return;
                }
                $seen[$link['url']] = true;
                $links[] = $link;
            };

            if (hub_enabled('tours_hub')) {
                $add($this->footerHubLink('tours_hub', (string) ($this->toursHub()['title'] ?? 'Tour trọn gói')));
            }
            if (hub_enabled('cruises_hub')) {
                $add($this->footerHubLink('cruises_hub', (string) ($this->cruisesHub()['title'] ?? 'Du thuyền')));
            }
            if (hub_enabled('guide_hub')) {
                $add($this->footerHubLink('guide_hub', (string) ($this->guideHub()['title'] ?? 'Cẩm nang du lịch')));
            }
            foreach ($this->footerClusterLinks() as $link) {
                $add($link);
            }
            $add($this->footerRouteLink('Thiết kế tour riêng', 'customize'));
            $add($this->footerRouteLink('Video trải nghiệm', 'videos'));

            return $links;
        });
    }

    /** @return list<array{label: string, url: string}> */
    protected function footerCompanyLinks(): array
    {
        $links = [];
        foreach ([
            ['Về chúng tôi', 'about', null],
            ['Cảm nhận khách hàng', 'reviews', null],
            ['Đội ngũ của chúng tôi', 'team', 'team_hub'],
            ['Thư viện khoảnh khắc', 'gallery', null],
            ['Nhận báo giá miễn phí', 'customize', null],
        ] as [$label, $route, $hub]) {
            if ($hub !== null && ! hub_enabled($hub)) {
                continue;
            }
            $link = $this->footerRouteLink($label, $route);
            if ($link !== null) {
                $links[] = $link;
            }
        }

        return $links;
    }

    /** @return array{0: string, 1: list<array{label: string, url: string}>} */
    protected function footerPopularLinks(): array
    {
        if (hub_enabled('tours_hub')) {
            $links = $this->footerLinksFromItems($this->featuredTours(4), 4);
            if (count($links) < 4) {
                $links = $this->footerMergeLinks($links, $this->footerLinksFromItems($this->footerPublishedItems('package_tour'), 4), 4);
            }
            if ($links !== []) {
                return ['Tour được yêu thích', $links];
            }
        }

        if (hub_enabled('cruises_hub')) {
            $links = $this->footerLinksFromItems($this->featuredCruises(4), 4);
            if ($links !== []) {
                return ['Du thuyền nổi bật', $links];
            }
        }

        $services = [];
        foreach ($this->serviceClusters() as $cluster) {
            if (($cluster['enabled'] ?? true) === false) {
                continue;
            }
            $services = $this->footerMergeLinks(
                $services,
                $this->footerLinksFromItems($this->featuredServices((string) $cluster['code'], 4), 4),
                4,
            );
            if (count($services) >= 4) {
                break;
            }
        }

        return ['Dịch vụ nổi bật', $services];
    }

    /** @return list<array{label: string, url: string}> */
    protected function footerPlaceLinks(): array
    {
        $links = [];
        if (hub_enabled('tours_hub')) {
            $countries = array_values(array_filter(
                $this->countries(),
                fn (array $country) => (int) ($country['tourCount'] ?? 0) > 0,
            ));
            $links = $this->footerLinksFromItems($this->footerPlacesWithImages($countries), 4);
        }
        if (count($links) < 3 && hub_enabled('cruises_hub')) {
            $types = array_values(array_filter(
                $this->cruiseTypes(),
                fn (array $type) => (int) ($type['count'] ?? 0) > 0 && filled($type['slugFull'] ?? null),
            ));
            $links = $this->footerMergeLinks($links, $this->footerLinksFromItems($this->footerPlacesWithImages($types), 4), 4);
        }
        if (count($links) < 3) {
            $links = $this->footerMergeLinks($links, $this->footerClusterLinks(), 4);
        }
        if (count($links) < 3 && hub_enabled('guide_hub')) {
            $links = $this->footerMergeLinks($links, $this->footerLinksFromItems($this->footerCategoriesWithImages($this->filledBlogCategories()), 4), 4);
        }

        return $links;
    }

    /** @return list<array{label: string, url: string}> */
    protected function footerGuideLinks(): array
    {
        if (! hub_enabled('guide_hub')) {
            return [];
        }

        $links = $this->footerLinksFromItems($this->footerPublishedItems('article'), 4);
        if (count($links) < 3) {
            $links = $this->footerMergeLinks($links, $this->footerLinksFromItems($this->footerCategoriesWithImages($this->filledBlogCategories()), 4), 4);
        }

        return $links;
    }

    /** @return list<array{label: string, url: string}> */
    protected function footerClusterLinks(): array
    {
        $links = [];
        $empty = PageSeo::emptyHubs();
        foreach ($this->serviceClusters() as $cluster) {
            $hub = (string) ($cluster['hub_key'] ?? '');
            if ($hub === '' || ($cluster['enabled'] ?? true) === false || in_array($hub, $empty, true)) {
                continue;
            }
            $label = (string) (($cluster['nav_label'] ?? '') ?: ($cluster['label'] ?? ''));
            $link = $this->footerHubLink($hub, $label);
            if ($link !== null) {
                $cover = $this->featuredServices((string) $cluster['code'], 1)[0] ?? null;
                if (is_array($cover)) {
                    $link = $this->footerAttachMedia($link, $cover);
                }
                $links[] = $link;
            }
        }

        return $links;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array{label: string, url: string, image?: string, imageSrcset?: string, meta?: string}>
     */
    protected function footerLinksFromItems(array $items, int $limit): array
    {
        $links = [];
        foreach ($items as $item) {
            $label = trim((string) ($item['title'] ?? $item['name'] ?? ''));
            $link = $this->footerSlugLink($label, isset($item['slugFull']) ? (string) $item['slugFull'] : null);
            if ($link === null) {
                continue;
            }
            $links[] = $this->footerAttachMedia($link, $item);
            if (count($links) >= $limit) {
                break;
            }
        }

        return $links;
    }

    /**
     * @param  array{label: string, url: string}  $link
     * @param  array<string, mixed>  $item
     * @return array{label: string, url: string, image?: string, imageSrcset?: string, meta?: string}
     */
    protected function footerAttachMedia(array $link, array $item): array
    {
        $image = trim((string) ($item['image'] ?? ''));
        if ($image !== '') {
            $link['image'] = $image;
            $srcset = trim((string) ($item['imageSrcset'] ?? ''));
            if ($srcset !== '') {
                $link['imageSrcset'] = $srcset;
            }
        }

        $meta = $this->footerItemMeta($item);
        if ($meta !== '') {
            $link['meta'] = $meta;
        }

        return $link;
    }

    /** @param  array<string, mixed>  $item */
    protected function footerItemMeta(array $item): string
    {
        $duration = $this->footerDurationMeta($item);
        if ($duration !== '') {
            return $duration;
        }

        $tourCount = (int) ($item['tourCount'] ?? 0);
        if ($tourCount > 0) {
            return $tourCount.' tour';
        }

        $count = (int) ($item['count'] ?? 0);
        if ($count > 0) {
            return $count.' lựa chọn';
        }

        $category = trim((string) ($item['category'] ?? ''));
        if ($category !== '') {
            return $category;
        }

        return trim((string) ($item['publishedAt'] ?? $item['country'] ?? ''));
    }

    /** @param  array<string, mixed>  $item */
    protected function footerDurationMeta(array $item): string
    {
        $duration = trim((string) ($item['duration'] ?? ''));
        $days = isset($item['days']) ? (int) $item['days'] : 0;
        $nights = null;
        if (preg_match('/(\d+)\s*ngày(?:\s+(\d+)\s*đêm)?/u', $duration, $match) === 1) {
            $days = $days > 0 ? $days : (int) $match[1];
            $nights = isset($match[2]) ? (int) $match[2] : null;
        }
        if ($days <= 0) {
            return $duration;
        }
        if ($nights === null || $nights <= 0 || $nights > $days) {
            return $days === 1 ? 'Trong ngày' : $days.' ngày';
        }

        return $days.' ngày '.$nights.' đêm';
    }

    /**
     * @param  list<array{label: string, url: string}>  $base
     * @param  list<array{label: string, url: string}>  $extra
     * @return list<array{label: string, url: string}>
     */
    protected function footerMergeLinks(array $base, array $extra, int $limit): array
    {
        $seen = array_fill_keys(array_column($base, 'url'), true);
        foreach ($extra as $link) {
            if (isset($seen[$link['url']])) {
                continue;
            }
            $seen[$link['url']] = true;
            $base[] = $link;
            if (count($base) >= $limit) {
                break;
            }
        }

        return $base;
    }

    /**
     * Điểm đến thiếu banner vẫn cần ảnh: ưu tiên ảnh lớn, rồi ảnh tour thuộc điểm đó.
     *
     * @param  list<array<string, mixed>>  $places
     * @return list<array<string, mixed>>
     */
    protected function footerPlacesWithImages(array $places): array
    {
        $missing = [];
        foreach ($places as $index => $place) {
            $image = $this->footerPlaceImage($place);
            if ($image !== '') {
                $places[$index]['image'] = $image;
                if (! filled($place['imageSrcset'] ?? null)) {
                    $places[$index]['imageSrcset'] = $place['listingBannerSrcset'] ?? null;
                }
                continue;
            }
            $id = (int) ($place['id'] ?? 0);
            if ($id > 0) {
                $missing[$index] = $id;
            }
        }

        if ($missing === []) {
            return $places;
        }

        $covers = $this->footerTourCoversByCountry(array_values($missing));
        $used = $this->footerReservedImages;
        foreach ($places as $place) {
            $image = trim((string) ($place['image'] ?? ''));
            if ($image !== '') {
                $used[$image] = true;
            }
        }
        foreach ($missing as $index => $countryId) {
            $picked = null;
            $candidates = $covers[$countryId] ?? [];
            $needles = $this->footerPlaceNeedles((string) ($places[$index]['name'] ?? $places[$index]['title'] ?? ''));
            usort($candidates, function (array $a, array $b) use ($needles) {
                $score = fn (array $row) => ($this->footerTitleMatches($needles, (string) ($row['title'] ?? '')) ? 4 : 0)
                    + (! empty($row['cover']) ? 2 : 0)
                    + (! empty($row['primary']) ? 1 : 0);

                return $score($b) <=> $score($a);
            });
            foreach ([false, true] as $allowReserved) {
                foreach ($candidates as $cover) {
                    $url = (string) ($cover['image'] ?? '');
                    if ($url === '' || (! $allowReserved && isset($used[$url]))) {
                        continue;
                    }
                    $picked = $cover;
                    break 2;
                }
            }
            if ($picked === null) {
                continue;
            }
            $places[$index]['image'] = $picked['image'];
            $places[$index]['imageSrcset'] = $picked['imageSrcset'] ?? null;
            $used[$picked['image']] = true;
        }

        return $places;
    }

    /** @param  array<string, mixed>  $place */
    protected function footerPlaceImage(array $place): string
    {
        foreach (['image', 'imageHero', 'listingBanner', 'banner'] as $key) {
            $image = trim((string) ($place[$key] ?? ''));
            if ($image !== '') {
                return $image;
            }
        }

        return '';
    }

    /**
     * @param  list<int>  $countryIds
     * @return array<int, list<array{image: string, imageSrcset: ?string, primary: bool, title: string, cover: bool}>>
     */
    protected function footerTourCoversByCountry(array $countryIds): array
    {
        $countryIds = array_values(array_unique(array_filter(array_map('intval', $countryIds))));
        if ($countryIds === []) {
            return [];
        }

        $packages = Package::query()
            ->published()
            ->tours()
            ->where(function ($query) use ($countryIds) {
                $query->whereIn('country_id', $countryIds)
                    ->orWhereHas('countries', fn ($rel) => $rel->whereIn('countries.id', $countryIds));
            })
            ->with([
                'translations',
                'countries',
                'mediaAttachments' => fn ($query) => $query->whereIn('role', ['cover', 'gallery'])->with('media')->orderBy('sort'),
            ])
            ->orderBy('sort')
            ->orderByDesc('id')
            ->limit(48)
            ->get();

        $covers = [];
        foreach ($packages as $package) {
            $images = $this->footerPackageImages($package);
            if ($images === []) {
                continue;
            }
            $title = (string) ($package->translation($this->locale())?->title ?? '');
            $ids = $package->countries->pluck('id')->map(fn ($id) => (int) $id)->all();
            $ids[] = (int) $package->country_id;
            foreach (array_unique($ids) as $id) {
                if (! in_array($id, $countryIds, true)) {
                    continue;
                }
                foreach ($images as $image) {
                    $covers[$id][] = $image + [
                        'primary' => (int) $package->country_id === $id,
                        'title' => $title,
                    ];
                }
            }
        }

        return $covers;
    }

    /** @return list<string> */
    protected function footerPlaceNeedles(string $name): array
    {
        $needles = [];
        foreach (preg_split('/[—–\-\(\)\|\/]/u', mb_strtolower($name)) ?: [] as $part) {
            $part = trim($part);
            if (mb_strlen($part) >= 4) {
                $needles[] = $part;
            }
        }

        return $needles;
    }

    /** @param  list<string>  $needles */
    protected function footerTitleMatches(array $needles, string $title): bool
    {
        $title = mb_strtolower($title);
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($title, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{image: string, imageSrcset: ?string, cover: bool}>
     */
    protected function footerPackageImages(Package $package): array
    {
        $attachments = $package->mediaAttachments
            ->sortBy(fn ($attachment) => $attachment->role === 'cover' ? 0 : 1)
            ->values();
        $images = [];
        $seen = [];
        foreach ($attachments as $attachment) {
            $url = trim((string) (media_url($attachment->media, 'card') ?? ''));
            if ($url === '' || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $images[] = [
                'image' => $url,
                'imageSrcset' => app(\App\Services\MediaService::class)->srcset($attachment->media),
                'cover' => $attachment->role === 'cover',
            ];
        }

        return $images;
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     * @return list<array<string, mixed>>
     */
    protected function footerCategoriesWithImages(array $categories): array
    {
        $ids = [];
        foreach ($categories as $category) {
            $id = (int) ($category['id'] ?? 0);
            if ($id > 0 && ! filled($category['image'] ?? null)) {
                $ids[] = $id;
            }
        }
        if ($ids === []) {
            return $categories;
        }

        $articles = Article::query()
            ->published()
            ->whereIn('blog_category_id', $ids)
            ->with($this->coverOnly())
            ->orderByDesc('published_at')
            ->limit(24)
            ->get();

        $covers = [];
        foreach ($articles as $article) {
            $categoryId = (int) $article->blog_category_id;
            if (isset($covers[$categoryId])) {
                continue;
            }
            $url = trim((string) ($article->coverUrl('card') ?? ''));
            if ($url === '') {
                continue;
            }
            $covers[$categoryId] = [
                'image' => $url,
                'imageSrcset' => $article->coverSrcset(),
            ];
        }

        foreach ($categories as $index => $category) {
            $id = (int) ($category['id'] ?? 0);
            if ($id > 0 && isset($covers[$id]) && ! filled($category['image'] ?? null)) {
                $categories[$index]['image'] = $covers[$id]['image'];
                $categories[$index]['imageSrcset'] = $covers[$id]['imageSrcset'];
            }
        }

        return $categories;
    }

    /** @return list<array<string, mixed>> */
    protected function footerPublishedItems(string $type): array
    {
        $model = $type === 'article' ? Article::class : Package::class;
        $query = $model::query()->published();
        $type === 'article'
            ? $query->orderByDesc('published_at')
            : $query->where('type', $type === 'package_cruise' ? Package::TYPE_CRUISE : Package::TYPE_TOUR)->orderBy('sort');

        $with = [
            'translations',
            'seoEntry.translations',
        ] + $this->coverOnly();
        if ($type === 'article') {
            $with[] = 'blogCategory.translations';
        }

        return $query
            ->with($with)
            ->limit(8)
            ->get()
            ->map(function (Model $m) use ($type) {
                $row = [
                    'title' => (string) ($m->translation($this->locale())?->title ?? ''),
                    'slugFull' => $this->liveSlugFull($m->seoEntry?->translation($this->locale())),
                    'image' => $m->coverUrl('card'),
                    'imageSrcset' => $m->coverSrcset(),
                ];
                if ($type === 'article') {
                    $row['category'] = (string) ($m->blogCategory?->translation($this->locale())?->name ?? $m->blogCategory?->name ?? '');
                    $row['publishedAt'] = optional($m->published_at)?->format('d/m/Y') ?? '';
                } else {
                    $row['days'] = $m->duration_days;
                    $row['duration'] = $this->formatDuration($m->duration_days, $m->duration_nights);
                }

                return $row;
            })
            ->all();
    }

    /** @return array{label: string, url: string}|null */
    protected function footerHubLink(string $hubKey, string $label): ?array
    {
        if ($label === '' || ! hub_enabled($hubKey) || in_array($hubKey, PageSeo::emptyHubs(), true)) {
            return null;
        }

        return $this->footerSlugLink($label, app(SeoService::class)->hubSlugFullPath($hubKey, $this->locale()));
    }

    /** @return array{label: string, url: string}|null */
    protected function footerSlugLink(string $label, ?string $slugFull): ?array
    {
        $slugFull = ltrim((string) $slugFull, '/');
        if ($label === '' || $slugFull === '' || str_starts_with($slugFull, '__')) {
            return null;
        }

        return $this->footerResolvedLink($label, url(seo_url($slugFull)));
    }

    /** @return array{label: string, url: string}|null */
    protected function footerRouteLink(string $label, string $route): ?array
    {
        try {
            $url = locale_route($route);
        } catch (\Throwable) {
            return null;
        }

        return $this->footerResolvedLink($label, $url);
    }

    /** @return array{label: string, url: string}|null */
    protected function footerResolvedLink(string $label, string $url): ?array
    {
        if ($label === '' || $url === '' || $url === url('/')) {
            return null;
        }
        $resolver = app(InternalLinkResolver::class);
        if ($resolver->available()) {
            $resolved = $resolver->resolve($url, true);
            if ($resolved === null || ! $resolver->isTranslated($resolved)) {
                return null;
            }
            $ref = $resolver->referenceFor($resolved);
            if ($ref !== null && PageSeo::isEmptyListing($ref[0], $ref[1])) {
                return null;
            }
            $url = $resolved;
        }

        return ['label' => $label, 'url' => $url];
    }

    protected function packageQuery(string $type)
    {
        return Package::query()
            ->published()
            ->where('type', $type)
            ->orderBy('sort')
            ->with([
                'translations',
                'country.translations',
                'countries.translations',
                'travelStyles',
                'categories.translations',
                'itineraryDays.translations',
                'cabinTypes.translations',
                'faqs.translations',
                'mediaAttachments.media',
                'seoEntry.translations',
                'priceTable.variants.translations',
                'priceTable.periods.rates',
            ]);
    }

    /** Listing: đủ field cho card + bộ lọc, bỏ itinerary/FAQ/gallery. */
    protected function packageListingQuery(string $type)
    {
        return Package::query()
            ->published()
            ->where('type', $type)
            ->orderBy('sort')
            ->orderBy('id')
            ->with([
                'translations',
                'country.translations',
                'countries.translations',
                'travelStyles',
                'categories.translations',
                'seoEntry.translations',
                'priceTable.periods.rates',
            ] + $this->coverOnly());
    }

    /** Eager-load tối thiểu cho card compact / related — không itinerary/FAQ/price table. */
    protected function packageCardQuery(string $type)
    {
        return Package::query()
            ->published()
            ->where('type', $type)
            ->orderBy('sort')
            ->orderByDesc('id')
            ->with([
                'translations',
                'country.translations',
                'countries.translations',
                'travelStyles',
                'seoEntry.translations',
            ] + $this->coverOnly());
    }

    /** @var array<string, string>|null */
    protected ?array $cruiseTypeNamesMemo = null;

    protected function cruiseTypeName(string $typeSlug): string
    {
        if ($typeSlug === '') {
            return '';
        }

        if ($this->cruiseTypeNamesMemo === null) {
            try {
                $this->cruiseTypeNamesMemo = CruiseType::query()->pluck('name', 'slug')->all();
            } catch (\Throwable) {
                $this->cruiseTypeNamesMemo = [];
            }
        }

        return (string) ($this->cruiseTypeNamesMemo[$typeSlug] ?? match ($typeSlug) {
            'du-thuyen-ha-long' => 'Du thuyền Hạ Long',
            'du-thuyen-mekong' => 'Du thuyền Mekong',
            'du-thuyen-lan-ha' => 'Du thuyền Lan Hạ',
            default => $typeSlug,
        });
    }

    /**
     * Map package → card payload (related / listing compact).
     *
     * @return array<string, mixed>
     */
    protected function mapPackageCard(Package $package, bool $isCruise = false): array
    {
        $translation = $package->translation($this->locale());
        $countryTranslation = $package->country?->translation($this->locale());
        $seoTranslation = $package->seoEntry?->translation($this->locale());
        $places = $translation?->places_to_visit ?? [];
        if (is_string($places)) {
            $decoded = json_decode($places, true);
            $places = is_array($decoded) ? $decoded : array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $places) ?: [])));
        }

        $seoRating = (float) ($package->seoEntry?->rating_aggregate_star ?? 0);
        $seoCount = (int) ($package->seoEntry?->rating_aggregate_count ?? 0);
        $pkgRating = (float) ($package->rating ?? 0);
        $pkgCount = (int) ($package->review_count ?? 0);

        $primarySlug = $countryTranslation?->slug ?? '';
        $data = [
            'id' => $package->id,
            'slug' => $seoTranslation?->slug ?? '',
            'slugFull' => $this->liveSlugFull($seoTranslation),
            'title' => $translation?->title ?? '',
            'countrySlug' => $primarySlug,
            'country' => $countryTranslation?->name ?? '',
            'tourCode' => $package->code ?? '',
            'duration' => $this->formatDuration($package->duration_days, $package->duration_nights),
            'days' => $package->duration_days,
            'priceFrom' => $package->price_from !== null ? (float) $package->price_from : null,
            'currency' => $package->currency ?? 'VND',
            'priceFormatted' => $package->price_from !== null
                ? $this->formatMoney((float) $package->price_from, $package->currency ?? 'VND')
                : null,
            'rating' => $seoRating > 0 ? $seoRating : $pkgRating,
            'reviewCount' => $seoCount > 0 ? $seoCount : $pkgCount,
            'badge' => $package->discount_badge,
            'image' => $package->coverUrl('card'),
            'imageSrcset' => $package->coverSrcset(),
            'styles' => $package->relationLoaded('travelStyles')
                ? $package->travelStyles->pluck('code')->all()
                : [],
            'quote' => [
                'text' => $translation?->featured_quote_text ?? '',
                'author' => $translation?->featured_quote_author ?? '',
            ],
            'places' => is_array($places) ? array_slice($places, 0, 4) : [],
            'start' => $translation?->start_location ?? '',
            'end' => $translation?->end_location ?? '',
            'highlights' => array_values(array_slice(
                is_array($translation?->highlight_bullets ?? null) ? $translation->highlight_bullets : [],
                0,
                3,
            )),
            'gallery' => [],
            'galleryCount' => 0,
            'priceTable' => null,
        ];

        if ($isCruise) {
            $typeSlug = (string) ($package->cruise_type ?? '');
            $data['typeSlug'] = $typeSlug;
            $data['typeName'] = $this->cruiseTypeName($typeSlug);
            $data['departurePort'] = $package->departure_port ?? '';
            $data['boatClass'] = $package->boat_class ?? '';
            $data['nightsOnBoard'] = $package->nights_on_board;
        }

        return $data;
    }

    protected function articleQuery()
    {
        return Article::query()
            ->published()
            ->orderByDesc('published_at')
            ->with([
                'translations',
                'country' => fn ($q) => $q->with('translations'),
                'blogCategory.translations',
                'blogCategory.country' => fn ($q) => $q->with('translations'),
                'contentTypeTags.translations',
                'faqs.translations',
                'mediaAttachments.media',
                'seoEntry.translations',
            ]);
    }

    protected function articleCardQuery()
    {
        return Article::query()
            ->published()
            // Bài đã mất URL SEO (orphaned/trashed) không đưa vào danh sách.
            ->whereDoesntHave('seoEntry', fn ($q) => $q->whereDoesntHave('translations', fn ($t) => $t->where('status', 'published')))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->with([
                'translations' => fn ($q) => $q->select(['id', 'article_id', 'language_id', 'title', 'excerpt']),
                'country.translations',
                'blogCategory.translations',
                'blogCategory.country.translations',
                'contentTypeTags.translations',
                'seoEntry.translations',
            ] + $this->coverOnly());
    }

    protected function findCountryBySlug(string $slug): ?Country
    {
        $ids = $this->languageIdChain();
        if ($ids === [] || $slug === '') {
            return null;
        }

        return $this->remember('countryModel:'.$slug, fn () => Country::query()
            ->with('translations')
            ->where(function ($q) use ($ids, $slug) {
                $q->whereHas('translations', fn ($t) => $t->whereIn('language_id', $ids)->where('slug', $slug))
                    ->orWhereHas('seoEntry.translations', fn ($t) => $t->whereIn('language_id', $ids)->where('slug', $slug));
            })
            ->first());
    }

    protected function findPackageBySlug(string $slug, string $type): ?Package
    {
        $ids = $this->languageIdChain();
        if ($ids === []) {
            return null;
        }

        $routed = $this->routedReference(Package::class, $slug);
        if ($routed) {
            return $this->packageQuery($type)->find($routed->getKey());
        }

        return $this->packageQuery($type)
            ->whereHas('seoEntry.translations', fn ($q) => $q
                ->whereIn('language_id', $ids)
                ->where('slug', $slug))
            ->first();
    }

    protected function findArticleBySlug(string $slug): ?Article
    {
        $ids = $this->languageIdChain();
        if ($ids === []) {
            return null;
        }

        $routed = $this->routedReference(Article::class, $slug);
        if ($routed) {
            return $this->articleQuery()->find($routed->getKey());
        }

        return $this->articleQuery()
            ->whereHas('seoEntry.translations', fn ($q) => $q
                ->whereIn('language_id', $ids)
                ->where('slug', $slug))
            ->first();
    }

    protected function mapHomeSection(HomeSection $section): array
    {
        $translation = $section->translation($this->locale());

        return [
            'key' => $section->key,
            'eyebrow' => $translation?->eyebrow,
            'title' => $translation?->title,
            'subtitle' => $translation?->subtitle,
            'body' => $translation?->body,
            'metaLine' => $translation?->meta_line,
            'ctaLabel' => $translation?->cta_label,
            'ctaUrl' => $this->resolveCtaUrl($translation?->cta_url),
            'image' => $section->imageUrl('lg'),
            'imageSrcset' => $section->imageSrcset(),
            'imageAlt' => $translation?->image_alt,
        ];
    }

    protected function resolveCtaUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return internal_links()->resolve($url, true);
        }

        if (str_starts_with($url, '/')) {
            $resolved = internal_links()->resolve($url, true);

            return $resolved !== null ? url($resolved) : null;
        }

        return $url;
    }

    protected function mapHomeSlide(\App\Models\HomeSlide $slide): array
    {
        $translation = $slide->translation($this->locale());
        $image = $slide->imageUrl('full');
        $imageMobile = $slide->imageMobileUrl('lg');
        $alt = (string) ($translation?->image_alt ?? $slide->image?->alt ?? '');
        if ((! is_string($image) || $image === '') && self::slideAcceptsOwnedFallback($alt, (string) ($translation?->title ?? ''))) {
            $owned = \App\Support\Share\OwnedShareImage::first();
            if ($owned !== '') {
                $image = $owned;
                $imageMobile = $owned;
            }
        }

        return [
            'image' => $image,
            'imageSrcset' => $slide->imageSrcset(),
            'imageMobile' => $imageMobile,
            'imageMobileSrcset' => $slide->imageMobileSrcset(),
            'imageAlt' => $alt !== '' ? $alt : null,
            'title' => $translation?->title,
            'titleAccent' => $translation?->title_accent,
            'description' => $translation?->description,
            'buttonLabel' => $translation?->button_label,
            'linkUrl' => $this->resolveCtaUrl($slide->link_url),
            'textAlign' => $slide->text_align,
        ];
    }

    private static function slideAcceptsOwnedFallback(string $alt, string $title): bool
    {
        $text = mb_strtolower($alt.' '.$title);

        return str_contains($text, 'hạ long')
            || str_contains($text, 'ha long')
            || str_contains($text, 'halong')
            || str_contains($text, 'việt nam')
            || str_contains($text, 'vietnam');
    }

    protected function mapCountry(Country $country): array
    {
        $translation = $country->translation($this->locale());
        $cardImage = $country->bannerUrl('card');
        $heroImage = $country->bannerUrl('lg') ?: $country->bannerUrl('full') ?: $cardImage;
        $listingBanner = $country->listingBannerUrl('lg')
            ?: $country->listingBannerUrl('full');

        $seoTrans = $country->seoEntry?->translation($this->locale());

        return [
            'id' => (int) $country->id,
            'slug' => $translation?->slug ?? '',
            'slugFull' => $this->liveSlugFull($seoTrans),
            'name' => $translation?->name ?? '',
            'seoTitle' => apply_site_brand((string) ($seoTrans?->seo_title ?? '')),
            'seoDescription' => apply_site_brand((string) ($seoTrans?->seo_description ?: ($translation?->tagline ?? ''))),
            'size' => $country->home_grid_size === 'large' ? 'large' : 'normal',
            'tourCount' => $this->tourCountsByCountry()[$country->id] ?? 0,
            'tagline' => $translation?->tagline ?? '',
            'subtitle' => $translation?->tagline ?? '',
            'seoBody' => trim((string) ($translation?->long_form_content ?? $translation?->intro_text ?? '')),
            'longForm' => trim((string) ($translation?->long_form_content ?? $translation?->intro_text ?? '')),
            'image' => $cardImage,
            'imageHero' => $heroImage,
            'imageSrcset' => $country->bannerSrcset(),
            'listingBanner' => $listingBanner,
            'listingBannerSrcset' => $country->listingBannerSrcset(),
        ];
    }

    /** @return array<int, int> */
    protected function tourCountsByCountry(): array
    {
        return $this->remember('tourCounts', function () {
            $tours = Package::query()->published()->tours()->pluck('country_id', 'id');
            if ($tours->isEmpty()) {
                return [];
            }
            $pairs = [];
            foreach ($tours as $id => $countryId) {
                if ($countryId) {
                    $pairs[(int) $countryId][(int) $id] = true;
                }
            }
            $pivot = \Illuminate\Support\Facades\DB::table('package_country')
                ->whereIn('package_id', $tours->keys()->all())
                ->get(['package_id', 'country_id']);
            foreach ($pivot as $row) {
                $pairs[(int) $row->country_id][(int) $row->package_id] = true;
            }

            return array_map('count', $pairs);
        });
    }

    protected function mapPackage(Package $package, bool $isCruise = false, bool $isDetail = true): array
    {
        $translation = $package->translation($this->locale());
        $countryTranslation = $package->country?->translation($this->locale());
        $seoTranslation = $package->seoEntry?->translation($this->locale());
        $places = $translation?->places_to_visit ?? [];
        if (is_string($places)) {
            $decoded = json_decode($places, true);
            $places = is_array($decoded) ? $decoded : array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $places) ?: [])));
        }

        $seoRating = (float) ($package->seoEntry?->rating_aggregate_star ?? 0);
        $seoCount = (int) ($package->seoEntry?->rating_aggregate_count ?? 0);
        $pkgRating = (float) ($package->rating ?? 0);
        $pkgCount = (int) ($package->review_count ?? 0);

        $primarySlug = $countryTranslation?->slug ?? '';
        $countrySlugs = $package->relationLoaded('countries') && $package->countries->isNotEmpty()
            ? $package->countries
                ->map(fn (Country $c) => $c->translation($this->locale())?->slug)
                ->filter()
                ->values()
                ->all()
            : array_values(array_filter([$primarySlug]));
        if ($primarySlug !== '' && ! in_array($primarySlug, $countrySlugs, true)) {
            array_unshift($countrySlugs, $primarySlug);
        }
        if ($primarySlug === '' && $countrySlugs !== []) {
            $primarySlug = (string) $countrySlugs[0];
        }

        $data = [
            'id' => $package->id,
            'slug' => $seoTranslation?->slug ?? '',
            'slugFull' => $this->liveSlugFull($seoTranslation),
            'title' => $translation?->title ?? '',
            'countrySlug' => $primarySlug,
            'countrySlugs' => $countrySlugs,
            'country' => $countryTranslation?->name
                ?? ($package->relationLoaded('countries')
                    ? (string) ($package->countries->first()?->translation($this->locale())?->name ?? '')
                    : ''),
            'tourCode' => $package->code ?? '',
            'duration' => $this->formatDuration($package->duration_days, $package->duration_nights),
            'days' => $package->duration_days,
            'priceFrom' => $package->price_from !== null ? (float) $package->price_from : null,
            'currency' => $package->currency ?? 'VND',
            'priceFormatted' => $package->price_from !== null
                ? $this->formatMoney((float) $package->price_from, $package->currency ?? 'VND')
                : null,
            'rating' => $seoRating > 0 ? $seoRating : $pkgRating,
            'reviewCount' => $seoCount > 0 ? $seoCount : $pkgCount,
            'badge' => $package->discount_badge,
            'image' => $package->coverUrl('card'),
            'imageSrcset' => $package->coverSrcset(),
            'imageDetail' => $package->coverUrl('lg'),
            'imageDetailSrcset' => $package->coverSrcset(),
            'styles' => $package->travelStyles->pluck('code')->all(),
            'categorySlugs' => $package->relationLoaded('categories')
                ? $package->categories
                    ->map(fn (TourCategory $c) => $c->translation($this->locale())?->slug)
                    ->filter()
                    ->values()
                    ->all()
                : [],
            'quote' => [
                'text' => $translation?->featured_quote_text ?? '',
                'author' => $translation?->featured_quote_author ?? '',
            ],
            'places' => is_array($places) ? $places : [],
            'start' => $translation?->start_location ?? '',
            'end' => $translation?->end_location ?? '',
            'highlightsIntro' => $translation?->highlights_intro ?? '',
            'highlights' => $translation?->highlight_bullets ?? [],
            'itinerary' => ! $isDetail ? [] : $package->itineraryDays->map(fn ($day) => [
                'day' => $day->day_number,
                'title' => $day->title,
                'meals' => $day->meals_included,
                'transport' => $day->transport_icons ?? [],
                'overnight' => $day->overnight_at,
                'content' => $day->content,
            ])->values()->all(),
            'inclusions' => $translation?->inclusions ?? [],
            'exclusions' => $translation?->exclusions ?? [],
            'notes' => $translation?->notes ?? [],
            'faqs' => ! $isDetail ? [] : $package->faqs->where('is_active', true)->map(fn (Faq $faq) => [
                'q' => apply_site_brand($faq->question),
                'a' => apply_site_brand($faq->answer),
            ])->values()->all(),
            'gallery' => $isDetail ? $this->mapGalleryAttachments($package) : [],
            'galleryCount' => $isDetail ? $this->galleryAttachmentCount($package) : 0,
        ];

        if ($isCruise) {
            $typeSlug = (string) ($package->cruise_type ?? '');
            $data['typeSlug'] = $typeSlug;
            $data['typeName'] = $this->cruiseTypeName($typeSlug);
            $data['departurePort'] = $package->departure_port ?? '';
            $data['boatClass'] = $package->boat_class ?? '';
            $data['nightsOnBoard'] = $package->nights_on_board;
        }

        return $this->attachPriceTable($data, $package, $isDetail);
    }

    protected function mapArticle(Article $article, bool $isDetail = true): array
    {
        $translation = $article->translation($this->locale());
        $country = $article->country ?? $article->blogCategory?->country;
        $countryTranslation = $country?->translation($this->locale());
        $categoryTranslation = $article->blogCategory?->translation($this->locale());
        $seoTranslation = $article->seoEntry?->translation($this->locale());
        $content = $isDetail ? ($translation?->content ?? []) : [];
        if (is_string($content)) {
            $trimmed = trim($content);
            if ($trimmed !== '' && ($trimmed[0] === '[' || $trimmed[0] === '{')) {
                $content = json_decode($trimmed, true) ?? [];
            } elseif ($trimmed !== '' && str_contains($trimmed, '<')) {
                // Bài cũ / Connect từng ghi HTML thô — chuyển sang blocks để guide không trống.
                $content = \App\Support\ArticleHtmlToBlocks::convert($trimmed);
            } elseif ($trimmed !== '') {
                $content = [['type' => 'p', 'text' => $trimmed]];
            } else {
                $content = [];
            }
        }

        $title = $translation?->title ?? '';
        $content = is_array($content) ? $this->stripDuplicateArticleTitleHeadings($content, (string) $title) : [];
        foreach ($content as $i => $block) {
            if (! is_array($block) || ! is_string($block['type'] ?? null)) {
                unset($content[$i]);

                continue;
            }
            if (in_array($block['type'], ['h2', 'h3'], true) && blank($block['id'] ?? null)) {
                $content[$i]['id'] = \Illuminate\Support\Str::slug(strip_tags((string) ($block['text'] ?? ''))) ?: 'muc-'.$i;
            }
        }
        $content = array_values($content);

        return [
            'id' => $article->id,
            'slug' => $seoTranslation?->slug ?? '',
            'slugFull' => $this->liveSlugFull($seoTranslation),
            'title' => $title,
            'countrySlug' => $countryTranslation?->slug ?? '',
            'country' => $countryTranslation?->name ?? '',
            'category' => $categoryTranslation?->name ?? '',
            'categorySlug' => $categoryTranslation?->slug ?? '',
            'tags' => $article->contentTypeTags->map(fn (ContentTypeTag $tag) => $tag->label)->values()->all(),
            'author' => $article->author_name ?? '',
            'publishedAt' => optional($article->published_at)?->format('d/m/Y') ?? '',
            'updatedAt' => optional($article->updated_at)?->format('d/m/Y') ?? '',
            'views' => $article->view_count,
            'rating' => (float) $article->rating,
            'ratingCount' => $article->rating_count,
            'excerpt' => $translation?->excerpt ?? '',
            'image' => $article->coverUrl('card'),
            'imageSrcset' => $article->coverSrcset(),
            'imageDetail' => $article->coverUrl('lg'),
            'imageDetailSrcset' => $article->coverSrcset(),
            'content' => $content,
            'faqs' => ! $isDetail ? [] : $article->faqs->where('is_active', true)->map(fn (Faq $faq) => [
                'q' => apply_site_brand($faq->question),
                'a' => apply_site_brand($faq->answer),
            ])->values()->all(),
            ...($isDetail ? $this->mapArticleGalleryPayload($article, $content) : ['gallery' => [], 'galleryCount' => 0]),
        ];
    }

    /**
     * Bỏ heading trùng tiêu đề bài (BaseOS thường nhét H1/H2 title vào body → TOC bị item đầu = title).
     *
     * @param  list<array<string, mixed>>  $content
     * @return list<array<string, mixed>>
     */
    protected function stripDuplicateArticleTitleHeadings(array $content, string $title): array
    {
        $normTitle = $this->normalizeArticleHeadingText($title);
        if ($normTitle === '') {
            return array_values($content);
        }

        $out = [];
        $skippedLeadingTitle = false;
        foreach ($content as $block) {
            if (! is_array($block)) {
                continue;
            }
            $type = (string) ($block['type'] ?? '');
            if (in_array($type, ['h2', 'h3'], true)) {
                $norm = $this->normalizeArticleHeadingText((string) ($block['text'] ?? ''));
                // Chỉ bỏ lần đầu trùng title (đầu bài); giữ nếu lặp lại giữa bài vì lý do biên tập.
                if (! $skippedLeadingTitle && $norm === $normTitle) {
                    $skippedLeadingTitle = true;

                    continue;
                }
            }
            $out[] = $block;
        }

        return $out;
    }

    protected function normalizeArticleHeadingText(string $text): string
    {
        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\s+/u', ' ', trim($plain)) ?? '';
        if ($plain === '') {
            return '';
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($plain, 'UTF-8')
            : strtolower($plain);
    }

    /**
     * Gallery bài viết: cover attachments + ảnh trong body (dedupe) cho hero / lightbox.
     *
     * @param  list<array<string, mixed>>  $content
     * @return array{gallery: list<array<string, mixed>>, galleryCount: int}
     */
    protected function mapArticleGalleryPayload(Article $article, array $content): array
    {
        if (! $article->relationLoaded('mediaAttachments')) {
            $article->load('mediaAttachments.media');
        }

        $attached = $article->mediaAttachments
            ->where('role', 'gallery')
            ->sortBy('sort')
            ->map(function ($a) {
                $card = media_payload($a->media, 'card');
                if (! filled($card['src'] ?? null)) {
                    return null;
                }
                $thumb = media_payload($a->media, 'thumb');
                $full = media_payload($a->media, 'lg');

                return array_merge($card, [
                    'thumb' => $thumb['src'] ?? $card['src'],
                    'thumbSrcset' => $thumb['srcset'] ?? ($card['srcset'] ?? null),
                    'full' => $full['src'] ?? $card['src'],
                    'fullSrcset' => $full['srcset'] ?? ($card['srcset'] ?? null),
                    'type' => 'image',
                    'title' => filled($a->caption) ? (string) $a->caption : (string) ($a->media?->alt ?? ''),
                    'caption' => $a->caption,
                ]);
            })
            ->filter()
            ->values()
            ->all();

        $fromContent = $this->extractArticleContentImages($content);
        // Ảnh đầu trong body thường trùng thumbnail/cover — bỏ trước khi merge gallery.
        if ($fromContent !== []) {
            array_shift($fromContent);
        }

        $cover = $article->coverUrl('lg') ?: $article->coverUrl('card');
        $gallery = $this->mergeArticleGalleryItems($attached, $fromContent);
        if (filled($cover)) {
            $coverKey = $this->normalizeStayGalleryUrl((string) $cover);
            $gallery = array_values(array_filter(
                $gallery,
                fn (array $item): bool => $this->normalizeStayGalleryUrl((string) ($item['full'] ?? $item['src'] ?? '')) !== $coverKey
            ));
        }
        $count = count($gallery) + (filled($cover) ? 1 : 0);

        return [
            'gallery' => $gallery,
            'galleryCount' => max($count, filled($cover) ? 1 : 0),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $content
     * @return list<array<string, mixed>>
     */
    protected function extractArticleContentImages(array $content): array
    {
        $out = [];
        $seen = [];

        $push = function (string $url, ?string $caption = null) use (&$out, &$seen): void {
            $url = trim($url);
            if ($url === '' || str_starts_with($url, 'data:')) {
                return;
            }
            $key = $this->normalizeStayGalleryUrl($url);
            if ($key === '' || isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $caption = filled($caption) ? trim((string) $caption) : null;
            $out[] = [
                'src' => $url,
                'srcset' => null,
                'thumb' => $url,
                'thumbSrcset' => null,
                'full' => $url,
                'fullSrcset' => null,
                'type' => 'image',
                'title' => $caption,
                'caption' => $caption,
            ];
        };

        foreach ($content as $block) {
            if (! is_array($block)) {
                continue;
            }
            $type = (string) ($block['type'] ?? '');
            if ($type === 'image') {
                $push((string) ($block['src'] ?? ''), isset($block['caption']) ? (string) $block['caption'] : null);

                continue;
            }
            if ($type !== 'html') {
                continue;
            }
            $html = (string) ($block['html'] ?? '');
            if ($html === '' || ! str_contains($html, '<img')) {
                continue;
            }
            if (! preg_match_all('/<img\b[^>]*>/i', $html, $imgTags)) {
                continue;
            }
            foreach ($imgTags[0] as $tag) {
                $src = '';
                if (preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $m)) {
                    $src = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
                $caption = null;
                if (preg_match('/\balt\s*=\s*(["\'])(.*?)\1/i', $tag, $m)) {
                    $caption = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
                $push($src, $caption);
            }
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $primary
     * @param  list<array<string, mixed>>  $extra
     * @return list<array<string, mixed>>
     */
    protected function mergeArticleGalleryItems(array $primary, array $extra): array
    {
        $out = [];
        $seen = [];
        foreach (array_merge($primary, $extra) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $url = (string) ($item['full'] ?? $item['src'] ?? '');
            if ($url === '') {
                continue;
            }
            $key = $this->normalizeStayGalleryUrl($url);
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $item;
        }

        return $out;
    }

    protected function formatDuration(?int $days, ?int $nights): string
    {
        $days = (int) $days;
        $nights = (int) $nights;
        return "{$days} ngày {$nights} đêm";
    }

    protected function formatMoney(float $amount, string $currency = 'VND'): string
    {
        $code = strtoupper(trim($currency));
        if ($code === '' || $code === 'VND') {
            return function_exists('format_price_plain')
                ? format_price_plain($amount)
                : number_format($amount, 0, ',', '.').' ₫';
        }

        if (function_exists('format_price_plain') && function_exists('currency_manager')) {
            // Giá đã ở đúng đơn vị currency (không phải VND) — format trực tiếp
            return currency_manager()->format($amount, $code, false);
        }

        return number_format($amount, 2).' '.strtoupper($currency);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function attachPriceTable(array $data, Model $priceable, bool $isDetail = true): array
    {
        $svc = app(PriceTableService::class);
        $data['priceTable'] = $isDetail ? $svc->publicPayload($priceable, $this->locale()) : null;

        $current = $data['priceFrom'] ?? null;
        if ($current === null || (float) $current <= 0) {
            $min = $svc->minAmount($priceable);
            if ($min !== null && $min > 0) {
                $currency = (string) ($data['currency'] ?? 'VND');
                $data['priceFrom'] = $min;
                $data['priceFormatted'] = $this->formatMoney($min, $currency);
            }
        }

        return $data;
    }

    /**
     * Gallery public (role=gallery), loại trừ ảnh trùng cover; kèm URL full cho lightbox.
     *
     * @return list<array<string, mixed>>
     */
    protected function mapGalleryAttachments(Package|Service $model, bool $includeCover = false): array
    {
        if (! $model->relationLoaded('mediaAttachments')) {
            $model->load('mediaAttachments.media');
        }

        $coverMediaId = $includeCover ? null : $model->coverMedia()?->id;

        return $model->mediaAttachments
            ->where('role', 'gallery')
            ->sortBy('sort')
            ->filter(fn ($a) => ! $coverMediaId || (int) $a->media_id !== (int) $coverMediaId)
            ->take((int) config('stay.crawl.max_images', 120))
            ->map(function ($a) {
                $card = media_payload($a->media, 'card');
                if (! filled($card['src'] ?? null)) {
                    return null;
                }
                $thumb = media_payload($a->media, 'thumb');
                $full = media_payload($a->media, 'lg');

                return array_merge($card, [
                    'thumb' => $thumb['src'] ?? $card['src'],
                    'thumbSrcset' => $thumb['srcset'] ?? ($card['srcset'] ?? null),
                    'full' => $full['src'] ?? $card['src'],
                    'fullSrcset' => $full['srcset'] ?? ($card['srcset'] ?? null),
                    'type' => 'image',
                    'title' => filled($a->caption) ? (string) $a->caption : (string) ($a->media?->alt ?? ''),
                    'caption' => $a->caption,
                ]);
            })
            ->filter()
            ->values()
            ->all();
    }

    protected function galleryAttachmentCount(Package|Service $model): int
    {
        if (! $model->relationLoaded('mediaAttachments')) {
            $model->load('mediaAttachments');
        }

        return max(0, $model->mediaAttachments->where('role', 'gallery')->count());
    }

    /**
     * Ảnh hotlink từ crawler (Booking CDN) khi chưa upload media_attachments.
     *
     * @param  list<mixed>  $photos
     * @return list<array<string, mixed>>
     */
    protected function mapStayRemotePhotos(array $photos): array
    {
        $out = [];
        $seen = [];
        foreach ($photos as $photo) {
            $url = '';
            $alt = '';
            $mediaId = 0;
            if (is_string($photo)) {
                $url = $photo;
            } elseif (is_array($photo)) {
                $url = (string) ($photo['url'] ?? $photo['src'] ?? $photo['full'] ?? '');
                $alt = (string) ($photo['alt'] ?? $photo['title'] ?? '');
                $mediaId = (int) ($photo['media_id'] ?? 0);
            }
            if (! \App\Support\StayFacilities::shouldExposePublicPhoto($url, $mediaId)) {
                continue;
            }
            // Có media_id → luôn lấy URL GCS từ Media (tránh hotlink Booking còn trong attrs).
            if ($mediaId > 0) {
                $media = Media::query()->find($mediaId);
                $resolved = $this->absoluteStayPhotoUrl((string) ($media?->url('lg') ?: $media?->url('card') ?: ''));
                if ($resolved !== '') {
                    $url = $resolved;
                }
                if ($alt === '') {
                    $alt = (string) ($media?->alt ?? '');
                }
            }
            $url = $this->absoluteStayPhotoUrl(trim($url));
            if ($url === '') {
                continue;
            }
            $key = $this->normalizeStayGalleryUrl($url);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = [
                'src' => $url,
                'srcset' => null,
                'thumb' => $url,
                'thumbSrcset' => null,
                'full' => $url,
                'fullSrcset' => null,
                'type' => 'image',
                'title' => $alt,
                'caption' => null,
            ];
        }

        return array_slice($out, 0, (int) config('stay.crawl.max_images', 120));
    }

    /**
     * Gộp gallery từ media_attachments với ảnh hotlink/GCS trong attrs.photos.
     *
     * @param  list<array<string, mixed>>  $attached
     * @param  list<array<string, mixed>>  $remote
     * @return list<array<string, mixed>>
     */
    protected function mergeStayGallery(array $attached, array $remote): array
    {
        if ($remote === []) {
            return $attached;
        }

        $merged = [];
        $seen = [];
        foreach ($attached as $item) {
            $url = (string) ($item['src'] ?? $item['full'] ?? '');
            if ($url === '') {
                continue;
            }
            $seen[$this->normalizeStayGalleryUrl($url)] = true;
            $merged[] = $item;
        }

        foreach ($remote as $item) {
            $url = (string) ($item['src'] ?? $item['full'] ?? '');
            if ($url === '') {
                continue;
            }
            $key = $this->normalizeStayGalleryUrl($url);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $merged[] = $item;
        }

        return array_slice($merged, 0, (int) config('stay.crawl.max_images', 120));
    }

    protected function absoluteStayPhotoUrl(string $url): string
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($url === '' || str_starts_with($url, 'data:')) {
            return '';
        }
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            $url = site_base_url().$url;
        }
        if (! preg_match('#^https?://#i', $url)) {
            return '';
        }

        return $url;
    }

    protected function normalizeStayGalleryUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: $url;

        return preg_replace('/-(thumb|card|sm|md|lg|xl)(\.[a-z0-9]+)$/i', '$2', $path) ?: $path;
    }

    /**
     * Trang chi tiết — phân trang gallery lightbox (JSON cho Alpine fetch).
     *
     * @return array<string, mixed>|null
     */
    public function detailGallerySlice(string $entity, int $id, int $offset, int $limit): ?array
    {
        $context = $this->resolveDetailGalleryContext($entity, $id);
        if ($context === null) {
            return null;
        }

        $allItems = $this->buildDetailGalleryLightboxItems(
            $context['title'],
            $context['coverSrc'],
            $context['coverSrcset'],
            $context['gallery'],
        );

        $total = count($allItems);
        $offset = max(0, $offset);
        $limit = max(1, $limit);
        $slice = array_slice($allItems, $offset, $limit);
        $loaded = count($slice);

        return [
            'items' => $slice,
            'total' => $total,
            'count' => $total,
            'offset' => $offset,
            'limit' => $limit,
            'next_offset' => $offset + $loaded,
            'has_more' => ($offset + $loaded) < $total,
        ];
    }

    /**
     * @return array{title: string, coverSrc: ?string, coverSrcset: ?string, gallery: list<array<string, mixed>>}|null
     */
    protected function resolveDetailGalleryContext(string $entity, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        if ($entity === 'service') {
            $service = Service::query()
                ->published()
                ->with([
                    'mediaAttachments.media',
                    'translations',
                    'seoEntry.translations',
                    'category',
                    'country.translations',
                    'faqs',
                ])
                ->find($id);

            if (! $service) {
                return null;
            }

            $payload = $this->mapService($service, true);

            return [
                'title' => (string) ($payload['title'] ?? ''),
                'coverSrc' => $payload['imageDetail'] ?? ($payload['image'] ?? null),
                'coverSrcset' => $payload['imageDetailSrcset'] ?? ($payload['imageSrcset'] ?? null),
                'gallery' => is_array($payload['gallery'] ?? null) ? $payload['gallery'] : [],
            ];
        }

        if ($entity === 'package') {
            $package = Package::query()
                ->published()
                ->with([
                    'mediaAttachments.media',
                    'translations',
                    'seoEntry.translations',
                    'country.translations',
                    'countries.translations',
                ])
                ->find($id);

            if (! $package) {
                return null;
            }

            $payload = $this->mapPackage($package, $package->isCruise());

            return [
                'title' => (string) ($payload['title'] ?? ''),
                'coverSrc' => $payload['imageDetail'] ?? ($payload['image'] ?? null),
                'coverSrcset' => $payload['imageDetailSrcset'] ?? ($payload['imageSrcset'] ?? null),
                'gallery' => is_array($payload['gallery'] ?? null) ? $payload['gallery'] : [],
            ];
        }

        if ($entity === 'article') {
            $article = Article::query()
                ->published()
                ->with([
                    'mediaAttachments.media',
                    'translations',
                    'seoEntry.translations',
                    'blogCategory.translations',
                    'blogCategory.country.translations',
                    'country.translations',
                    'faqs',
                    'contentTypeTags',
                ])
                ->find($id);

            if (! $article) {
                return null;
            }

            $payload = $this->mapArticle($article);

            return [
                'title' => (string) ($payload['title'] ?? ''),
                'coverSrc' => $payload['imageDetail'] ?? ($payload['image'] ?? null),
                'coverSrcset' => $payload['imageDetailSrcset'] ?? ($payload['imageSrcset'] ?? null),
                'gallery' => is_array($payload['gallery'] ?? null) ? $payload['gallery'] : [],
            ];
        }

        return null;
    }

    /**
     * Chuẩn hóa gallery trang chi tiết → mảng lightbox (khớp detail-gallery.blade.php).
     *
     * @param  list<array<string, mixed>>  $gallery
     * @return list<array<string, mixed>>
     */
    public function buildDetailGalleryLightboxItems(
        string $title,
        ?string $coverSrc,
        ?string $coverSrcset,
        array $gallery,
    ): array {
        $normUrl = static function (?string $url): string {
            if (! $url) {
                return '';
            }
            $path = parse_url($url, PHP_URL_PATH) ?: $url;

            return preg_replace('/(thumb|card|sm|md|lg|xl)(\.[a-z0-9]+)$/i', '$2', $path) ?: $path;
        };

        $coverNorm = $normUrl($coverSrc);
        $uniqueThumbs = collect($gallery)
            ->filter(function ($t) use ($normUrl, $coverNorm) {
                $src = $t['src'] ?? ($t['full'] ?? null);
                if (! filled($src)) {
                    return false;
                }
                if ($coverNorm === '') {
                    return true;
                }

                return $normUrl($src) !== $coverNorm;
            })
            ->values()
            ->all();

        if (! filled($coverSrc) && $uniqueThumbs !== []) {
            $first = array_shift($uniqueThumbs);
            $coverSrc = $first['full'] ?? ($first['src'] ?? null);
            $coverSrcset = $first['fullSrcset'] ?? ($first['srcset'] ?? null);
        }

        $lightboxItems = [];
        if (filled($coverSrc)) {
            $lightboxItems[] = [
                'type' => 'image',
                'src' => $coverSrc,
                'srcset' => $coverSrcset,
                'full' => $coverSrc,
                'fullSrcset' => $coverSrcset,
                'title' => $title,
                'caption' => null,
            ];
        }
        foreach ($uniqueThumbs as $g) {
            $full = $g['full'] ?? ($g['src'] ?? null);
            if (! filled($full)) {
                continue;
            }
            $lightboxItems[] = [
                'type' => 'image',
                'src' => $g['thumb'] ?? ($g['src'] ?? $full),
                'srcset' => $g['thumbSrcset'] ?? ($g['srcset'] ?? null),
                'full' => $full,
                'fullSrcset' => $g['fullSrcset'] ?? ($g['srcset'] ?? null),
                'title' => $g['title'] ?? $title,
                'caption' => $g['caption'] ?? null,
            ];
        }

        return $lightboxItems;
    }

    protected function countryFlag(?string $code): string
    {
        $flags = [
            'VN' => '🇻🇳', 'AU' => '🇦🇺', 'FR' => '🇫🇷', 'IT' => '🇮🇹', 'US' => '🇺🇸',
            'GB' => '🇬🇧', 'DE' => '🇩🇪', 'KH' => '🇰🇭', 'TH' => '🇹🇭', 'LA' => '🇱🇦',
        ];

        return $flags[strtoupper((string) $code)] ?? '🌍';
    }
}
