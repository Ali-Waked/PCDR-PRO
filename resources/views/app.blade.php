@php
    $seoLocale = \App\Support\Locale::sanitize(request()->route('locale')) ?: app()->getLocale();
    $siteIdentity = app(\App\Services\SiteSettings::class)->publicIdentity($seoLocale);
    $seoPath = ltrim(preg_replace('#^/(ar|en)(?=/|$)#', '', '/'.ltrim(request()->path(), '/')) ?? '', '/');
    $seoSuffix = $seoPath ? '/'.$seoPath : '';
    $isHome = $seoPath === '';
    $seoTitle = $isHome
        ? $siteIdentity['shortName'].' | '.$siteIdentity['name']
        : $siteIdentity['name'].' | '.$siteIdentity['shortName'];
    $seoDescription = (string) $siteIdentity['description'];

    // Build localized links from the matched route and its parameters so the
    // same page is addressed in every locale, including model-bound routes.
    $seoRoute = request()->route();
    $seoRouteName = $seoRoute?->getName();
    $seoRouteParameters = $seoRoute?->parameters() ?? [];
    $seoRouteName = $seoRouteName === 'root' ? 'public.home' : $seoRouteName;
    $supportedLocales = (array) config('locales.supported', config('website.locales', ['ar', 'en']));
    $alternateUrls = [];

    foreach ($supportedLocales as $alternateLocale) {
        $alternateLocale = strtolower((string) $alternateLocale);
        $generated = null;

        if ($seoRouteName && \Illuminate\Support\Facades\Route::has($seoRouteName)) {
            try {
                $generated = route($seoRouteName, array_replace($seoRouteParameters, ['locale' => $alternateLocale]), false);
            } catch (\Throwable) {
                $generated = null;
            }
        }

        $alternateUrls[$alternateLocale] = url($generated ?? '/'.$alternateLocale.$seoSuffix);
    }

    $canonicalUrl = $alternateUrls[$seoLocale] ?? reset($alternateUrls);
    $defaultLocale = strtolower((string) config('locales.default', config('website.default_locale', 'ar')));

    if (! array_key_exists($defaultLocale, $alternateUrls)) {
        $defaultLocale = array_key_first($alternateUrls) ?? $seoLocale;
    }
