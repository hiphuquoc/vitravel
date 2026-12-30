@extends('layouts.app')

@section('title', $chrome['seo_title'] ?? seo_page_title('Đội ngũ của chúng tôi'))
@section('meta_description', $chrome['seo_description'] ?? apply_site_brand('Gặp gỡ đội ngũ chuyên gia bản địa của :brand.'))

@section('content')
    <x-layout.page-header
        :title="$chrome['page_title'] ?? 'Đội ngũ của chúng tôi'"
        :subtitle="$chrome['page_subtitle'] ?? null"
        :breadcrumbs="[
            ['label' => app()->getLocale() === 'vi' ? 'Về chúng tôi' : 'About us', 'url' => locale_route('about')],
            ['label' => $chrome['page_title'] ?? 'Đội ngũ'],
        ]"
        :banner-label="$chrome['banner_label'] ?? null"
        :banner-src="$chrome['banner'] ?? null"
        :banner-srcset="$chrome['banner_srcset'] ?? null"
    />

    <x-shared.team-grid
        :team="$team"
        :show-more="false"
        :section="[
            'eyebrow' => $chrome['eyebrow'] ?? null,
            'title' => $chrome['section_title'] ?? ($chrome['page_title'] ?? null),
            'subtitle' => $chrome['section_subtitle'] ?? null,
        ]"
    />
    @if (! empty($chrome['seo_body']))
        <div class="container-site">
            <div class="prose-travel listing-seo">{!! rich_body_html($chrome['seo_body']) !!}</div>
        </div>
    @endif
@endsection
