<!DOCTYPE html>
<html lang="{{ current_locale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seo = page_seo()->build([
            'title' => (string) $__env->yieldContent('title'),
            'meta_description' => (string) $__env->yieldContent('meta_description'),
            'og_image' => (string) $__env->yieldContent('og_image'),
        ]);
        $seo['image'] = \App\Support\Share\ShareCard::publicUrl($seo['image'] ?? null);
        $siteLogoUrl = site_logo_url();
    @endphp
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    @if ($seo['canonical'])
        <link rel="canonical" href="{{ $seo['canonical'] }}">
    @endif
    @foreach ($seo['alternates'] as $hreflang => $href)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
    @endforeach
    <meta property="og:site_name" content="{{ $seo['site_name'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:type" content="{{ $seo['og_type'] }}">
    <meta property="og:locale" content="{{ $seo['og_locale'] }}">
    @if ($seo['canonical'])
        <meta property="og:url" content="{{ $seo['canonical'] }}">
    @endif
    @if ($siteLogoUrl)
        <link rel="icon" href="{{ $siteLogoUrl }}">
        <link rel="apple-touch-icon" href="{{ $siteLogoUrl }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    @if ($seo['twitter_site'])
        <meta name="twitter:site" content="{{ $seo['twitter_site'] }}">
    @endif
    <meta property="og:image" content="{{ $seo['image'] }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:image" content="{{ $seo['image'] }}">
    @if (($seo['og_type'] ?? '') === 'article' && !empty($seo['published']))
        <meta property="article:published_time" content="{{ $seo['published'] }}">
    @endif
    @if (($seo['og_type'] ?? '') === 'article' && !empty($seo['modified']))
        <meta property="article:modified_time" content="{{ $seo['modified'] }}">
    @endif

    @php
        $gcsPublic = rtrim((string) config('services.gcs.public_url', ''), '/');
        $gcsHost = $gcsPublic !== '' ? parse_url($gcsPublic, PHP_URL_HOST) : null;
        if (! $gcsHost && config('media.disk') === 'gcs' && config('services.gcs.bucket')) {
            $gcsHost = 'storage.googleapis.com';
        }
    @endphp
    @if ($gcsHost)
        <link rel="preconnect" href="https://{{ $gcsHost }}" crossorigin>
        <link rel="dns-prefetch" href="https://{{ $gcsHost }}">
    @endif

    {{-- JSON-LD sitewide: Organization (root) + WebSite (root) — tách script để validator/Ctrl+F dễ nhận --}}
    {!! schema_ld(schema()->organization()) !!}
    {!! schema_ld(schema()->website()) !!}
    {!! \App\Support\Schema\JsonLd::script([
        '@@context' => 'https://schema.org',
        '@type' => 'WebPage',
        '@id' => ($seo['canonical'] ?: url()->current()).'#webpage',
        'url' => $seo['canonical'] ?: url()->current(),
        'name' => $seo['title'],
        'description' => $seo['description'],
        'image' => $seo['image'],
        'isPartOf' => ['@id' => site_base_url().'#website'],
        'inLanguage' => current_locale(),
    ]) !!}

    @stack('head')
    {{ Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen">
    <x-layout.header />

    <main>
        @yield('content')
    </main>

    {{-- Form hỏi nhanh lặp lại cuối hầu hết các trang; trang form riêng có thể tắt bằng @section('hide-inquiry') --}}
    @hasSection('hide-inquiry')
    @else
        <x-shared.quick-inquiry />
    @endif

    <x-layout.footer />
    <x-layout.floating-buttons />
    <x-layout.project-switcher />

    @stack('scripts')
</body>

</html>