@endphp
@php
    $iconV = trim((string) @file_get_contents(public_path('icons-version.txt'))) ?: '1';
    $bootLoginIntro = request()->routeIs('login.show');
    $bootIntroLogo = $siteIdentity['logo'] ?: '/assets/pcdr-homepage/logo/pcdr-logo-animated.svg';
    $cssSafeLogo = str_replace(['\'', '"', '\\', ')', "\n", "\r"], ['%27', '%22', '%5C', '%29', '', ''], (string) $bootIntroLogo);
    $bootIntroBackground = "url({$cssSafeLogo}), url(/assets/pcdr-homepage/logo/pcdr-logo.png)";
    $fontStylesheet = 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap';
    $themeCookie = request()->cookie('theme');
    $serverTheme = in_array($themeCookie, ['light', 'dark'], true) ? $themeCookie : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction(app()->getLocale()) }}" data-locale="{{ app()->getLocale() }}" @if($serverTheme) data-theme="{{ $serverTheme }}" data-theme-preference="{{ $serverTheme }}" class="{{ $serverTheme }}" style="color-scheme: {{ $serverTheme }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="{{ $serverTheme ?: 'light dark' }}">
        <meta name="theme-color" content="{{ $serverTheme === 'dark' ? '#111827' : '#3E5172' }}">
        <script>
            (function () {
                var root = document.documentElement;
                var stored = null;
                try {
                    stored = localStorage.getItem('theme');
                    if (stored !== 'light' && stored !== 'dark') {
                        var legacy = localStorage.getItem('pcdr-theme') || localStorage.getItem('pcdr-theme-preference');
                        if (legacy === 'light' || legacy === 'dark') stored = legacy;
                    }
                } catch (e) {}
                if (stored !== 'light' && stored !== 'dark') {
                    var m = document.cookie.match(/(?:^|; )theme=(dark|light)(?:;|$)/);
                    stored = m ? m[1] : null;
                }
                var resolved = (stored === 'light' || stored === 'dark')
                    ? stored
                    : ((window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light');
                root.setAttribute('data-theme', resolved);
                root.setAttribute('data-theme-preference', (stored === 'light' || stored === 'dark') ? stored : 'system');
                root.classList.toggle('dark', resolved === 'dark');
                root.classList.toggle('light', resolved === 'light');
                root.style.colorScheme = resolved;
            })();
        </script>
        <link rel="icon" href="/favicon.ico?v={{ $iconV }}" sizes="48x48">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v={{ $iconV }}">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png?v={{ $iconV }}">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v={{ $iconV }}">
        <link rel="manifest" href="/site.webmanifest?v={{ $iconV }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" as="style" href="{{ $fontStylesheet }}">
        <link rel="stylesheet" href="{{ $fontStylesheet }}" media="print" onload="this.media='all'">
        <noscript><link rel="stylesheet" href="{{ $fontStylesheet }}"></noscript>
        @if ($bootLoginIntro)
            <link rel="preload" as="image" href="{{ $bootIntroLogo }}" fetchpriority="high">
            <style>
                .pcdr-boot-intro{position:fixed;inset:0;z-index:1599;box-sizing:border-box;display:grid;place-items:center;padding:max(18px,env(safe-area-inset-top,0px)) max(18px,env(safe-area-inset-right,0px)) max(18px,env(safe-area-inset-bottom,0px)) max(18px,env(safe-area-inset-left,0px));background:#3E5172;overflow:hidden;animation:pcdr-boot-out 500ms cubic-bezier(.2,0,0,1) 2400ms both}
                .pcdr-boot-intro__disc{box-sizing:border-box;display:grid;place-items:center;inline-size:clamp(120px,26vmin,210px);aspect-ratio:1 / 1;padding:8px;border-radius:50%;background:#fff;box-shadow:0 18px 44px rgba(24,34,50,.24),0 0 0 1px rgba(218,195,163,.68)}
                .pcdr-boot-intro__mark{inline-size:100%;block-size:100%;background-image:{{ $bootIntroBackground }};background-position:center;background-repeat:no-repeat;background-size:contain;animation:pcdr-boot-mark 760ms cubic-bezier(0,0,.2,1) 160ms both}
                @keyframes pcdr-boot-mark{from{opacity:0;transform:scale(.97)}to{opacity:1;transform:scale(1)}}
                @keyframes pcdr-boot-out{from{opacity:1;visibility:visible}to{opacity:0;visibility:hidden}}
                @media(prefers-reduced-motion:reduce){.pcdr-boot-intro{display:none}.pcdr-boot-intro__mark{animation:none}}
            </style>
        @endif
        <title inertia>{{ $seoTitle }}</title>
        <meta name="description" inertia content="{{ $seoDescription }}">
        <link rel="canonical" inertia href="{{ $canonicalUrl }}">
        @foreach ($alternateUrls as $alternateLocale => $alternateUrl)
            <link rel="alternate" inertia hreflang="{{ $alternateLocale }}" href="{{ $alternateUrl }}">
        @endforeach
        <link rel="alternate" inertia hreflang="x-default" href="{{ $alternateUrls[$defaultLocale] }}">
        <meta property="og:type" inertia content="website">
        <meta property="og:site_name" inertia content="{{ $siteIdentity['seoTitle'] }}">
        <meta property="og:locale" inertia content="{{ $seoLocale }}">
        <meta property="og:title" inertia content="{{ $seoTitle }}">
        <meta property="og:description" inertia content="{{ $seoDescription }}">
        @if ($siteIdentity['ogImage'])
            <meta property="og:image" inertia content="{{ $siteIdentity['ogImage'] }}">
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script type="application/ld+json">
            {!! json_encode([
                '@' . 'context' => 'https://schema.org',
                '@' . 'type' => 'Organization',
                'name' => $siteIdentity['name'],
                'alternateName' => $siteIdentity['shortName'],
                'url' => $canonicalUrl,
                'description' => $seoDescription,
                'inLanguage' => config('website.locales'),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}
        </script>
        @inertiaHead
    </head>
    <body class="min-h-screen bg-surface text-ink antialiased">
        @if ($bootLoginIntro)
            <div id="pcdr-boot-intro" class="pcdr-boot-intro" data-pcdr-boot-intro aria-hidden="true">
                <span class="pcdr-boot-intro__disc">
                    <span class="pcdr-boot-intro__mark"></span>
                </span>
            </div>
        @endif
        @inertia
        <x-complaints-fab />
        <x-devtools />
    </body>
</html>
