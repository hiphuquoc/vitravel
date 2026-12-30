{{--
  Khối featured trang chủ: render sẵn trên server để bot đọc được link nội bộ
  và không cần thêm request AJAX.
--}}
@props([
    'endpoint' => '',
    'params' => [],
    'kind' => 'tour', // tour | cruise | service
    'limit' => 12,
    'skeletonCount' => 4,
    'items' => null,
])

@php
    $kind = match ((string) $kind) {
        'cruise', 'service' => (string) $kind,
        default => 'tour',
    };
    $limit = max(1, min(12, (int) $limit));
    $skeletonCount = max(3, min(6, (int) $skeletonCount));
    $params = is_array($params) ? $params : [];
    $params['limit'] = $params['limit'] ?? $limit;
@endphp

@if (is_array($items))
<div class="home-featured">
    <div class="listing-results home-featured__results">
        <div data-listing-mount="1">
            @include('partials.listing-cards', [
                'items' => array_values($items),
                'kind' => $kind,
                'variant' => 'compact',
                'isAppend' => false,
                'animate' => false,
            ])
        </div>
    </div>
</div>
@else
<div
    class="home-featured"
    x-data="listingGrid(@js([
        'endpoint' => $endpoint,
        'params' => $params,
        'syncUrl' => false,
        'initialLimit' => $limit,
        'eagerLimit' => 0,
        'scrollLimit' => 0,
        'maxScrollAutoLoads' => 0,
        'skeletonCount' => $skeletonCount,
        'cardKind' => $kind,
        'deferUntilVisible' => true,
        'deferRootMargin' => '280px',
    ]))"
>
    <div x-show="error" x-cloak class="listing-error site-mb" x-text="error"></div>
    <div
        class="listing-results home-featured__results"
        x-ref="results"
        :class="loading && 'listing-results--busy'"
        :aria-busy="loading ? 'true' : 'false'"
    >
        <x-tour.listing-skeleton
            :count="$skeletonCount"
            variant="compact"
            :kind="$kind"
            layout="carousel"
        />
    </div>
    <div class="hidden" x-ref="skeletonTpl" aria-hidden="true">
        <x-tour.listing-skeleton
            :count="$skeletonCount"
            variant="compact"
            :kind="$kind"
            layout="carousel"
        />
    </div>
</div>
@endif
