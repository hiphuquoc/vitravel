@extends('layouts.app')

@section('title', seo_home_title())
@section('meta_description', filled(seo_home_slide()?->description) ? seo_home_slide()->description : seo_default_description())

@section('content')
    @php
        /** @var array<string, array<string, mixed>> $homeSections */
        $homeSections = view_data()->homeSections();
        $homeSec = static function (string $key) use ($homeSections): array {
            return $homeSections[$key] ?? view_data()->homeSection($key);
        };
    @endphp

    <x-home.hero-slider :slides="$slides" :pills="$pills" :countries="$countries" />

    {{-- ── 4 USP ── --}}
    <section class="container-site section-band" aria-label="Cam kết dịch vụ">
        <x-shared.usp-badges />
    </section>

    {{-- ── Giới thiệu công ty ── --}}
    @php $companyIntro = $homeSec('company_intro'); @endphp
    @unless ($companyIntro['hidden'] ?? false)
        <x-shared.company-intro :section="$companyIntro" />
    @endunless

    {{-- ── Tour nổi bật ── --}}
    @php
        $featuredSection = $homeSec('featured_tours');
        $featuredTours = ($featuredSection['hidden'] ?? false) ? [] : view_data()->featuredTours(12);
    @endphp
    @if ($featuredTours !== [])
        <section class="cv-auto section-band" aria-label="{{ $featuredSection['title'] ?? 'Tour được yêu cầu nhiều nhất' }}">
            <div class="container-site">
                <x-shared.section-heading
                    :eyebrow="$featuredSection['eyebrow'] ?? null"
                    :title="$featuredSection['title'] ?? ''"
                    :subtitle="$featuredSection['subtitle'] ?? null"
                />
                @include('partials.home-featured', [
                    'items' => $featuredTours,
                    'kind' => 'tour',
                ])
            </div>
        </section>
    @endif

    {{-- ── Du thuyền nổi bật ── --}}
    @php
        $cruisesSection = $homeSec('featured_cruises');
        $featuredCruises = ($cruisesSection['hidden'] ?? false) ? [] : view_data()->featuredCruises(12);
    @endphp
    @if ($featuredCruises !== [])
        <section class="cv-auto section-band" aria-label="{{ $cruisesSection['title'] ?? 'Du thuyền nổi bật' }}">
            <div class="container-site">
                <x-shared.section-heading
                    :eyebrow="$cruisesSection['eyebrow'] ?? null"
                    :title="$cruisesSection['title'] ?? ''"
                    :subtitle="$cruisesSection['subtitle'] ?? null"
                />
                @include('partials.home-featured', [
                    'items' => $featuredCruises,
                    'kind' => 'cruise',
                ])
            </div>
        </section>
    @endif

    {{-- ── Vé tàu cao tốc / phà nổi bật ── --}}
    @php
        $trainsSection = $homeSec('featured_trains');
        $featuredTransport = ($trainsSection['hidden'] ?? false) ? [] : view_data()->featuredServices(view_data()->featuredTransportCluster(), 12);
    @endphp
    @if ($featuredTransport !== [])
        <section class="cv-auto section-band" aria-label="{{ $trainsSection['title'] ?? 'Vé tàu cao tốc' }}">
            <div class="container-site">
                <x-shared.section-heading
                    :eyebrow="$trainsSection['eyebrow'] ?? null"
                    :title="$trainsSection['title'] ?? ''"
                    :subtitle="$trainsSection['subtitle'] ?? null"
                />
                @include('partials.home-featured', [
                    'items' => $featuredTransport,
                    'kind' => 'service',
                ])
            </div>
        </section>
    @endif

    {{-- ── Dịch vụ bổ trợ: card curated hoặc hub links ── --}}
    @php
        $supportSection = $homeSec('support_services');
        $featuredSupport = ($supportSection['hidden'] ?? false) ? [] : view_data()->featuredSupportServices(12);
        $hasSupportFeatured = $featuredSupport !== [];
        $homeSoloClusters = collect(view_data()->serviceClusters())
            ->filter(fn ($c) => in_array($c['code'] ?? '', ['stay', 'experience', 'other'], true)
                && ! in_array($c['hub_key'] ?? '', \App\Services\PageSeo::emptyHubs(), true))
            ->values()
            ->all();
        $soloBlurbs = [
            'stay' => 'Resort và khách sạn chọn lọc theo điểm đến.',
            'experience' => 'Vé công viên, cáp treo và hoạt động trong ngày.',
            'other' => 'Thuê xe, spa và hướng dẫn viên riêng.',
        ];
    @endphp
    @unless ($supportSection['hidden'] ?? false)
        @if ($hasSupportFeatured)
            <section class="cv-auto section-band" aria-label="{{ $supportSection['title'] ?? 'Dịch vụ bổ trợ' }}">
                <div class="container-site">
                    <x-shared.section-heading
                        :eyebrow="$supportSection['eyebrow'] ?? null"
                        :title="$supportSection['title'] ?? ''"
                        :subtitle="$supportSection['subtitle'] ?? null"
                    />
                    @include('partials.home-featured', [
                        'items' => $featuredSupport,
                        'kind' => 'service',
                    ])
                </div>
            </section>
        @elseif (count($homeSoloClusters) > 0)
            <section class="container-site section-band" aria-label="{{ $supportSection['title'] ?? 'Dịch vụ bổ trợ' }}">
                <x-shared.section-heading
                    :eyebrow="$supportSection['eyebrow'] ?? null"
                    :title="$supportSection['title'] ?? ''"
                    :subtitle="$supportSection['subtitle'] ?? null"
                />
                <div class="home-svc-solo">
                    @foreach ($homeSoloClusters as $sc)
                        @php $code = $sc['code'] ?? ''; @endphp
                        <a href="{{ locale_route('services.hub', ['cluster' => $code]) }}" class="home-svc-solo__link">
                            <span class="home-svc-solo__icon" aria-hidden="true">
                                <x-icon :name="$sc['icon'] ?? 'sparkles'" class="home-svc-solo__glyph" />
                            </span>
                            <span class="home-svc-solo__text">
                                <span class="item-title home-svc-solo__label">{{ $sc['label'] ?? $sc['nav_label'] }}</span>
                                <span class="body-text home-svc-solo__desc">{{ $soloBlurbs[$code] ?? '' }}</span>
                            </span>
                            <x-icon name="chevron-right" class="home-svc-solo__chevron" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endunless

    {{-- ── Điểm đến yêu thích ── --}}
    @php $destinationsSection = $homeSec('destinations'); @endphp
    @unless (($destinationsSection['hidden'] ?? false) || ! hub_enabled('tours_hub'))
        <x-home.destinations :countries="$countries" :section="$destinationsSection" />
    @endunless

    {{-- ── Video trải nghiệm ── --}}
    @php $videosSection = $homeSec('videos'); @endphp
    @unless ($videosSection['hidden'] ?? false)
        <x-shared.video-showcase :section="$videosSection" :home-only="true" :limit="12" />
    @endunless

    {{-- ── Đội ngũ → đánh giá nền tảng → khách hàng kể lại ── --}}
    @php
        $teamSection = $homeSec('team');
        $reviewPlatformsSection = $homeSec('review_platforms');
        $testimonialsSection = $homeSec('testimonials');
    @endphp
    @unless (($teamSection['hidden'] ?? false) || ! hub_enabled('team_hub'))
        <x-shared.team-grid :team="view_data()->teamForHome()" :section="$teamSection" />
    @endunless
    @unless ($reviewPlatformsSection['hidden'] ?? false)
        <x-shared.review-platforms :section="$reviewPlatformsSection" />
    @endunless
    @unless ($testimonialsSection['hidden'] ?? false)
        <x-shared.testimonial-carousel :section="$testimonialsSection" :limit="12" />
    @endunless
@endsection
