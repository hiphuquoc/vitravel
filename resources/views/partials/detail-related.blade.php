@props([
    'title' => 'Có thể bạn cũng thích',
    'ariaLabel' => 'Gợi ý liên quan',
    'params' => [],
    'count' => 3,
    'kind' => 'tour', // tour | cruise | service
])

@php
    $count = max(1, min(6, (int) $count));
    $kind = match ((string) $kind) {
        'cruise', 'service' => (string) $kind,
        default => 'tour',
    };
    $params = is_array($params) ? $params : [];
    $params['kind'] = $params['kind'] ?? $kind;
    $relatedItems = view_data()->relatedForDetail($params, (int) ($params['limit'] ?? $count));
@endphp

{{-- Related: SSR để bot đọc được link nội bộ và bỏ request AJAX. --}}
@if ($relatedItems !== [])
<section class="cv-auto container-site section-band--sm detail-related" aria-label="{{ $ariaLabel }}">
    <x-shared.section-heading :title="$title" />
    <div class="listing-results detail-related__results">
        <div data-listing-mount="1">
            @include('partials.listing-cards', [
                'items' => array_values($relatedItems),
                'kind' => $kind,
                'variant' => 'compact',
                'isAppend' => false,
                'animate' => false,
            ])
        </div>
    </div>
</section>
@endif
