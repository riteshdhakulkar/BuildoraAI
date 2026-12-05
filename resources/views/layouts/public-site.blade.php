@props([
    'title' => null,
    'website' => null,
])

@php
    $siteSettings = ($website && is_array($website->site_settings)) ? $website->site_settings : [];
    $resolvedTheme = $website ? \App\Services\Design\ThemeRegistry::resolveForWebsite($website) : null;

    $pageTitle = $siteSettings['seo_meta_title']
        ?? $siteSettings['website_title']
        ?? $title
        ?? 'Buildora AI Website';

    $metaDescription = $siteSettings['seo_description']
        ?? ($website?->tagline ?: $website?->description);

    $faviconUrl = null;
    if ($website && ! empty($siteSettings['favicon_source_id'])) {
        $favSource = $website->sources->firstWhere('id', (int) $siteSettings['favicon_source_id']);
        $faviconUrl = $favSource?->publicFileUrl();
    }

    $ogImageUrl = null;
    if ($website && ! empty($siteSettings['og_image_source_id'])) {
        $ogSource = $website->sources->firstWhere('id', (int) $siteSettings['og_image_source_id']);
        $ogImageUrl = $ogSource?->publicFileUrl();
    }

    $fontsToLoad = array_unique(array_filter([
        $resolvedTheme['heading_font'] ?? 'Plus Jakarta Sans',
        $resolvedTheme['body_font'] ?? 'Inter',
    ]));

    $bunnyFamilies = collect($fontsToLoad)
        ->map(fn ($f) => strtolower(str_replace(' ', '-', $f)).':400,500,600,700,800')
        ->implode('|');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $pageTitle }}</title>

        @if (filled($metaDescription))
            <meta name="description" content="{{ $metaDescription }}">
            <meta property="og:description" content="{{ $metaDescription }}">
        @endif

        <meta property="og:title" content="{{ $pageTitle }}">
        @if ($ogImageUrl)
            <meta property="og:image" content="{{ $ogImageUrl }}">
        @endif

        @if ($faviconUrl)
            <link rel="icon" href="{{ $faviconUrl }}">
        @endif

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family={{ $bunnyFamilies }}&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-slate-900 antialiased">
        {{ $slot }}
    </body>
</html>
