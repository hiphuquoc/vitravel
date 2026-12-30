<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Chrome chuẩn cho mọi trang listing (hub / country / chủ đề tour / cruise type / service category).
 * Dùng chung public Blade + chuẩn bị payload AI.
 *
 * @phpstan-type ListingChrome array{
 *   kind: string,
 *   title: string,
 *   subtitle: string,
 *   seoBody: string,
 *   seoTitle: string,
 *   seoDescription: string,
 *   banner: ?string,
 *   bannerSrcset: ?string,
 *   breadcrumbs: list<array{label: string, url?: string|null}>,
 *   unitLabel: string,
 *   endpoint: string,
 *   endpointParams: array<string, mixed>,
 *   filterDefaults: array<string, mixed>,
 *   showCountryFilter: bool,
 *   showTypeFilter: bool,
 *   showCategoryFilter: bool,
 *   showDurationFilter: bool,
 *   showStyleFilter: bool,
 *   showPropertyTypeFilter: bool,
 *   showPriceRangeFilter: bool,
 *   showAmenityFilter: bool,
 *   showStarFilter: bool,
 *   countries: list<array<string, mixed>>,
 *   types: list<array<string, mixed>>,
 *   categories: list<array<string, mixed>>,
 *   categoryLegend: string,
 *   propertyTypes: list<array<string, mixed>>,
 *   priceRanges: array<string, mixed>,
 *   amenities: array<string, mixed>,
 *   stars: array<string, mixed>,
 *   durations: array<string, mixed>,
 *   styles: array<string, mixed>,
 *   faqs: list<array{q: string, a: string}>,
 *   faqTitle: string,
 *   schemaItems: list<array{name: string, url: string}>,
 *   schemaName: string,
 *   ratingMeta: ?string,
 *   skeletonCount: int,
 *   perPage: int,
 *   syncUrl: bool,
 *   cardKind: string,
 *   seedHtml: string,
 *   seedCount: ?int,
 *   seedCursor: ?string,
 *   seedHasMore: bool
 * }
 */
final class ListingChrome
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return ListingChrome
     */
    public static function make(array $overrides = []): array
    {
        $base = [
            'kind' => 'listing',
            'title' => '',
            'subtitle' => '',
            'seoBody' => '',
            'seoTitle' => '',
            'seoDescription' => '',
            'banner' => null,
            'bannerSrcset' => null,
            'breadcrumbs' => [],
            'unitLabel' => 'tour',
            'endpoint' => '',
            'endpointParams' => [],
            'filterDefaults' => [],
            'showCountryFilter' => false,
            'showTypeFilter' => false,
            'showCategoryFilter' => false,
            'showDurationFilter' => true,
            'showStyleFilter' => true,
            'showPropertyTypeFilter' => false,
            'showPriceRangeFilter' => false,
            'showAmenityFilter' => false,
            'showStarFilter' => false,
            'countries' => [],
            'types' => [],
            'categories' => [],
            'categoryLegend' => 'Danh mục',
            'propertyTypes' => [],
            'priceRanges' => [],
            'amenities' => [],
            'stars' => [],
            'durations' => [],
            'styles' => [],
            'faqs' => [],
            'faqTitle' => 'Câu hỏi thường gặp',
            'schemaItems' => [],
            'schemaName' => '',
            'ratingMeta' => null,
            'skeletonCount' => 5,
            'perPage' => 5,
            'syncUrl' => true,
            'cardKind' => 'tour',
            'seedHtml' => '',
            'seedCount' => null,
            'seedCursor' => null,
            'seedHasMore' => false,
        ];

        $listing = array_merge($base, $overrides);
        page_seo()->image(is_string($listing['banner']) ? $listing['banner'] : null);

        return $listing;
    }

    /** Các query param mà trang listing đọc khi render. */
    public const QUERY_KEYS = ['sort', 'min_price', 'max_price', 'duration', 'style', 'country', 'type', 'category', 'property_type', 'price_range', 'amenity', 'star', 'destination'];

    /**
     * Bộ lọc ban đầu lấy từ query string (link chia sẻ, form tìm tour ở hero).
     *
     * @param  array<string, mixed>  $listing
     * @return array<string, list<string>>
     */
    public static function initialFilters(array $listing): array
    {
        $allowed = [
            'duration' => array_keys((array) $listing['durations']),
            'style' => array_keys((array) $listing['styles']),
            'country' => array_column((array) $listing['countries'], 'slug'),
            'type' => array_column((array) $listing['types'], 'slug'),
            'category' => array_column((array) $listing['categories'], 'slug'),
            'property_type' => array_column((array) $listing['propertyTypes'], 'slug'),
            'price_range' => array_keys((array) $listing['priceRanges']),
            'amenity' => array_keys((array) $listing['amenities']),
            'star' => array_keys((array) $listing['stars']),
        ];

        $out = [];
        foreach ($allowed as $key => $options) {
            $raw = request()->query($key);
            if ($raw === null || $options === []) {
                continue;
            }
            $options = array_map('strval', $options);
            $locked = array_map('strval', (array) ($listing['filterDefaults'][$key] ?? []));
            $values = array_values(array_unique(array_filter(
                array_map('strval', array_filter((array) $raw, 'is_scalar')),
                static fn (string $v): bool => in_array($v, $options, true) && ! in_array($v, $locked, true),
            )));
            if ($values !== []) {
                $out[$key] = $values;
            }
        }

        return $out;
    }
}
