<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersWithHtmlCache;
use App\Support\ListingChrome;
use App\Support\ListingSeed;
use App\Services\ViewDataService;

class TourController extends Controller
{
    use RendersWithHtmlCache;

    public function __construct(protected ViewDataService $data) {}

    public function hub()
    {
        // Form tìm tour nhanh ở hero trang chủ.
        $destination = request()->query('destination');
        if (is_string($destination) && $destination !== '' && ($country = $this->data->country($destination))) {
            $duration = request()->query('duration');
            $target = seo_link($country, 'tours.index', $country['slug']);
            if (is_string($duration) && array_key_exists($duration, $this->data->durationBuckets())) {
                $target .= '?'.http_build_query(['duration' => [$duration]]);
            }

            return redirect($target);
        }

        return $this->cachedHtmlResponse(function () {
            $hub = $this->data->toursHub();
            $tours = $this->data->tours();
            $countries = $this->data->countries();
            $styles = $this->data->travelStyles();
            $durations = $this->data->durationBuckets();

            $listing = ListingChrome::make(array_merge([
                'kind' => 'tours_hub',
                'title' => $hub['title'] ?? 'Tour',
                'subtitle' => $hub['subtitle'] ?? '',
                'seoBody' => $hub['seoBody'] ?? '',
                'seoTitle' => $hub['seoTitle'] ?? '',
                'seoDescription' => $hub['seoDescription'] ?? '',
                'banner' => $hub['listingBanner'] ?? null,
                'bannerSrcset' => $hub['listingBannerSrcset'] ?? null,
                'breadcrumbs' => [['label' => $hub['title'] ?? 'Tour']],
                'unitLabel' => 'tour',
                'endpoint' => route('api.listings.tours'),
                'filterDefaults' => [],
                'showCountryFilter' => true,
                'countries' => $countries,
                'durations' => $durations,
                'styles' => $styles,
                'faqs' => $this->data->listingFaqs(),
                'faqTitle' => 'Câu hỏi thường gặp về tour trọn gói',
                'schemaItems' => $this->schemaItems($tours),
                'schemaName' => seo_page_title('Tour trọn gói'),
                'ratingMeta' => 'Đánh giá từ khách hàng đã đi tour với '.site_brand(),
            ], ListingSeed::fromItems($tours, 'tour', 5)));

            return view('pages.tours.hub', compact('listing'))->render();
        });
    }

    public function index(string $country)
    {
        return $this->cachedHtmlResponse(function () use ($country) {
            $countryData = $this->data->country($country) ?? abort(404);
            $tours = $this->data->toursByCountry($country);
            $countries = $this->data->countries();
            $styles = $this->data->travelStyles();
            $durations = $this->data->durationBuckets();
            $name = (string) ($countryData['name'] ?? '');
            $listingTitle = tour_listing_label($name);

            $listing = ListingChrome::make(array_merge([
                'kind' => 'country',
                'title' => $listingTitle,
                'subtitle' => $countryData['subtitle'] ?? ($countryData['tagline'] ?? ''),
                'seoBody' => $countryData['seoBody'] ?? ($countryData['longForm'] ?? ''),
                'seoTitle' => ($countryData['seoTitle'] ?? '') ?: seo_page_title($listingTitle.' trọn gói'),
                'seoDescription' => ($countryData['seoDescription'] ?? '') ?: 'Danh sách '.$listingTitle.' trọn gói. Nhận báo giá miễn phí trong 24 giờ.',
                'banner' => $countryData['listingBanner'] ?? null,
                'bannerSrcset' => $countryData['listingBannerSrcset'] ?? null,
                'breadcrumbs' => [
                    ['label' => 'Tour', 'url' => locale_route('tours.hub')],
                    ['label' => $listingTitle],
                ],
                'unitLabel' => 'tour',
                'endpoint' => route('api.listings.tours'),
                'filterDefaults' => [
                    'country' => [$countryData['slug']],
                ],
                'showCountryFilter' => true,
                'countries' => $countries,
                'durations' => $durations,
                'styles' => $styles,
                'faqs' => $this->data->listingFaqs(),
                'faqTitle' => 'Câu hỏi thường gặp về '.$listingTitle,
                'schemaItems' => $this->schemaItems($tours),
                'schemaName' => seo_page_title($listingTitle),
                'ratingMeta' => 'Đánh giá từ khách hàng đã đi '.$listingTitle,
            ], ListingSeed::fromItems($tours, 'tour', 5)));

            return view('pages.tours.index', compact('listing'))->render();
        });
    }

