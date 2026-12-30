@extends('layouts.app')

@section('title', seo_page_title($cruise['title']))
@section('meta_description', $cruise['highlightsIntro'])

@section('content')
    <x-tour.detail :item="$cruise" type="cruise"
        :breadcrumbs="array_values(array_filter([
            ['label' => 'Du thuyền', 'url' => locale_route('cruises.hub')],
            filled($cruise['typeSlug'] ?? '')
                ? ['label' => $cruise['typeName'] ?? '', 'url' => locale_route('cruises.index', $cruise['typeSlug'])]
                : null,
            ['label' => $cruise['title']],
        ]))" />
@endsection
