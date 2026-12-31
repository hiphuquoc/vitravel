@extends('layouts.app')

@php
    $metaDesc = trim((string) ($service['seoDescription'] ?? ''));
    if ($metaDesc === '') {
        $metaDesc = trim((string) ($service['summary'] ?? ''));
    }
    if ($metaDesc === '') {
        $metaDesc = trim(implode(' — ', array_filter([
            (string) ($service['title'] ?? ''),
            (string) ($service['propertyTypeLabel'] ?? ''),
            (string) ($service['address'] ?? $service['location'] ?? ''),
        ])));
    }
    $metaDesc = \Illuminate\Support\Str::limit(strip_tags($metaDesc), 160, '');
@endphp

@section('title', seo_page_title($service['title']))
@section('meta_description', $metaDesc)

@section('content')
    @if (($cluster ?? '') === 'stay' || ! empty($service['isStay']))
        <x-stay.detail
            :service="$service"
            :hub="$hub"
            :related="$related"
            :breadcrumbs="array_values(array_filter([
                ['label' => $hub['navLabel'] ?? $hub['title'], 'url' => locale_route('services.hub', ['cluster' => $cluster])],
                filled($service['categorySlug'] ?? '') && filled($service['categoryName'] ?? '')
                    ? ['label' => $service['categoryName'], 'url' => locale_route('services.index', ['cluster' => $cluster, 'category' => $service['categorySlug']])]
                    : null,
                ['label' => $service['title']],
            ]))" />
    @else
        <x-service.detail
            :service="$service"
            :hub="$hub"
            :related="$related"
            :breadcrumbs="array_values(array_filter([
                ['label' => $hub['navLabel'] ?? $hub['title'], 'url' => locale_route('services.hub', ['cluster' => $cluster])],
                filled($service['categorySlug'] ?? '') && filled($service['categoryName'] ?? '')
                    ? ['label' => $service['categoryName'], 'url' => locale_route('services.index', ['cluster' => $cluster, 'category' => $service['categorySlug']])]
                    : null,
                ['label' => $service['title']],
            ]))" />
    @endif
    @if (($cluster ?? '') === 'stay' || ! empty($service['isStay']))
        {!! schema_ld(schema()->lodging($service, canonical_url())) !!}
    @else
        {!! schema_ld(schema()->serviceOffer($service, canonical_url())) !!}
    @endif
@endsection