    /**
     * Chủ đề / danh mục tour: /tours/{country}/{category}
     */
    public function category(string $country, string $slug)
    {
        return $this->cachedHtmlResponse(function () use ($country, $slug) {
            $category = $this->data->tourCategory($country, $slug) ?? abort(404);
            $tours = $this->data->toursByCategory($country, $slug);
            $countries = $this->data->countries();
            $styles = $this->data->travelStyles();
            $durations = $this->data->durationBuckets();
            $title = tour_listing_label((string) ($category['title'] ?? $category['name'] ?? ''), prefixIfMissing: false);

            $listing = ListingChrome::make(array_merge([
                'kind' => 'tour_category',
                'title' => $title,
                'subtitle' => $category['subtitle'] ?? '',
                'seoBody' => $category['seoBody'] ?? '',
                'seoTitle' => ($category['seoTitle'] ?? '') ?: seo_page_title($title),
                'seoDescription' => ($category['seoDescription'] ?? '') ?: 'Danh sách '.$title.' — nhận báo giá miễn phí trong 24 giờ.',
                'banner' => $category['banner'] ?? null,
                'bannerSrcset' => $category['bannerSrcset'] ?? null,
                'breadcrumbs' => array_values(array_filter([
                    ['label' => 'Tour', 'url' => locale_route('tours.hub')],
                    filled($category['countrySlug'] ?? null) && ($countryUrl = live_listing_url(locale_route('tours.index', ['country' => $category['countrySlug']]))) ? [
                        'label' => tour_listing_label((string) ($category['countryName'] ?? '')),
                        'url' => $countryUrl,
                    ] : null,
                    ['label' => $title],
                ])),
                'unitLabel' => 'tour',
                'endpoint' => route('api.listings.tours'),
                'filterDefaults' => [
                    // Chỉ khóa theo category slug — tour có thể thuộc zone khác hub (chủ đề thời lượng / insight).
                    'category' => [$category['slug'] ?? $slug],
                ],
                'showCountryFilter' => true,
                'countries' => $countries,
                'durations' => $durations,
                'styles' => $styles,
                'faqs' => ($category['faqs'] ?? []) ?: $this->data->listingFaqs(),
                'faqTitle' => 'Câu hỏi thường gặp về '.$title,
                'schemaItems' => $this->schemaItems($tours),
                'schemaName' => seo_page_title($title),
                'ratingMeta' => 'Đánh giá từ khách hàng đã chọn '.$title,
            ], ListingSeed::fromItems($tours, 'tour', 5)));

            return view('pages.tours.category', compact('listing'))->render();
        });
    }

    public function show(string $country, string $slug)
    {
        return $this->cachedHtmlResponse(function () use ($country, $slug) {
            $tour = $this->data->tour($slug);
            if (! $tour || (! page_seo()->entry() && ($tour['countrySlug'] ?? '') !== $country)) {
                abort(404);
            }
            page_seo()->image($tour['imageDetail'] ?? $tour['image'] ?? null);
            page_seo()->type('product');

            return view('pages.tours.show', [
                'tour' => $tour,
            ])->render();
        });
    }

    /** @return list<array{name: string, url: string}> */
    protected function schemaItems(array $tours): array
    {
        return array_map(fn (array $t) => [
            'name' => (string) ($t['title'] ?? ''),
            'url' => seo_link($t, 'tours.show', ['country' => $t['countrySlug'] ?? '', 'slug' => $t['slug'] ?? '']),
        ], array_slice(array_values($tours), 0, 30));
    }
}