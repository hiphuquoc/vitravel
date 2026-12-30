<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\BlogCategory;
use App\Models\Country;
use App\Models\CruiseType;
use App\Models\Package;
use App\Models\SeoEntry;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaticPage;
use App\Models\TeamMember;
use App\Models\TourCategory;
use App\Services\PageSeo;
use App\Services\SeoService;
use App\Services\ViewDataService;
use App\Support\HubRegistry;
use App\Support\UrlPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoutingController extends Controller
{
    public function routing(Request $request): Response
    {
        [$localeFromUrl, $segments] = UrlPath::cleanRequestPathWithLocale(rawurldecode($request->path()));
        $locale = $localeFromUrl ?: app()->getLocale();

        if ($segments === []) {
            abort(404);
        }

        $path = implode('/', $segments);
        // File tĩnh không tồn tại: trả 404 ngay, không tra DB.
        if (preg_match('/\.(php|js|css|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|txt|xml|json|env|zip|sql|bak|ya?ml|ini|log|asp|aspx)$/i', $path)) {
            abort(404);
        }

        $publishedOnly = ! ($request->boolean('preview') && app()->environment('local'));
        $entry = app(SeoService::class)->findBySlugFull($path, $locale, $publishedOnly);

        if ($entry) {
            return $this->dispatch($entry, $locale);
        }

        // URL seed cũ (/tours, /diem-den/…), slug bài thiếu tiền tố hub hoặc lệch segment cha.
        $alias = app(\App\Services\InternalLinkResolver::class)->aliasFor($path, $locale);
        if ($alias !== null) {
            return redirect($alias, 301);
        }

        page_seo()->markFallbackRoute();

        // Cẩm nang: /{hub}/{country|category} và /{hub}/{…}/{article-slug} khi chưa có / lệch slug_full
        $fallback = $this->dispatchGuidePathFallback($segments, $locale);
        if ($fallback !== null) {
            return $fallback;
        }

        // Tour / cruise listing khi locale chưa có SEO — resolve theo slug + nội dung EN/VI
        $tourFallback = $this->dispatchTourPathFallback($segments, $locale);
        if ($tourFallback !== null) {
            return $tourFallback;
        }

        $cruiseFallback = $this->dispatchCruisePathFallback($segments, $locale);
        if ($cruiseFallback !== null) {
            return $cruiseFallback;
        }

        $serviceFallback = $this->dispatchServicePathFallback($segments, $locale);
        if ($serviceFallback !== null) {
            return $serviceFallback;
        }

        abort(404);
    }

    protected function dispatch(SeoEntry $entry, string $locale): Response
    {
        app()->setLocale($locale);

        $ref = $entry->reference;
        $seoTrans = $entry->relationLoaded('translation')
            ? $entry->getRelation('translation')
            : $entry->translation($locale);

        $hub = HubRegistry::hubForType(
            (string) ($entry->type ?: $entry->reference_type),
            $ref instanceof Service || $ref instanceof ServiceCategory ? (string) $ref->cluster : null,
        );
        if ($hub !== null && ! HubRegistry::isEnabled($hub)) {
            abort(404);
        }

        // URL khớp bản dịch ngôn ngữ khác trong khi locale hiện tại có URL riêng → về URL chuẩn.
        $exact = $entry->translationExact($locale);
        if ($seoTrans && $exact && $exact->id !== $seoTrans->id && PageSeo::isLiveTranslation($exact)
            && ltrim((string) $exact->slug_full, '/') !== ltrim((string) $seoTrans->slug_full, '/')) {
            return redirect(seo_url((string) $exact->slug_full, $locale), 301);
        }

        if ($ref instanceof Model && ! $this->isPublished($ref)) {
            abort(404);
        }
        // Nội dung gốc đã bị xóa: không dựng trang rỗng từ bản ghi SEO còn sót.
        if ($ref === null && $entry->reference_id && ! config('seo.types.'.$entry->type.'.hub')) {
            abort(404);
        }

        page_seo()->bindEntry($entry, $seoTrans);

        // Một số bản ghi seed cũ để trống `type` — fallback reference_type (morph map)
        $type = filled($entry->type) ? (string) $entry->type : (string) ($entry->reference_type ?? '');

        return match ($type) {
            'tours_hub' => app(TourController::class)->hub(),
            'country' => app(TourController::class)->index(
                $this->entitySlug($ref, $locale, $seoTrans?->slug)
            ),
            'package_tour' => $this->dispatchPackageTour($entry, $ref, $locale, $seoTrans?->slug),
            'tour_category' => $this->dispatchTourCategory($entry, $ref, $locale, $seoTrans?->slug),
            'cruises_hub' => app(CruiseController::class)->hub(),
            'cruise_type' => app(CruiseController::class)->index(
                $this->cruiseTypeSlug($ref, $seoTrans?->slug)
            ),
            'package_cruise' => $this->dispatchPackageCruise($entry, $ref, $locale, $seoTrans?->slug),
            'guide_hub' => app(GuideController::class)->index(),
            'blog_category' => app(GuideController::class)->country(
                $this->entitySlug($ref, $locale, $seoTrans?->slug)
            ),
            'article' => $this->dispatchArticle($entry, $ref, $locale, $seoTrans?->slug),
            'static_page' => $this->dispatchStaticPage($ref),
            'team_hub' => app(PageController::class)->team(),
            'team_member' => $this->dispatchTeamMember($ref),
            'trains_hub', 'flights_hub', 'stays_hub', 'experiences_hub', 'extras_hub'
                => $this->dispatchServiceHub($type),
            'service_category' => $this->dispatchServiceCategory($entry, $ref, $locale, $seoTrans?->slug),
            'service' => $this->dispatchService($entry, $ref, $locale, $seoTrans?->slug),
            default => abort(404),
        };
    }

    protected function isPublished(Model $ref): bool
    {
        if ($ref instanceof StaticPage) {
            return true;
        }
        $attrs = $ref->getAttributes();
        if (array_key_exists('is_active', $attrs)) {
            return (bool) $attrs['is_active'];
        }
        if (array_key_exists('status', $attrs)) {
            return $attrs['status'] === 'published'
                || (request()->boolean('preview') && app()->environment('local'));
        }

        return true;
    }

    protected function dispatchServiceHub(string $seoType): Response
    {
        $cluster = config("services_catalog.hub_to_cluster.{$seoType}");
        if (! $cluster) {
            abort(404);
        }

        return app(ServiceController::class)->hub($cluster);
    }

    protected function dispatchServiceCategory(SeoEntry $entry, mixed $ref, string $locale, ?string $fallbackSlug): Response
    {
        $cat = $ref instanceof ServiceCategory ? $ref : null;
        $slug = $cat?->slug ?: ($fallbackSlug ?: abort(404));
        $cluster = $cat?->cluster
            ?? config('services_catalog.hub_to_cluster.'.$entry->parent?->type)
            ?? abort(404);

        return app(ServiceController::class)->index($cluster, $slug);
    }

    protected function dispatchService(SeoEntry $entry, mixed $ref, string $locale, ?string $serviceSlug): Response
    {
        $service = $ref instanceof Service ? $ref : null;

        $slug = $serviceSlug
            ?: $service?->seoEntry?->translation($locale)?->slug
            ?: abort(404);

        $cluster = $service?->cluster;

        $cat = $service?->category;
        $parentEntry = $entry->parent;
        $parentType = (string) ($parentEntry?->type ?? '');

        $categorySlug = (string) ($cat?->slug ?? $parentEntry?->translation($locale)?->slug ?? '');

        if (! $cluster) {
            $cluster = config("services_catalog.hub_to_cluster.{$parentType}")
                ?? ($parentEntry?->reference instanceof ServiceCategory
                    ? $parentEntry->reference->cluster
                    : null);
        }

        if (! $cluster) {
            abort(404);
        }

        return app(ServiceController::class)->show($cluster, $categorySlug, $slug);
    }

    /**
     * Phần path sau hub, hoặc null nếu path không thuộc hub.
     *
     * @param  list<string>  $segments
     * @return list<string>|null
     */
    protected function restAfterHub(string $hubKey, array $segments, string $locale): ?array
    {
        if (! HubRegistry::isEnabled($hubKey)) {
            return null;
        }
        $hubFull = trim(app(SeoService::class)->hubSlugFullPath($hubKey, $locale), '/');
        if ($hubFull === '') {
            return null;
        }
        $hubSegments = explode('/', $hubFull);
        $hubCount = count($hubSegments);
        if (array_slice($segments, 0, $hubCount) !== $hubSegments) {
            return null;
        }

        return array_slice($segments, $hubCount);
    }

    /** 301 về slug_full đã lưu nếu entity có URL chuẩn khác URL đang gọi. */
    protected function redirectToStored(?string $slugFull, string $locale): ?Response
    {
        $slugFull = ltrim((string) $slugFull, '/');
        if ($slugFull === '' || str_starts_with($slugFull, '__')) {
            return null;
        }
        $target = seo_url($slugFull, $locale);
        if (trim($target, '/') === trim(rawurldecode(request()->path()), '/')) {
            return null;
        }

        return redirect($target, 301);
    }

    /**
     * Soft-route listing tour theo country khi locale chưa có SEO row.
     *
     * @param  list<string>  $segments
     */
    protected function dispatchTourPathFallback(array $segments, string $locale): ?Response
    {
        $rest = $this->restAfterHub('tours_hub', $segments, $locale);
        if ($rest === null || count($rest) > 2) {
            return null;
        }

        if ($rest === []) {
            return app(TourController::class)->hub();
        }

        $data = app(ViewDataService::class);
        if (count($rest) === 1) {
            if ($category = $data->tourCategory('', $rest[0])) {
                return $this->redirectToStored($category['slugFull'] ?? null, $locale)
                    ?? app(TourController::class)->category('', $rest[0]);
            }
            $country = $data->country($rest[0]);

            return $this->redirectToStored($country['slugFull'] ?? null, $locale)
                ?? app(TourController::class)->index($rest[0]);
        }

        // Ưu tiên chủ đề tour nếu slug khớp TourCategory; không thì package detail.
        [$countrySlug, $leaf] = $rest;
        $category = $data->tourCategory($countrySlug, $leaf);
        if ($category) {
            return $this->redirectToStored($category['slugFull'] ?? null, $locale)
                ?? app(TourController::class)->category($countrySlug, $leaf);
        }

        $tour = $data->tour($leaf);

        return $this->redirectToStored($tour['slugFull'] ?? null, $locale)
            ?? app(TourController::class)->show($countrySlug, $leaf);
    }

    /**
     * Soft-route listing cruise khi locale chưa có SEO row.
     *
     * @param  list<string>  $segments
     */
    protected function dispatchCruisePathFallback(array $segments, string $locale): ?Response
    {
        $rest = $this->restAfterHub('cruises_hub', $segments, $locale);
        if ($rest === null || count($rest) > 2) {
            return null;
        }

        if ($rest === []) {
            return app(CruiseController::class)->hub();
        }

        $data = app(ViewDataService::class);
        if (count($rest) === 1) {
            $type = $data->cruiseType($rest[0]);

            return $this->redirectToStored($type['slugFull'] ?? null, $locale)
                ?? app(CruiseController::class)->index($rest[0]);
        }

        $cruise = $data->cruise($rest[1]);

        return $this->redirectToStored($cruise['slugFull'] ?? null, $locale)
            ?? app(CruiseController::class)->show($rest[0], $rest[1]);
    }

    /**
     * Soft-route dịch vụ (train/flight/stay/experience/other) khi slug_full chưa khớp SEO row.
     *
     * @param  list<string>  $segments
     */
    protected function dispatchServicePathFallback(array $segments, string $locale): ?Response
    {
        $data = app(ViewDataService::class);

        foreach (config('services_catalog.hub_to_cluster', []) as $hubType => $cluster) {
            $rest = $this->restAfterHub($hubType, $segments, $locale);
            if ($rest === null || count($rest) > 2) {
                continue;
            }

            if ($rest === []) {
                return app(ServiceController::class)->hub($cluster);
            }

            if (count($rest) === 1) {
                $cat = $data->serviceCategory($cluster, $rest[0]);
                if ($cat) {
                    return $this->redirectToStored($cat['slugFull'] ?? null, $locale)
                        ?? app(ServiceController::class)->index($cluster, $rest[0]);
                }
                $service = $data->service($rest[0], $cluster);

                return $service ? $this->redirectToStored($service['slugFull'] ?? null, $locale) : null;
            }

            [$middle, $leaf] = $rest;
            $service = $data->service($leaf, $cluster);
            if (! $service) {
                continue;
            }

            if ($redirect = $this->redirectToStored($service['slugFull'] ?? null, $locale)) {
                return $redirect;
            }

            $expectedCategory = (string) ($service['categorySlug'] ?? '');
            if ($expectedCategory !== '' && $expectedCategory !== $middle) {
                continue;
            }

            return app(ServiceController::class)->show($cluster, $middle, $leaf);
        }

        return null;
    }

    /**
     * Soft-route cẩm nang khi chưa có seo_entry (vd /cam-nang-du-lich/viet-nam)
     * hoặc URL lệch segment giữa (category vs country) nhưng đúng slug bài.
     *
     * @param  list<string>  $segments
     */
    protected function dispatchGuidePathFallback(array $segments, string $locale): ?Response
    {
        $rest = $this->restAfterHub('guide_hub', $segments, $locale);
        if ($rest === null || count($rest) > 2) {
            return null;
        }

        if ($rest === []) {
            return app(GuideController::class)->index();
        }

        $data = app(ViewDataService::class);
        if (count($rest) === 1) {
            $category = $data->blogCategoryBySlug($rest[0]);

            // /hub/{country|blog_category-slug} — GuideController tự resolve
            return $this->redirectToStored($category['slugFull'] ?? null, $locale)
                ?? app(GuideController::class)->country($rest[0]);
        }

        [$middle, $articleSlug] = $rest;
        $article = $data->article($articleSlug);
        if (! $article) {
            return null;
        }

        return $this->redirectToStored($article['slugFull'] ?? null, $locale)
            ?? app(GuideController::class)->show($middle, $articleSlug);
    }

    protected function dispatchTourCategory(SeoEntry $entry, mixed $ref, string $locale, ?string $fallbackSlug): Response
    {
        $category = $ref instanceof TourCategory ? $ref : null;
        $categorySlug = $fallbackSlug
            ?: $category?->translation($locale)?->slug
            ?: abort(404);

        $country = $category?->country;
        $countrySlug = (string) ($country?->seoEntry?->translation($locale)?->slug
            ?? $country?->translation($locale)?->slug
            ?? '');

        return app(TourController::class)->category($countrySlug, $categorySlug);
    }

    protected function dispatchPackageTour(SeoEntry $entry, mixed $ref, string $locale, ?string $packageSlug): Response
    {
        $package = $ref instanceof Package ? $ref : null;
        $packageSlug = $packageSlug
            ?: $package?->translation($locale)?->slug
            ?: abort(404);

        $country = $package?->country;
        $countrySlug = (string) ($country?->seoEntry?->translation($locale)?->slug
            ?? $country?->translation($locale)?->slug
            ?? '');

        return app(TourController::class)->show($countrySlug, $packageSlug);
    }

    protected function dispatchPackageCruise(SeoEntry $entry, mixed $ref, string $locale, ?string $packageSlug): Response
    {
        $package = $ref instanceof Package ? $ref : null;
        $packageSlug = $packageSlug
            ?: $package?->translation($locale)?->slug
            ?: abort(404);

        return app(CruiseController::class)->show((string) ($package?->cruiseType?->slug ?? ''), $packageSlug);
    }

    protected function dispatchArticle(SeoEntry $entry, mixed $ref, string $locale, ?string $articleSlug): Response
    {
        $article = $ref instanceof Article ? $ref : null;
        $articleSlug = $articleSlug
            ?: $article?->translation($locale)?->slug
            ?: abort(404);

        $parentCatSlug = (string) ($article?->blogCategory?->translation($locale)?->slug
            ?? $entry->parent?->translation($locale)?->slug
            ?? '');

        return app(GuideController::class)->show($parentCatSlug, $articleSlug);
    }

    protected function dispatchTeamMember(mixed $ref): Response
    {
        if (! $ref instanceof TeamMember) {
            abort(404);
        }

        return app(PageController::class)->teamShow($ref);
    }

    protected function dispatchStaticPage(mixed $ref): Response
    {
        if (! $ref instanceof StaticPage) {
            abort(404);
        }

        $method = match ($ref->template) {
            'about', 've-chung-toi' => 'about',
            'contact', 'lien-he' => 'contact',
            'customize', 'thiet-ke-tour-rieng' => 'customize',
            'team', 'doi-ngu' => 'team',
            'reviews', 'cam-nhan-khach-hang' => 'reviews',
            'gallery', 'thu-vien-khoanh-khac' => 'gallery',
            'videos', 'video-trai-nghiem' => 'videos',
            default => null,
        };

        if ($method === null || ! method_exists(PageController::class, $method)) {
            abort(404);
        }

        return app(PageController::class)->{$method}();
    }

    protected function entitySlug(mixed $ref, string $locale, ?string $fallback): string
    {
        if ($ref instanceof Country || $ref instanceof BlogCategory) {
            return $ref->translation($locale)?->slug
                ?? $fallback
                ?? abort(404);
        }

        return $fallback ?: abort(404);
    }

    protected function cruiseTypeSlug(mixed $ref, ?string $fallback): string
    {
        if ($ref instanceof CruiseType) {
            return $ref->slug ?: ($fallback ?: abort(404));
        }

        return $fallback ?: abort(404);
    }
}
