@extends('layouts.app')

@section('title', seo_page_title($tour['title']))
@section('meta_description', $tour['highlightsIntro'])

@section('content')
    <x-tour.detail :item="$tour" type="tour"
        :breadcrumbs="array_values(array_filter([
            ['label' => 'Tour', 'url' => locale_route('tours.hub')],
            filled($tour['countrySlug'] ?? '') && ($countryUrl = live_listing_url(locale_route('tours.index', $tour['countrySlug'])))
                ? ['label' => tour_listing_label($tour['country'] ?? ''), 'url' => $countryUrl]
                : null,
            ['label' => $tour['title']],
        ]))" />
@endsection
