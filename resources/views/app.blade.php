@php($theme = data_get($page, 'props.auth.user.theme', 'light'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $htmlDir ?? 'ltr' }}" data-theme="{{ $theme }}" @class(['dark' => $theme === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('partials.gtm')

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
            }
        </style>

        <link rel="icon" type="image/png" href="/favicon-gradient-20261007.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <!-- Fonts: Inter for product UI, Fredoka for playful product moments, Instrument Serif for marketing. -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400..700&family=Instrument+Serif:ital@0;1&family=Inter:opsz,wght@14..32,400..700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @include('partials.gtm-noscript')
        @inertia

        <div
            id="analytics-consent"
            data-gtm-id="{{ config('services.gtm.id') }}"
            hidden
            style="position: fixed; right: 1rem; bottom: 1rem; z-index: 30; max-width: 28rem; padding: 1rem; border: 2px solid #3a2444; background: #faf7f1; color: #3a2444; box-shadow: 4px 4px 0 #3a2444;"
        >
            <p style="margin: 0 0 .75rem; font-size: .875rem; line-height: 1.4;">
                Usamos cookies de análise opcionais para entender o uso do ai.ther. Você pode aceitar ou recusar.
                <a href="{{ route('legal.cookies') }}" style="text-decoration: underline;">Saiba mais</a>.
            </p>
            <div style="display: flex; gap: .5rem;">
                <button type="button" data-analytics-consent="granted" style="cursor: pointer; border: 2px solid #3a2444; background: #c4276b; color: #fff; padding: .5rem .75rem; font-weight: 700;">
                    Aceitar
                </button>
                <button type="button" data-analytics-consent="denied" style="cursor: pointer; border: 2px solid #3a2444; background: transparent; color: #3a2444; padding: .5rem .75rem; font-weight: 700;">
                    Recusar
                </button>
            </div>
        </div>

        <script>
            (() => {
                const key = 'analytics_consent';
                const banner = document.getElementById('analytics-consent');
                let consent = null;

                const cookieConsent = document.cookie
                    .split('; ')
                    .find((cookie) => cookie.startsWith(`${key}=`))
                    ?.split('=')[1];

                consent = cookieConsent || null;

                try {
                    consent = consent || localStorage.getItem(key);
                } catch {
                    // Cookies still preserve the choice when storage is blocked.
                }

                if (!consent && banner) {
                    banner.hidden = false;
                }

                document.querySelectorAll('[data-analytics-consent]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const value = button.dataset.analyticsConsent;
                        try {
                            localStorage.setItem(key, value);
                        } catch {
                            // The cookie still preserves the choice when storage is blocked.
                        }
                        document.cookie = `${key}=${value}; Path=/; Max-Age=31536000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
                        banner.hidden = true;

                        if (value === 'granted') {
                            const gtmId = banner.dataset.gtmId;

                            if (gtmId) {
                                window.dataLayer = window.dataLayer || [];
                                window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
                                const script = document.createElement('script');
                                script.async = true;
                                script.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(gtmId)}`;
                                document.head.appendChild(script);
                            }

                            window.dispatchEvent(new Event('analytics-consent-granted'));
                        }
                    });
                });
            })();
        </script>
    </body>
</html>
