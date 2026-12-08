@php($theme = data_get($page, 'props.auth.user.theme') ?: 'light')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $htmlDir ?? 'ltr' }}" data-theme="{{ $theme }}" @class(['dark' => $theme === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @includeWhen(data_get($page, 'props.tracking'), 'partials.gtm')
        @include('partials.affonso')

        {{-- Resolves the "system" theme before the first paint and follows the
             OS setting while the page is open. Explicit themes are rendered by
             the server; resources/js/preferences.ts keeps both in step. --}}
        <script>
            (function () {
                var root = document.documentElement;
                var media = window.matchMedia('(prefers-color-scheme: dark)');
                var apply = function () {
                    if (root.dataset.theme === 'system') {
                        root.classList.toggle('dark', media.matches);
                    }
                };
                apply();
                media.addEventListener('change', apply);
            })();
        </script>

        {{-- Inline page-paint background. Matches `--background` so the
             first paint doesn't flash before CSS loads. --}}
        <style>
            html {
                background-color: #faf7f1;
                color-scheme: light;
            }

            html.dark {
                background-color: #1d1322;
                color-scheme: dark;
            }
        </style>

        <title data-inertia>{{ data_get($page, 'props.seo.title') ? data_get($page, 'props.seo.title').' · '.config('app.name', 'ai.ther') : config('app.name', 'ai.ther') }}</title>

        @if ($seo = data_get($page, 'props.seo'))
            <meta data-inertia="description" name="description" content="{{ $seo['description'] }}">
            <meta data-inertia="robots" name="robots" content="{{ $seo['robots'] }}">
            <link data-inertia="canonical" rel="canonical" href="{{ $seo['canonical'] }}">
            <link data-inertia="sitemap" rel="sitemap" type="application/xml" href="{{ $seo['sitemap'] }}">
            @foreach ($seo['alternates'] ?? [] as $alt)
                <link data-inertia="alt-{{ $alt['hreflang'] }}" rel="alternate" hreflang="{{ $alt['hreflang'] }}" href="{{ $alt['href'] }}">
            @endforeach
            <meta data-inertia="og:type" property="og:type" content="{{ $seo['og']['type'] }}">
            <meta data-inertia="og:site_name" property="og:site_name" content="{{ $seo['og']['site_name'] }}">
            <meta data-inertia="og:title" property="og:title" content="{{ $seo['og']['title'] }}">
            <meta data-inertia="og:description" property="og:description" content="{{ $seo['og']['description'] }}">
            <meta data-inertia="og:url" property="og:url" content="{{ $seo['og']['url'] }}">
            <meta data-inertia="og:image" property="og:image" content="{{ $seo['og']['image'] }}">
            <meta data-inertia="og:image:width" property="og:image:width" content="{{ $seo['og']['image_width'] }}">
            <meta data-inertia="og:image:height" property="og:image:height" content="{{ $seo['og']['image_height'] }}">
            <meta data-inertia="og:image:type" property="og:image:type" content="{{ $seo['og']['image_type'] }}">
            <meta data-inertia="og:image:alt" property="og:image:alt" content="{{ $seo['og']['image_alt'] }}">
            <meta data-inertia="og:locale" property="og:locale" content="{{ $seo['og']['locale'] }}">
            <meta data-inertia="twitter:card" name="twitter:card" content="{{ $seo['twitter']['card'] }}">
            <meta data-inertia="twitter:title" name="twitter:title" content="{{ $seo['twitter']['title'] }}">
            <meta data-inertia="twitter:description" name="twitter:description" content="{{ $seo['twitter']['description'] }}">
            <meta data-inertia="twitter:image" name="twitter:image" content="{{ $seo['twitter']['image'] }}">
            <script id="marketing-json-ld" type="application/ld+json">{!! json_encode($seo['json_ld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" href="/favicon-192.png" sizes="192x192">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <!-- Fonts: Inter (UI body), Fredoka (headings, logo), Instrument Serif (editorial accent), JetBrains Mono (code/tokens). -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400..700&family=Instrument+Serif:ital@0;1&family=Inter:opsz,wght@14..32,400..700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @includeWhen(data_get($page, 'props.tracking'), 'partials.gtm-noscript')
        @inertia
        @include('partials.helpdesk')
    </body>
</html>
