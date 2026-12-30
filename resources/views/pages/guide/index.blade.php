@extends('layouts.app')

@php
    $hub = view_data()->guideHub();
    $hubTitle = (string) ($hub['title'] ?? 'Cẩm nang du lịch');
    $scope = $category ?? $country ?? null;
    $scopeName = (string) ($scope['name'] ?? '');
    $pageTitle = $scope ? 'Cẩm nang du lịch ' . $scopeName : $hubTitle;
    $pageDescription = $scope
        ? (($scope['seoDescription'] ?? '') ?: 'Tổng hợp kinh nghiệm du lịch ' . $scopeName . ' từ chuyên gia bản địa: nên đi mùa nào, ăn gì, ở đâu và chọn tour nào phù hợp.')
        : (($hub['seoDescription'] ?? '') ?: ($hub['subtitle'] ?? ''));
    $tourCountry = $country['slug'] ?? ($category['countrySlug'] ?? '');
    $tourUrl = hub_enabled('tours_hub')
        ? (($tourCountry !== '' ? live_listing_url(locale_route('tours.index', $tourCountry)) : null) ?? live_listing_url(locale_route('tours.hub')))
        : null;
    $sort = request()->query('sort');
    $sort = in_array($sort, ['views', 'rating'], true) ? $sort : 'newest';
    if ($sort !== 'newest') {
        $articles = collect($articles)->sortByDesc(fn ($a) => (float) ($a[$sort] ?? 0))->values()->all();
    }
@endphp

@section('title', $scope ? seo_page_title($pageTitle . ' — kinh nghiệm, mẹo hay & lịch trình') : (($hub['seoTitle'] ?? '') ?: seo_page_title($pageTitle)))
@section('meta_description', $pageDescription)

@section('content')
    @php $brand = site_brand(); @endphp
    <div class="container-site blog-page-intro">
        <x-layout.breadcrumb :items="array_values(array_filter([
            ['label' => $hubTitle, 'url' => $scope ? locale_route('guide.index') : null],
            $scope ? ['label' => $scopeName] : null,
        ]))" class="breadcrumb--page" />

        <div class="blog-toolbar" x-data @vt-select-change="if ($event.detail?.name === 'sort') { const u = new URL(window.location.href); $event.detail.value === 'newest' ? u.searchParams.delete('sort') : u.searchParams.set('sort', $event.detail.value); window.location.href = u.toString(); }">
            <h1 class="blog-page-title">{{ $pageTitle }}</h1>
            <x-shared.sort-dropdown :selected="$sort" :options="[
                ['value' => 'newest', 'label' => 'Bài mới nhất'],
                ['value' => 'views', 'label' => 'Xem nhiều nhất'],
                ['value' => 'rating', 'label' => 'Đánh giá cao nhất'],
            ]" />
        </div>
        <p class="body-text site-mt max-w-2xl">
            Kinh nghiệm thật từ những chuyến khảo sát của đội ngũ {{ $brand }} — cập nhật liên tục để bạn lên kế hoạch dễ dàng hơn.
        </p>
    </div>

    <div class="container-site blog-layout section-band--sm">
        <div class="min-w-0">
            @if (count($articles))
                <div class="grid site-gap sm:grid-cols-2">
                    @foreach ($articles as $article)
                        <x-blog.card :article="$article" />
                    @endforeach
                </div>
            @else
                <div class="card blog-empty">
                    <x-icon name="compass" class="size-10 text-muted" />
                    <p class="font-semibold">Chưa có bài viết cho chuyên mục này.</p>
                    <a href="{{ locale_route('guide.index') }}" class="btn-outline">Xem tất cả bài viết</a>
                </div>
            @endif

            <x-shared.faq :faqs="$faqs" class="page-follow"
                title="Câu hỏi thường gặp{{ $scopeName !== '' ? ' về du lịch ' . $scopeName : '' }}" />

            <div class="prose-travel blog-seo">
                <p>
                    <strong>{{ $pageTitle }}</strong> của {{ $brand }} được viết bởi chính
                    những chuyên gia thiết kế tour — người đã trực tiếp khảo sát từng điểm đến, ăn từng quán và ngủ thử từng homestay
                    trước khi đưa vào lịch trình. Bạn sẽ tìm thấy câu trả lời cho những câu hỏi quen thuộc: nên đi mùa nào,
                    chi phí bao nhiêu, di chuyển thế nào và {!! $tourUrl ? '<a href="'.e($tourUrl).'">chọn tour nào phù hợp</a>' : 'chọn tour nào phù hợp' !!}.
                </p>
                <p>
                    Nếu cần lời khuyên cho hành trình cụ thể của riêng bạn, đừng ngại <a href="{{ locale_route('customize') }}">gửi yêu cầu tư vấn miễn phí</a> —
                    như một <strong>đại lý du lịch bản địa</strong>, chúng tôi luôn sẵn lòng chia sẻ, kể cả khi bạn chưa đặt tour.
                </p>
            </div>
        </div>

        <x-blog.sidebar :categories="$categories" :content-tags="$contentTags" :keywords="$keywords" :active-category="$category['slug'] ?? null" />
    </div>
@endsection
