<!DOCTYPE html>
<html lang="{{ $landingSeo['language_tag'] }}" dir="{{ $landingSeo['dir'] }}">
<head>
    @include('shared.google-analytics')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- Light/dark follows the theme preset selected in the admin panel. --}}
    <script>
        (function () {
            if ('{{ active_theme()['mode'] }}' === 'dark') document.documentElement.classList.add('dark');
            // Each language has its own page. A returning visitor who chose another language goes from "/" to it.
            try {
                @if($landingLocale === 'en')
                var homes = @json(collect(config('landing_locales.locales'))->except('en')->map(fn ($l) => $l['path']));
                var saved = localStorage.getItem('zabi_lang');
                if (Object.prototype.hasOwnProperty.call(homes, saved)) location.replace(homes[saved] + location.search + location.hash);
                @else
                localStorage.setItem('zabi_lang', @json($landingLocale));
                @endif
            } catch (_) {}
        })();
    </script>

    @php
        $seoTitle   = !empty($s['seo_title'])       ? $s['seo_title']       : (($s['app_name'] ?? 'SalaTime') . ' - ' . ($s['hero_title'] ?? 'Your Complete') . ' ' . ($s['hero_subtitle'] ?? 'Islamic Companion'));
        $seoDesc    = !empty($s['seo_description'])  ? $s['seo_description']  : Str::limit($s['hero_description'] ?? '', 160);
        $ogTitle    = !empty($s['seo_og_title'])     ? $s['seo_og_title']     : $seoTitle;
        $ogDesc     = !empty($s['seo_og_description'])  ? $s['seo_og_description']  : $seoDesc;
        $twTitle    = !empty($s['seo_twitter_title']) ? $s['seo_twitter_title'] : $ogTitle;
        $twDesc     = !empty($s['seo_twitter_description']) ? $s['seo_twitter_description'] : $ogDesc;
        $ogImage    = !empty($s['seo_og_image']) ? asset($s['seo_og_image']) : (!empty($s['web_logo']) ? asset($s['web_logo']) : null);
        $canonical  = $s['seo_canonical_url'] ?? (config('seo.site_url') . '/');
        $playStoreUrl = $s['play_store_url'] ?? config('seo.play_store_url');
        $appStoreUrl = $s['app_store_url'] ?? config('seo.app_store_url');
        $hasAppStoreLink = !empty($appStoreUrl) && $appStoreUrl !== '#' && str_starts_with($appStoreUrl, 'https://apps.apple.com/');
        $logoUrl = asset($s['web_logo'] ?? 'assets/img/logo.png');
        $sameAs = array_values(array_filter([
            $playStoreUrl,
            $hasAppStoreLink ? $appStoreUrl : null,
            'https://github.com/HydraaLabs/salatime',
            'https://github.com/HydraaLabs/salatime_app',
        ]));
        $appLanguages = ['en', 'ar', 'fr', 'es', 'tr', 'ur', 'id', 'ms', 'bn', 'fa'];
        $appFeatures = 'Accurate prayer times, Adhan alerts, Offline Quran & audio recitations, Qibla compass, Nearby mosques, Hadith, Daily Dhikr & Duas, Zakat calculator';
        $siteRoot = config('seo.site_url') . '/';
        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => $siteRoot . '#website',
                'url' => $siteRoot,
                'name' => $s['app_name'] ?? 'SalaTime',
                'alternateName' => ['Sala Time', 'Salatime'],
                'description' => $seoDesc,
                'inLanguage' => ['en', 'ar', 'fr', 'es', 'bn', 'hi'],
                'publisher' => ['@id' => $siteRoot . '#organization'],
            ],
            [
                '@type' => 'Organization',
                '@id' => $siteRoot . '#organization',
                'name' => $s['app_name'] ?? 'SalaTime',
                'url' => $siteRoot,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $logoUrl,
                ],
                'sameAs' => $sameAs,
            ],
            [
                '@type' => 'MobileApplication',
                '@id' => $siteRoot . '#android-app',
                'name' => $s['app_name'] ?? 'SalaTime',
                'description' => $seoDesc,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'Android',
                'inLanguage' => $appLanguages,
                'featureList' => $appFeatures,
                'url' => $canonical,
                'downloadUrl' => $playStoreUrl,
                'image' => $ogImage,
                'publisher' => ['@id' => $siteRoot . '#organization'],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
            ],
        ];
        if ($hasAppStoreLink) {
            $graph[] = [
                '@type' => 'MobileApplication',
                '@id' => $siteRoot . '#ios-app',
                'name' => $s['app_name'] ?? 'SalaTime',
                'description' => $seoDesc,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'iOS',
                'inLanguage' => $appLanguages,
                'featureList' => $appFeatures,
                'url' => $canonical,
                'downloadUrl' => $appStoreUrl,
                'image' => $ogImage,
                'publisher' => ['@id' => $siteRoot . '#organization'],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
            ];
        }
        $structuredData = [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
        $robotsMeta = $s['seo_robots'] ?? 'index,follow';
        if ($robotsMeta === 'index,follow') {
            $robotsMeta = 'index,follow,max-image-preview:large';
        }
    @endphp

    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="theme-color" content="{{ config('brand.primary') }}">
    @if(!empty($s['seo_keywords']))<meta name="keywords" content="{{ $s['seo_keywords'] }}">@endif
    <meta name="robots" content="{{ $robotsMeta }}">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach($landingAlternates as $hreflangTag => $hreflangUrl)
    <link rel="alternate" hreflang="{{ $hreflangTag }}" href="{{ $hreflangUrl }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $landingAlternates['en'] }}">
    @if(!empty($s['seo_google_verification']))<meta name="google-site-verification" content="{{ $s['seo_google_verification'] }}">@endif

    <meta property="og:type" content="website">
    <meta property="og:locale" content="{{ $landingSeo['og_locale'] }}">
    <meta property="og:site_name" content="{{ $s['app_name'] ?? 'SalaTime' }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDesc }}">
    @if($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="SalaTime app for prayer times, Quran and Qibla on Android and iOS">
    @endif
    <meta property="og:url" content="{{ $canonical }}">

    <meta name="twitter:card" content="{{ $s['seo_twitter_card'] ?? 'summary_large_image' }}">
    <meta name="twitter:title" content="{{ $twTitle }}">
    <meta name="twitter:description" content="{{ $twDesc }}">
    @if($ogImage)
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="SalaTime app for prayer times, Quran and Qibla on Android and iOS">
    @endif

    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    <link rel="icon" href="{{ asset('favicon.ico') }}?v=20260827">

    {{-- Fonts of this language only. They never block the first paint: text shows in a system font, then swaps. --}}
    @php
        $pageFont = ['ar' => 'Cairo', 'bn' => 'Noto Sans Bengali', 'hi' => 'Noto Sans Devanagari'][$landingLocale] ?? null;
        $fontsUrl = 'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Manrope:wght@400;500;600;700;800'
            .($pageFont ? '&family='.str_replace(' ', '+', $pageFont).':wght@400;600;700' : '').'&display=swap';
    @endphp
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $fontsUrl }}" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="{{ $fontsUrl }}" rel="stylesheet"></noscript>
    {{-- Contentsquare (about 170 KB) starts once the page is loaded. --}}
    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                var tag = document.createElement('script');
                tag.src = 'https://t.contentsquare.net/uxa/2fd348fa4e3b8.js';
                document.head.appendChild(tag);
            }, 2000);
        });
    </script>
    <style>
        :root {
            --green-dark: {{ config('brand.primary') }};
            --green-mid: {{ config('brand.secondary') }};
            --green-light: {{ config('brand.light') }};
            --gold: #d4a843;
            --gold-light: #f0c060;

            /* Light-mode tokens for content sections that support dark mode */
            --lp-border: #f0f0f0;
            --lp-surface: #ffffff;
            --lp-input-bg: #f9fafb;
            --lp-track: #f0f0f0;
            --lp-accent: var(--green-mid);
            --lp-text-soft: #6b7280;
            --lp-flash-bg: #d4edda;
        }

        html.dark {
            --lp-border: rgba(255,255,255,0.09);
            --lp-surface: var(--theme-card);
            /* A tone between page and card so alternating sections don't merge into one flat slab */
            --lp-section-alt: color-mix(in srgb, var(--theme-card) 55%, var(--theme-page));
            --lp-input-bg: var(--theme-muted-bg);
            --lp-track: rgba(255,255,255,0.14);
            --lp-accent: var(--gold);
            --lp-text-soft: #b6c2cf;
            --lp-text-faint: #8b97a4;
            --lp-flash-bg: rgba(var(--theme-accent-rgb),0.22);
        }

        /* Landing-only: when the on-page toggle turns dark mode on over a LIGHT preset,
           the preset's --theme-* colors are still light, so supply real dark surfaces
           here. A dark preset (data-theme-mode="dark") keeps its own hand-picked colors.
           This rule lives in the landing page's <style>, so the admin panel is unaffected. */
        html.dark[data-theme-mode="light"] {
            --theme-text: #f1f5f9;
            --theme-text-muted: #aeb9c4;
            --theme-text-faint: #8b97a4;
            --theme-card: #141c19;
            --theme-muted-bg: #0f1613;
            --theme-page: #0c1211;
            --theme-border: rgba(255,255,255,0.10);
        }

        html { scroll-behavior: smooth; }

        body { font-family: {!! $pageFont ? "'$pageFont', " : '' !!}'Manrope', sans-serif; }

        html.dark body { background-color: var(--theme-page); color: #f1f5f9; }

        /* ── Dark mode: content sections (brand sections like Hero/Donation/AI stay dark always) ── */
        html.dark section.lp-theme { background-color: var(--theme-page); color: #e6ebf2; }

        /* Section rhythm: alternate elevation so consecutive sections read as distinct bands */
        html.dark section.lp-theme.bg-white  { background-color: var(--lp-section-alt) !important; }
        html.dark section.lp-theme.bg-gray-50 { background-color: var(--theme-page) !important; }

        /* Surfaces / cards */
        html.dark section.lp-theme .bg-white { background-color: var(--lp-surface) !important; }
        html.dark section.lp-theme .bg-gray-50 { background-color: var(--theme-page) !important; }
        html.dark section.lp-theme .bg-gray-100 { background-color: rgba(255,255,255,0.06) !important; }
        html.dark section.lp-theme .bg-gray-200 { background-color: rgba(255,255,255,0.12) !important; }

        /* Depth: cards get a subtle top highlight, a defined border and a real drop shadow
           so they lift off the page instead of blending into one flat surface. */
        html.dark section.lp-theme .card-hover,
        html.dark section.lp-theme #prayer-card,
        html.dark section.lp-theme .shadow-lg,
        html.dark section.lp-theme .shadow-xl,
        html.dark section.lp-theme .shadow-2xl {
            border-color: var(--lp-border) !important;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.05), 0 10px 30px rgba(0,0,0,0.45) !important;
        }
        html.dark section.lp-theme .card-hover:hover {
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.07), 0 22px 48px rgba(0,0,0,0.6) !important;
        }

        /* Icon tiles: pale pastel gradients look washed-out on dark, so swap them for a
           consistent frosted tile. Emoji glyphs keep their own color. */
        html.dark section.lp-theme .feature-icon,
        html.dark section.lp-theme .lp-tile {
            background: rgba(255,255,255,0.06) !important;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.08) !important;
        }

        /* Text contrast */
        html.dark section.lp-theme .text-gray-900,
        html.dark section.lp-theme h1,
        html.dark section.lp-theme h2,
        html.dark section.lp-theme h3,
        html.dark section.lp-theme h4 { color: #f5f8fc !important; }
        html.dark section.lp-theme .text-gray-700,
        html.dark section.lp-theme .text-gray-600,
        html.dark section.lp-theme .text-gray-500 { color: var(--lp-text-soft) !important; }
        html.dark section.lp-theme .text-gray-400,
        html.dark section.lp-theme .text-gray-300 { color: var(--lp-text-faint) !important; }
        html.dark section.lp-theme .text-emerald-700 { color: {{ config('brand.dark_accent') }} !important; }
        html.dark section.lp-theme .border-gray-50,
        html.dark section.lp-theme .border-gray-100,
        html.dark section.lp-theme .border-gray-200 { border-color: var(--lp-border) !important; }
        html.dark section.lp-theme .hover\:bg-gray-100:hover { background-color: rgba(255,255,255,0.08) !important; }

        /* Light pastel chip → theme-tinted so it doesn't glow against the dark panel */
        html.dark #qa-surah-place { background: rgba(141,184,145,0.16) !important; color: {{ config('brand.dark_accent') }} !important; }

        html.dark #ng-error { background: rgba(239,68,68,0.15) !important; color: #fca5a5 !important; }
        html.dark #qa-progress-track { background-color: var(--lp-track) !important; }
        html.dark .wave-fill { fill: var(--theme-page); }

        /* Islamic geometric pattern background */
        .pattern-bg {
            background-color: var(--green-dark);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='none' stroke='%23ffffff08' stroke-width='1'%3E%3Cpath d='M40 0 L80 40 L40 80 L0 40 Z'/%3E%3Cpath d='M40 10 L70 40 L40 70 L10 40 Z'/%3E%3Cpath d='M40 20 L60 40 L40 60 L20 40 Z'/%3E%3Ccircle cx='40' cy='40' r='20'/%3E%3Ccircle cx='0' cy='0' r='15'/%3E%3Ccircle cx='80' cy='0' r='15'/%3E%3Ccircle cx='0' cy='80' r='15'/%3E%3Ccircle cx='80' cy='80' r='15'/%3E%3C/g%3E%3C/svg%3E");
        }

        .hero-gradient {
            background: linear-gradient(135deg, var(--green-dark) 0%, var(--green-mid) 50%, var(--green-dark) 100%);
        }

        .gold-gradient {
            background: linear-gradient(135deg, var(--gold), var(--gold-light), var(--gold));
        }

        .card-hover {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }

        .feature-icon {
            width: 64px;
            height: 64px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 16px;
        }

        /* Phone mockup */
        .phone-mockup {
            width: 240px;
            height: 480px;
            background: linear-gradient(145deg, #1a1a2e, #16213e);
            border-radius: 40px;
            border: 8px solid #2d3748;
            box-shadow: 0 40px 80px rgba(0,0,0,0.5), inset 0 0 0 1px rgba(255,255,255,0.1);
            position: relative;
            overflow: hidden;
        }

        .phone-mockup::before {
            content: '';
            position: absolute;
            top: 14px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 6px;
            background: #4a5568;
            border-radius: 3px;
        }

        .phone-screen {
            position: absolute;
            inset: 0;
            background: linear-gradient(160deg, var(--green-dark) 0%, var(--green-mid) 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .stat-counter {
            font-size: 3rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Animate on scroll */
        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Navbar */
        .navbar-scrolled {
            background: rgba(var(--theme-primary-rgb), 0.95) !important;
            backdrop-filter: blur(12px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        /* Pulse animation for download buttons */
        @keyframes pulse-gold {
            0%, 100% { box-shadow: 0 0 0 0 rgba(var(--theme-accent-rgb), 0.4); }
            50% { box-shadow: 0 0 0 12px rgba(var(--theme-accent-rgb), 0); }
        }
        .btn-pulse {
            animation: pulse-gold 2.5s infinite;
        }

        /* Floating particles */
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .float-1 { animation: float 6s ease-in-out infinite; }
        .float-2 { animation: float 8s ease-in-out infinite 1s; }
        .float-3 { animation: float 7s ease-in-out infinite 2s; }

        .section-divider {
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, var(--gold), var(--gold-light));
            border-radius: 2px;
            margin: 0 auto 24px;
        }

        /* Arabic text glow */
        .arabic-glow {
            text-shadow: 0 0 40px rgba(var(--theme-accent-rgb), 0.3);
        }

        /* Mobile menu */
        #mobile-menu { display: none; }
        #mobile-menu.open { display: block; }
        #mobile-menu { max-height: calc(100dvh - 110px); overflow-y: auto; }
        @media (min-width: 1280px) { #mobile-menu.open { display: none; } }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── RTL overrides ── */
        [dir="rtl"] .hero-gradient-text { padding-bottom: .2em; } /* Arabic descenders were cut off */
        [dir="rtl"] .section-divider.ltr-left { margin-right: 0; margin-left: auto; }
        [dir="rtl"] #navbar > div { flex-direction: row-reverse; }
        [dir="rtl"] .lp-ltr-only { direction: ltr; }
        [dir="rtl"] .footer-brand { direction: rtl; }

        /* ── 2026 visual refresh ─────────────────────────────── */
        :root {
            --st-ink: #071711;
            --st-emerald: {{ config('brand.primary') }};
            --st-mint: {{ config('brand.dark_accent') }};
            --st-canvas: {{ config('brand.canvas') }};
            --st-shadow: 0 24px 70px rgba(5, 35, 24, 0.14);
        }

        ::selection { background: rgba(var(--theme-accent-rgb), .3); color: var(--st-ink); }

        body {
            background: var(--st-canvas);
            letter-spacing: -0.012em;
            overflow-x: hidden;
        }

        .skip-link {
            position: fixed;
            top: 12px;
            left: 50%;
            z-index: 100;
            transform: translate(-50%, -160%);
            padding: 10px 18px;
            border-radius: 999px;
            background: #fff;
            color: var(--st-ink);
            font-size: 13px;
            font-weight: 800;
            box-shadow: var(--st-shadow);
            transition: transform .2s ease;
        }
        .skip-link:focus { transform: translate(-50%, 0); outline: 3px solid var(--gold); }

        section[id] { scroll-margin-top: 104px; }
        section.lp-theme h2,
        #ai h2,
        #ai-chat h2,

        #download h2 {
            letter-spacing: -0.045em;
            line-height: 1.06;
        }

        #navbar {
            padding: 16px 24px;
            background: transparent !important;
            box-shadow: none !important;
        }
        #navbar .nav-shell {
            max-width: 82rem;
            min-height: 66px;
            padding: 10px 12px 10px 18px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 22px;
            background: rgba(4, 38, 27, .18);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.07);
            backdrop-filter: blur(16px) saturate(135%);
            -webkit-backdrop-filter: blur(16px) saturate(135%);
            transition: background .3s ease, border-color .3s ease, box-shadow .3s ease;
        }
        #navbar.navbar-scrolled .nav-shell {
            background: rgba(5, 31, 23, .88);
            border-color: rgba(255,255,255,.15);
            box-shadow: 0 16px 44px rgba(0,0,0,.22), inset 0 1px 0 rgba(255,255,255,.08);
        }
        #navbar .nav-logo { transition: transform .2s ease; }
        #navbar .nav-logo:hover { transform: translateY(-1px); }
        #navbar .nav-link-modern {
            position: relative;
            padding: 9px 0;
            color: rgba(255,255,255,.68);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: -.01em;
        }
        #navbar .nav-link-modern::after {
            content: '';
            position: absolute;
            left: 50%;
            right: 50%;
            bottom: 3px;
            height: 2px;
            border-radius: 99px;
            background: var(--gold-light);
            transition: left .2s ease, right .2s ease;
        }
        #navbar .nav-link-modern:hover { color: #fff; }
        #navbar .nav-link-modern:hover::after { left: 0; right: 0; }
        #navbar .nav-control {
            border-radius: 12px;
            border-color: rgba(255,255,255,.14);
            background: rgba(255,255,255,.055);
        }
        #navbar .nav-cta {
            border-radius: 13px;
            box-shadow: 0 10px 26px rgba(var(--theme-accent-rgb), .22);
        }

        .hero-modern {
            min-height: 920px;
            isolation: isolate;
            background:
                radial-gradient(circle at 77% 30%, rgba(106, 231, 183, .18), transparent 27%),
                radial-gradient(circle at 12% 82%, rgba(var(--theme-accent-rgb), .16), transparent 24%),
                linear-gradient(122deg, {{ config('brand.primary') }} 0%, {{ config('brand.primary') }} 46%, {{ config('brand.secondary') }} 100%);
        }
        .hero-modern::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            opacity: .34;
            background-image:
                linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px);
            background-size: 72px 72px;
            -webkit-mask-image: linear-gradient(to bottom, #000, transparent 88%);
            mask-image: linear-gradient(to bottom, #000, transparent 88%);
        }
        .hero-modern::after {
            content: '';
            position: absolute;
            width: 620px;
            height: 620px;
            right: -170px;
            top: 80px;
            z-index: -1;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 50%;
            box-shadow: 0 0 0 90px rgba(255,255,255,.018), 0 0 0 180px rgba(255,255,255,.012);
        }
        .hero-layout { max-width: 82rem; padding-top: 90px; padding-bottom: 150px; }
        .hero-copy { position: relative; z-index: 2; }
        .hero-bismillah {
            font-size: clamp(1.55rem, 2.5vw, 2.2rem);
            letter-spacing: .015em;
            opacity: .92;
        }
        .hero-kicker {
            padding: 9px 14px;
            border-radius: 999px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .hero-title-modern {
            max-width: 760px;
            font-size: clamp(3.25rem, 5.8vw, 6.25rem);
            letter-spacing: -.065em;
            line-height: .97;
            text-wrap: balance;
        }
        .hero-title-modern .hero-gradient-text {
            background: linear-gradient(105deg, #f2c766 0%, #ffe8a3 48%, #d9a73a 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-lede { max-width: 650px; color: rgba(255,255,255,.68); font-size: 1.08rem; }
        .hero-actions a { min-height: 58px; border-radius: 16px; }
        .hero-primary {
            box-shadow: 0 18px 38px rgba(var(--theme-accent-rgb), .2), inset 0 1px 0 rgba(255,255,255,.45);
        }
        .hero-secondary {
            background: rgba(255,255,255,.075) !important;
            border-color: rgba(255,255,255,.15) !important;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.07);
        }
        .hero-actions a:hover { transform: translateY(-3px); }
        .hero-proof { gap: 10px; }
        .hero-proof > div {
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 12px;
            background: rgba(255,255,255,.045);
            color: rgba(255,255,255,.66);
            backdrop-filter: blur(8px);
        }

        .phone-stage { min-height: 590px; perspective: 1100px; }
        .phone-stage::before {
            content: '';
            position: absolute;
            width: 540px;
            height: 540px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(110,231,183,.22), rgba(110,231,183,.04) 48%, transparent 70%);
            filter: blur(4px);
        }
        .phone-mockup {
            border-color: #18241f;
            box-shadow: 0 45px 90px rgba(0,0,0,.47), inset 0 0 0 1px rgba(255,255,255,.12);
        }
        .phone-primary { transform: rotateY(-8deg) rotateZ(-2deg); z-index: 2; }
        .phone-secondary { transform: rotateY(-8deg) rotateZ(4deg); z-index: 1; }
        .phone-screen {
            background:
                radial-gradient(circle at 50% 12%, rgba(var(--theme-accent-rgb), .11), transparent 30%),
                linear-gradient(160deg, {{ config('brand.primary') }} 0%, {{ config('brand.secondary') }} 100%);
        }
        .hero-orbit {
            position: absolute;
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 142px;
            padding: 11px 13px;
            border: 1px solid rgba(255,255,255,.16);
            border-radius: 16px;
            background: rgba(5, 31, 23, .76);
            box-shadow: 0 18px 45px rgba(0,0,0,.28), inset 0 1px 0 rgba(255,255,255,.08);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
        }
        .hero-orbit-icon {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            flex: 0 0 auto;
            border-radius: 11px;
            background: rgba(var(--theme-accent-rgb), .16);
            color: var(--gold-light);
        }
        .hero-orbit small { display: block; color: rgba(255,255,255,.48); font-size: 10px; }
        .hero-orbit strong { display: block; color: #fff; font-size: 12px; }
        .hero-orbit-prayer { left: -18px; top: 76px; }
        .hero-orbit-qibla { right: 10px; bottom: 88px; }

        .stats-modern {
            position: relative;
            z-index: 5;
            margin-top: -72px;
            padding: 0 0 86px;
            background: transparent !important;
        }
        .stats-shell {
            padding: 14px;
            border: 1px solid rgba(8, 61, 42, .09);
            border-radius: 30px;
            background: rgba(255,255,255,.9);
            box-shadow: 0 24px 70px rgba(6, 48, 33, .12), inset 0 1px 0 #fff;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }
        .stat-item {
            position: relative;
            padding: 24px 16px;
            border-radius: 20px;
            transition: background .2s ease, transform .2s ease;
        }
        .stat-item:hover { background: #f4f9f6; transform: translateY(-2px); }
        .stat-counter { font-size: clamp(2.15rem, 4vw, 3.15rem); letter-spacing: -.06em; }

        #features {
            background:
                radial-gradient(circle at 8% 6%, rgba(52, 211, 153, .1), transparent 23%),
                linear-gradient(180deg, #f5faf7, #edf5f0) !important;
        }
        #features .card-hover,
        #prayer .card-hover,
        #tech-specs .card-hover {
            border-color: rgba(12, 74, 51, .09) !important;
            box-shadow: 0 12px 38px rgba(9, 54, 38, .07), inset 0 1px 0 rgba(255,255,255,.9);
        }
        #features .card-hover {
            position: relative;
            overflow: hidden;
            border-radius: 28px;
        }
        #features .card-hover::after {
            content: '';
            position: absolute;
            inset: auto 24px 0;
            height: 3px;
            border-radius: 3px 3px 0 0;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
            opacity: 0;
            transition: opacity .25s ease;
        }
        #features .card-hover:hover::after { opacity: .8; }
        #features .feature-icon {
            border-radius: 18px;
            color: var(--st-emerald);
            box-shadow: inset 0 0 0 1px rgba(8, 61, 42, .08);
        }
        #features .feature-icon svg {
            width: 28px;
            height: 28px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        #features .feature-card-featured .feature-icon { color: var(--gold-light); }

        #ai,
        #download {
            background:
                radial-gradient(circle at 86% 10%, rgba(110,231,183,.13), transparent 28%),
                radial-gradient(circle at 6% 90%, rgba(var(--theme-accent-rgb),.13), transparent 24%),
                linear-gradient(135deg, {{ config('brand.primary') }}, {{ config('brand.primary') }} 56%, {{ config('brand.secondary') }}) !important;
        }

        #ai::before,
        #download::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: radial-gradient(rgba(255,255,255,.13) .7px, transparent .7px);
            background-size: 18px 18px;
            opacity: .16;
        }
        #ai { position: relative; }
        #ai > div,
        #download > div { position: relative; z-index: 1; }
        #ai .rounded-3xl { backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }

        #quran .rounded-3xl,
        #prayer-card,
        #quran-audio .shadow-2xl {
            box-shadow: 0 28px 70px rgba(8, 62, 42, .14);
        }
        #prayer-card { border-radius: 28px; }
        #ai-chat { background: radial-gradient(circle at 75% 20%, #10291f, #050c09 48%, #020604) !important; }
        #name-generator,
        #tech-specs { background: #f2f7f4 !important; }

        #features,
        #quran,
        #quran-audio,
        #prayer,
        #ai,
        #ai-chat,
        #name-generator,
        #dhikr,
        #tech-specs,
        #download {
            padding-top: 5.5rem !important;
            padding-bottom: 5.5rem !important;
        }

        .section-divider {
            width: 44px;
            height: 3px;
            margin-bottom: 22px;
            box-shadow: 0 4px 14px rgba(var(--theme-accent-rgb), .22);
        }

        footer.site-footer {
            position: relative;
            overflow: hidden;
            background: #030906 !important;
        }
        footer.site-footer::before {
            content: '';
            position: absolute;
            width: 420px;
            height: 420px;
            right: -180px;
            top: -220px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(110,231,183,.1), transparent 68%);
        }
        .footer-logo { filter: drop-shadow(0 12px 24px rgba(0,0,0,.2)); }

        @media (max-width: 1023px) {
            .hero-modern { min-height: auto; }
            .hero-layout { padding-top: 80px; padding-bottom: 130px; }
            .hero-copy { max-width: 800px; margin-inline: auto; text-align: center; }
            .hero-lede { margin-inline: auto; }
            .hero-actions,
            .hero-proof { justify-content: center; }
            .hero-title-modern { margin-inline: auto; }
        }

        @media (max-width: 767px) {
            #navbar { padding: 10px 12px; }
            #navbar .nav-shell { min-height: 58px; padding: 8px 10px 8px 12px; border-radius: 18px; }
            #navbar .nav-logo img { height: 34px; max-width: 142px; }
            #mobile-menu {
                max-height: calc(100vh - 92px);
                overflow-y: auto;
                border: 1px solid rgba(255,255,255,.13);
                border-radius: 20px;
                background: rgba(4, 30, 21, .96) !important;
                box-shadow: 0 24px 60px rgba(0,0,0,.3);
            }
            .hero-modern .hero-layout { padding: 48px 18px 84px !important; }
            .hero-modern .hero-bismillah { margin-bottom: 14px !important; font-size: 1.45rem !important; }
            .hero-modern .hero-kicker { margin-bottom: 18px !important; }
            .hero-modern .hero-title-modern {
                margin-bottom: 18px !important;
                font-size: clamp(2.2rem, 10.5vw, 3rem) !important;
                line-height: 1.02 !important;
            }
            .hero-modern .hero-lede { margin-bottom: 26px !important; font-size: .95rem !important; line-height: 1.65 !important; }
            .hero-modern .hero-actions { gap: 10px; margin-bottom: 0 !important; }
            .hero-modern .hero-actions a { width: 100%; min-height: 54px; justify-content: center; padding-block: 12px; }
            .hero-modern .hero-proof { display: none !important; }
            .stats-modern { margin-top: -52px; padding-bottom: 64px; }
            .stats-shell { border-radius: 24px; padding: 8px; }
            .stat-item { padding: 18px 8px; }
            .stat-item p { font-size: 12px; }
            #features,
            #quran,
            #quran-audio,
            #prayer,
            #ai,
            #ai-chat,
            #name-generator,
            #dhikr,
            #tech-specs,
            #download {
                padding-top: 4rem !important;
                padding-bottom: 4rem !important;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
            .reveal { opacity: 1; transform: none; }
        }

        /* Official-style store badges: black, Apple logo in white, Google Play logo in white */
        .store-badge-lp { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 13px 0 10px; border-radius: 9px; background: #000 !important; border: 1px solid #a6a6a6 !important; color: #fff !important; text-decoration: none; white-space: nowrap; transition: transform .15s, background .15s; box-shadow: none !important; }
        .store-badge-lp:hover { transform: translateY(-2px); background: #111 !important; }
        .store-badge-lp .sb-icon { width: 22px; height: 22px; flex-shrink: 0; }
        .store-badge-lp .sb-text { display: flex; flex-direction: column; line-height: 1.05; text-align: start; }
        .store-badge-lp .sb-text small { font-size: .6rem; font-weight: 500; color: #fff; }
        .store-badge-lp .sb-text strong { font-size: .98rem; font-weight: 600; letter-spacing: -.01em; color: #fff; }
        .store-badge-lp.sb-lg { height: 58px; padding: 0 20px 0 16px; border-radius: 12px; gap: 11px; }
        .store-badge-lp.sb-lg .sb-icon { width: 28px; height: 28px; }
        .store-badge-lp.sb-lg .sb-text small { font-size: .7rem; }
        .store-badge-lp.sb-lg .sb-text strong { font-size: 1.3rem; }
        .store-badge-lp.sb-xl { height: 64px; padding: 0 26px 0 20px; border-radius: 14px; gap: 12px; }
        .store-badge-lp.sb-xl .sb-icon { width: 32px; height: 32px; }
        .store-badge-lp.sb-xl .sb-text small { font-size: .75rem; }
        .store-badge-lp.sb-xl .sb-text strong { font-size: 1.45rem; }
    </style>
    @include('shared.language-picker-styles')

    {{-- Active theme colors + light/dark mode (overrides the fallbacks above) --}}
    @include('partials.theme-vars')
    {{-- Compiled Tailwind (scripts/build-landing-css.sh). Inlined (5 KB compressed) so that no request blocks the first paint. It stays last in <head>, as the former CDN script injected its CSS last. --}}
    <style id="landing-tailwind">{!! file_get_contents(public_path('assets/css/landing-tailwind.css')) !!}</style>
</head>

<body class="bg-white text-gray-900 antialiased">

    <a href="#main-content" class="skip-link">{{ $tr('ui.skip', 'Skip to content') }}</a>

    <!-- ===================== NAVBAR ===================== -->
    @include('shared.site-header', ['locale' => $landingLocale, 'alternates' => $landingAlternates, 'menuCurrent' => null, 'featuresHref' => '#features'])

    <main id="main-content">
    <!-- ===================== HERO ===================== -->
    <section class="hero-modern hero-gradient pattern-bg min-h-screen flex items-center relative overflow-hidden">
        <!-- Decorative circles -->
        <div class="absolute top-32 right-16 w-64 h-64 rounded-full opacity-10 float-1" style="background: radial-gradient(circle, var(--gold), transparent);"></div>
        <div class="absolute bottom-32 left-8 w-48 h-48 rounded-full opacity-10 float-2" style="background: radial-gradient(circle, var(--gold), transparent);"></div>
        <div class="absolute top-1/2 left-1/3 w-32 h-32 rounded-full opacity-5 float-3" style="background: radial-gradient(circle, #ffffff, transparent);"></div>

        <div class="hero-layout max-w-7xl mx-auto px-6 py-32 grid lg:grid-cols-2 gap-16 items-center w-full">
            <!-- Text content -->
            <div class="hero-copy">
                <!-- Bismillah -->
                <div class="hero-bismillah font-arabic text-gold-400 text-3xl mb-6 arabic-glow" style="color: var(--gold);">
                    بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ
                </div>

                <div class="hero-kicker inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold mb-6" style="background: rgba(var(--theme-accent-rgb),0.15); color: var(--gold); border: 1px solid rgba(var(--theme-accent-rgb),0.3);">
                    <span class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></span>
                    <span>{{ $tr('hero.badge', $s['hero_badge_text']) }}</span>
                </div>

                <h1 class="hero-title-modern text-5xl lg:text-6xl font-black text-white leading-tight mb-6">
                    <span>{{ $tr('hero.title', $s['hero_title']) }}</span>
                    <span class="hero-gradient-text block" style="background: linear-gradient(135deg, var(--gold), var(--gold-light)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                        <span>{{ $tr('hero.subtitle', $s['hero_subtitle']) }}</span>
                    </span>
                </h1>

                <p class="hero-lede text-white/70 text-lg leading-relaxed mb-10 max-w-xl">{{ $tr('hero.description', $s['hero_description']) }}</p>

                <!-- CTA Buttons -->
                <div class="hero-actions flex flex-wrap gap-4 mb-10">
                    @if($hasAppStoreLink)
                    <a href="{{ $s['app_store_url'] }}" class="store-badge-lp sb-lg" rel="noopener" data-store-click="app_store" data-store-medium="hero"><svg class="sb-icon" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg><span class="sb-text"><small>{{ $tr('download.app_store_top', 'Download on the') }}</small><strong>App Store</strong></span></a>
                    @endif
                    <a href="{{ $s['play_store_url'] }}" class="store-badge-lp sb-lg" rel="noopener" data-store-click="google_play" data-store-medium="hero"><svg class="sb-icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M22.018 13.298l-3.919 2.218-3.515-3.493 3.543-3.521 3.891 2.202a1.49 1.49 0 0 1 0 2.594zM1.337.924a1.486 1.486 0 0 0-.112.568v21.017c0 .217.045.419.124.6l11.155-11.087L1.337.924zm12.207 10.065l3.258-3.238L3.45.195a1.466 1.466 0 0 0-.946-.179l11.04 10.973zm0 2.067l-11 10.933c.298.036.612-.016.906-.183l13.324-7.54-3.23-3.21z"/></svg><span class="sb-text"><small>{{ $tr('download.play_top', 'Get it on') }}</small><strong>Google Play</strong></span></a>
                </div>

                <!-- Trust badges -->
                <div class="hero-proof flex flex-wrap items-center gap-6 text-white/50 text-sm">
                    <div class="flex items-center gap-2">
                        <span class="text-yellow-400">★★★★★</span>
                        <span>{{ $s['rating'] }} <span>{{ $tr('hero.rating_label', 'Rating') }}</span></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span>📥</span>
                        <span>{{ $s['downloads_count'] }} <span>{{ $tr('hero.downloads_label', 'Downloads') }}</span></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span>🌍</span>
                        <span>{{ $s['languages_count'] }} <span>{{ $tr('hero.languages_label', 'Languages') }}</span></span>
                    </div>
                </div>
            </div>

            <!-- Phone Mockups -->
            <div class="phone-stage hidden lg:flex items-center justify-center gap-6 relative">
                <div class="hero-orbit hero-orbit-prayer float-2" aria-hidden="true">
                    <span class="hero-orbit-icon">◷</span>
                    <span><small>{{ $tr('nav.prayer', 'Prayer') }}</small><strong>04:30 PM</strong></span>
                </div>
                <div class="hero-orbit hero-orbit-qibla float-3" aria-hidden="true">
                    <span class="hero-orbit-icon">⌁</span>
                    <span><small>{{ $tr('footer.qibla', 'Qibla Finder') }}</small><strong>125° SE</strong></span>
                </div>
                <!-- Main phone -->
                <div class="phone-mockup phone-primary float-1">
                    <div class="phone-screen">
                        <div class="font-arabic text-center text-gold-400 text-xl mb-4" style="color: var(--gold);">
                            قُلْ هُوَ اللَّهُ أَحَدٌ
                        </div>
                        <div class="text-white/60 text-xs text-center mb-6">Surah Al-Ikhlas • Ayah 1</div>
                        <div class="w-full space-y-2">
                            <div class="h-2 rounded-full bg-white/20 w-3/4 mx-auto"></div>
                            <div class="h-2 rounded-full bg-white/10 w-full mx-auto"></div>
                            <div class="h-2 rounded-full bg-white/15 w-5/6 mx-auto"></div>
                        </div>
                        <div class="mt-8 flex gap-3 justify-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center" style="background: rgba(var(--theme-accent-rgb),0.2);">
                                <span class="text-sm">▶</span>
                            </div>
                            <div class="w-8 h-8 rounded-full flex items-center justify-center" style="background: rgba(var(--theme-accent-rgb),0.2);">
                                <span class="text-sm">🔖</span>
                            </div>
                            <div class="w-8 h-8 rounded-full flex items-center justify-center" style="background: rgba(var(--theme-accent-rgb),0.2);">
                                <span class="text-sm">↗</span>
                            </div>
                        </div>
                        <!-- Prayer times mini card -->
                        <div class="mt-6 w-full rounded-xl p-3" style="background: rgba(255,255,255,0.08);">
                            <div class="text-white/60 text-xs mb-2">{{ $tr('ui.next_prayer', 'Next Prayer') }}</div>
                            <div class="flex justify-between items-center">
                                <span class="text-white font-semibold text-sm">Asr</span>
                                <span style="color: var(--gold);" class="font-bold text-sm">04:30 PM</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Second phone (offset) -->
                <div class="phone-mockup phone-secondary float-2" style="width: 200px; height: 400px; margin-top: 60px;">
                    <div class="phone-screen">
                        <div class="text-white/70 text-xs mb-4 text-center">{{ $tr('footer.prayer_times', 'Prayer Times') }}</div>
                        <!-- Clock mockup -->
                        <div class="w-20 h-20 rounded-full flex items-center justify-center relative mx-auto mb-4" style="background: linear-gradient(135deg, rgba(var(--theme-accent-rgb),0.18), rgba(var(--theme-accent-rgb),0.05)); border: 2px solid rgba(var(--theme-accent-rgb),0.3);">
                            <span class="text-3xl">🕌</span>
                        </div>
                        <div class="text-white font-bold text-center mb-1">Makkah</div>
                        <div class="text-white/50 text-xs text-center mb-4">Saturday, June 20</div>
                        <div class="space-y-2">
                            @foreach([['Fajr','05:12',false], ['Dhuhr','12:30',false], ['Asr','04:30',true], ['Maghrib','07:15',false], ['Isha','08:45',false]] as [$name, $time, $isNext])
                            <div class="flex justify-between items-center gap-2 px-3 py-1.5 rounded-lg" style="{{ $isNext ? 'background: rgba(var(--theme-accent-rgb),0.15); border: 1px solid rgba(var(--theme-accent-rgb),0.3);' : '' }}">
                                <span class="text-xs {{ $isNext ? 'text-white font-semibold' : 'text-white/60' }}">{{ $name }}</span>
                                <span class="text-xs font-bold" style="color: {{ $isNext ? 'var(--gold)' : '#fff' }};">{{ $time }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Wave divider -->
        <div class="absolute bottom-0 left-0 right-0">
            <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path class="wave-fill" d="M0 80L48 69.3C96 59 192 37 288 32C384 27 480 37 576 48C672 59 768 69 864 69.3C960 69 1056 59 1152 48C1248 37 1344 27 1392 21.3L1440 16V80H1392C1344 80 1248 80 1152 80C1056 80 960 80 864 80C768 80 672 80 576 80C480 80 384 80 288 80C192 80 96 80 48 80H0Z" fill="white"/>
            </svg>
        </div>
    </section>

    <!-- ===================== STATS ===================== -->
    <section id="stats" class="stats-modern py-16 bg-white lp-theme">
        <div class="max-w-6xl mx-auto px-6">
            <div class="stats-shell grid grid-cols-2 lg:grid-cols-4 gap-2 text-center">
                <div class="stat-item reveal">
                    <div class="stat-counter">114</div>
                    <p class="text-gray-500 mt-1 font-medium">{{ $tr('stats.surahs', 'Surahs of Quran') }}</p>
                </div>
                <div class="stat-item reveal" style="transition-delay: 0.1s;">
                    <div class="stat-counter">{{ $s['languages_count'] }}</div>
                    <p class="text-gray-500 mt-1 font-medium">{{ $tr('stats.languages', 'Languages') }}</p>
                </div>
                <div class="stat-item reveal" style="transition-delay: 0.2s;">
                    <div class="stat-counter">{{ $s['rating'] }}</div>
                    <p class="text-gray-500 mt-1 font-medium">{{ $tr('stats.rating', 'App Rating') }}</p>
                </div>
                <div class="stat-item reveal" style="transition-delay: 0.3s;">
                    <div class="stat-counter">{{ $s['downloads_count'] }}</div>
                    <p class="text-gray-500 mt-1 font-medium">{{ $tr('stats.downloads', 'Downloads') }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== FEATURES GRID ===================== -->
    <section id="features" class="py-24 bg-gray-50 lp-theme">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16 reveal">
                <div class="section-divider"></div>
                <h2 class="text-4xl font-black text-gray-900 mb-4">{{ $tr('features.title', $s['features_title']) }}</h2>
                <p class="text-gray-500 text-lg max-w-2xl mx-auto">{{ $tr('features.desc', $s['features_description']) }}</p>
            </div>

            @php
                $defaultFeatures = [
                    ['icon'=>'📖','title'=>'Quran & Islamic Content','description'=>'Complete Al-Quran reading experience with multi-language translations, audio recitation, transliteration, and ayah sharing.','bullets'=>"4 Language Translations\nAudio Quran Support\nTransliteration Feature\nHadith & Dua Collections\nAllah's 99 Names"],
                    ['icon'=>'🕌','title'=>'Prayer & Worship','description'=>'Accurate prayer times, customizable schedules, Adhan notifications with multiple reciters, and Qibla finder with compass.','bullets'=>"Accurate Prayer Times\nAdhan Notifications\nQibla Finder & Compass\nRamadan Schedule\nMultiple Adhan Reciters"],
                    ['icon'=>'📍','title'=>'Mosque & Location','description'=>'Find nearby mosques using GPS, get navigation assistance, and manage location permissions easily.','bullets'=>"Nearby Mosque Finder\nGPS Navigation\nReal-time Location\nCity-based Prayer Times"],
                    ['icon'=>'💰','title'=>'Islamic Finance & Charity','description'=>'Calculate your Zakat accurately with customizable Nisab settings and support charitable causes through the donation module.','bullets'=>"Zakat Calculator\nCustomizable Nisab\nDonation Module\nMultiple Currencies"],
                    ['icon'=>'🎨','title'=>'Personalization','description'=>'Make the app yours with dark mode, RTL support, dynamic wallpapers, custom dhikr, dua, and 40+ language options.','bullets'=>"Dark Mode Support\nRTL Language Support\nDynamic Wallpapers\nCustom Dhikr & Dua"],
                ];
                $featureCards = !empty($s['features']) ? $s['features'] : $defaultFeatures;
                $delays = ['0s','0.1s','0.2s','0.1s','0.2s','0.3s'];
                $featureIcons = [
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M4 4v15.5"/><path d="M6.5 2H20v15H6.5A2.5 2.5 0 0 0 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>',
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/><path d="M6.3 4.8 4.8 3.3M17.7 4.8l1.5-1.5"/></svg>',
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3-1.3 3.7L7 8l3.7 1.3L12 13l1.3-3.7L17 8l-3.7-1.3L12 3Z"/><path d="m18 14-.8 2.2L15 17l2.2.8L18 20l.8-2.2L21 17l-2.2-.8L18 14Z"/><path d="m5 13-.7 2.3L2 16l2.3.7L5 19l.7-2.3L8 16l-2.3-.7L5 13Z"/></svg>',
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>',
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8" r="4"/><circle cx="16" cy="16" r="4"/><path d="m11 5 8 8M5 11l8 8"/></svg>',
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>',
                ];
                $isDark = fn($i) => $i === 2;
            @endphp
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($featureCards as $i => $card)
                    @if($isDark($i))
                        <div class="feature-card-featured rounded-3xl p-8 card-hover reveal" style="background: linear-gradient(135deg, var(--green-dark), var(--green-mid)); transition-delay: {{ $delays[$i] ?? '0s' }};">
                            <div class="feature-icon" style="background: rgba(var(--theme-accent-rgb),0.2);">{!! $featureIcons[$i] ?? e($card['icon']) !!}</div>
                            <h3 class="text-xl font-bold text-white mb-3">{{ $tr('feature.'.$i.'.title', $card['title']) }}</h3>
                            <p class="text-white/70 text-sm leading-relaxed mb-4">{{ $tr('feature.'.$i.'.desc', $card['description']) }}</p>
                            <ul class="space-y-2 text-sm text-white/80">
                                @foreach($tr('feature.'.$i.'.bullets', array_filter(explode("\n", $card['bullets']))) as $bullet)
                                    <li class="flex items-center gap-2"><span style="color: var(--gold);">✓</span> {{ trim($bullet) }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <div class="bg-white rounded-3xl p-8 card-hover reveal" style="border: 1px solid var(--lp-border); transition-delay: {{ $delays[$i] ?? '0s' }};">
                            <div class="feature-icon" style="background: linear-gradient(135deg, #edf8f2, #e2f0e8);">{!! $featureIcons[$i] ?? e($card['icon']) !!}</div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">{{ $tr('feature.'.$i.'.title', $card['title']) }}</h3>
                            <p class="text-gray-500 text-sm leading-relaxed mb-4">{{ $tr('feature.'.$i.'.desc', $card['description']) }}</p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                @foreach($tr('feature.'.$i.'.bullets', array_filter(explode("\n", $card['bullets']))) as $bullet)
                                    <li class="flex items-center gap-2"><span style="color: var(--lp-accent);">✓</span> {{ trim($bullet) }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <!-- ===================== QURAN HIGHLIGHT ===================== -->
    <section id="quran" class="py-24 bg-white overflow-hidden lp-theme">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid lg:grid-cols-2 gap-16 items-center">

                <!-- Visual -->
                <div class="reveal order-2 lg:order-1">
                    <div class="rounded-3xl p-8 relative overflow-hidden" style="background: linear-gradient(135deg, var(--green-dark), var(--green-mid));">
                        <!-- Decorative Arabic text -->
                        <div class="font-arabic text-white/10 text-7xl absolute -top-4 -right-4 select-none">ق</div>

                        <div class="font-arabic text-center text-white/90 text-2xl leading-loose mb-6" dir="rtl">
                            وَلَقَدْ يَسَّرْنَا الْقُرْآنَ لِلذِّكْرِ فَهَلْ مِن مُّدَّكِرٍ
                        </div>
                        <p class="text-white/60 text-center text-sm mb-8">{{ $tr('quran.verse_trans', '"And We have certainly made the Quran easy for remembrance, so is there any who will remember?" — Al-Qamar 54:17') }}</p>

                        <!-- Feature pills -->
                        <div class="flex flex-wrap gap-2 justify-center">
                            @foreach(['English', 'Bangla', 'Arabic', 'Spanish', 'Transliteration', 'Audio'] as $lang)
                            <span class="px-3 py-1.5 rounded-full text-xs font-medium" style="background: rgba(var(--theme-accent-rgb),0.2); color: var(--gold); border: 1px solid rgba(var(--theme-accent-rgb),0.3);">
                                {{ $lang }}
                            </span>
                            @endforeach
                        </div>

                        <!-- Divider -->
                        <div class="my-6 border-t border-white/10"></div>

                        <!-- Progress bar mockup -->
                        <div class="space-y-3">
                            <div class="flex justify-between text-xs text-white/50">
                                <span>{{ $tr('ui.reading_progress', 'Reading Progress') }}</span>
                                <span>Juz 12 / 30</span>
                            </div>
                            <div class="h-2 rounded-full bg-white/10">
                                <div class="h-2 rounded-full" style="width: 40%; background: linear-gradient(90deg, var(--gold), var(--gold-light));"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Text -->
                <div class="reveal order-1 lg:order-2" style="transition-delay: 0.2s;">
                    <div class="section-divider" style="margin-left: 0;"></div>
                    <h2 class="text-4xl font-black text-gray-900 mb-6">
                        <span>{{ $tr('quran.title', $s['quran_title']) }}</span><br>
                        <span style="color: var(--lp-accent);">{{ $tr('quran.highlight', $s['quran_title_highlight']) }}</span>
                    </h2>
                    <p class="text-gray-500 text-lg leading-relaxed mb-8">{{ $tr('quran.description', $s['quran_description']) }}</p>

                    <div class="space-y-4">
                        <div class="flex items-start gap-4">
                            <div class="lp-tile w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 text-lg" style="background: linear-gradient(135deg, #d4edda, #a8e6cf);">📗</div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-1">{{ $tr('quran.surah_title', 'Complete 114 Surahs') }}</h4>
                                <p class="text-gray-500 text-sm">{{ $tr('quran.surah_desc', 'All 6,236 ayahs with multiple recitation styles and verse-by-verse audio.') }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <div class="lp-tile w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 text-lg" style="background: linear-gradient(135deg, #fef3c7, #fde68a);">🔊</div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-1">{{ $tr('quran.audio_title', 'Audio Quran') }}</h4>
                                <p class="text-gray-500 text-sm">{{ $tr('quran.audio_desc', 'Listen to world-renowned reciters with offline support and background play.') }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <div class="lp-tile w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 text-lg" style="background: linear-gradient(135deg, #dbeafe, #bfdbfe);">🔖</div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-1">{{ $tr('quran.bookmark_title', 'Bookmarks & History') }}</h4>
                                <p class="text-gray-500 text-sm">{{ $tr('quran.bookmark_desc', 'Save your place, bookmark favorite verses, and continue where you left off.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== QURAN AUDIO PLAYER ===================== -->
    <section id="quran-audio" class="py-12 lg:py-24 bg-gray-50 lp-theme">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="text-center mb-8 lg:mb-12 reveal">
                <div class="section-divider"></div>
                <h2 class="text-3xl lg:text-4xl font-black text-gray-900 mb-3">
                    <span>{{ $tr('quran_audio.title', 'Read & Listen ') }}</span><span style="color: var(--lp-accent);">{{ $tr('quran_audio.highlight', 'Together') }}</span>
                </h2>
                <p class="text-gray-500 text-base lg:text-lg max-w-2xl mx-auto">{{ $tr('quran_audio.desc', 'Follow along with Arabic text while listening to world-renowned reciters — verse by verse.') }}</p>
            </div>

            <div class="rounded-2xl lg:rounded-3xl overflow-hidden shadow-2xl reveal" style="border: 1px solid var(--lp-border);">

                <!-- Top bar -->
                <div class="px-4 py-3 lg:px-5 lg:py-4" style="background: linear-gradient(135deg, var(--green-dark), var(--green-mid));">
                    <!-- Row 1 on mobile / single row on desktop: selects side by side -->
                    <div class="flex gap-2 mb-2">
                        <div class="flex-1 relative">
                            <select id="qa-surah-select"
                                class="w-full appearance-none rounded-xl px-3 py-2.5 text-sm font-medium outline-none pr-8"
                                style="background: rgba(255,255,255,0.12); color: white; border: 1px solid rgba(255,255,255,0.2);"
                                onchange="qaLoadSurah(this.value)">
                                <option value="" disabled selected style="background:var(--green-dark);">{{ $tr('ui.select_surah', 'Select a Surah…') }}</option>
                            </select>
                            <svg class="absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-white/60 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                        <div class="flex-1 relative">
                            <select id="qa-reciter-select"
                                class="w-full appearance-none rounded-xl px-3 py-2.5 text-sm font-medium outline-none pr-8"
                                style="background: rgba(255,255,255,0.12); color: white; border: 1px solid rgba(255,255,255,0.2);"
                                onchange="qaLoadAudio()">
                                <option value="" disabled selected style="background:var(--green-dark);">{{ $tr('ui.select_reciter', 'Select a Reciter…') }}</option>
                            </select>
                            <svg class="absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-white/60 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    <!-- Row 2: Translator tabs -->
                    <div id="qa-translator-tabs"
                        class="flex gap-1.5 overflow-x-auto mb-2"
                        style="-webkit-overflow-scrolling: touch; scrollbar-width: none;">
                        <span class="text-white/30 text-xs py-1.5 flex-shrink-0">{{ $tr('ui.loading_translators', 'Loading translators…') }}</span>
                    </div>

                    <!-- Row 3: action buttons -->
                    <div class="flex gap-2">
                        <button id="qa-trans-toggle" onclick="qaToggleTranslation()"
                            class="flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold transition-all"
                            style="background: rgba(var(--theme-accent-rgb),0.2); color: var(--gold); border: 1px solid rgba(var(--theme-accent-rgb),0.3);">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/></svg>
                            {{ $tr('ui.translation', 'Translation') }}
                        </button>
                        <!-- Mobile-only: toggle verse index panel -->
                        <button id="qa-idx-toggle" onclick="qaToggleIndex()"
                            class="lg:hidden flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold transition-all"
                            style="background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.8); border: 1px solid rgba(255,255,255,0.2);">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            {{ $tr('ui.verse_list', 'Verse List') }}
                        </button>
                    </div>
                </div>

                <!-- Main body -->
                <div class="flex flex-col lg:grid lg:grid-cols-3">

                    <!-- Left: verse index — hidden on mobile, collapsible via "Verse List" button -->
                    <div id="qa-index-container"
                        class="hidden lg:block lg:col-span-1 overflow-y-auto border-b lg:border-b-0 lg:border-r"
                        style="max-height: 260px; border-color: var(--lp-border); background: var(--lp-input-bg);">
                        <div id="qa-surah-header" class="px-4 py-3 border-b sticky top-0 z-10" style="border-color: var(--lp-border); background: var(--lp-surface);">
                            <div id="qa-surah-arabic" class="font-arabic text-xl text-gray-900 text-right mb-0.5 leading-relaxed" dir="rtl">—</div>
                            <div id="qa-surah-english" class="text-gray-400 text-xs">{{ $tr('ui.select_to_begin', 'Select a surah to begin') }}</div>
                            <div class="flex items-center gap-2 mt-1.5">
                                <span id="qa-surah-place" class="text-xs px-2 py-0.5 rounded-full" style="background:#d4edda; color:var(--green-mid);"></span>
                                <span id="qa-surah-count" class="text-xs text-gray-400"></span>
                            </div>
                        </div>
                        <div id="qa-verse-index" class="divide-y" style="divide-color: #f5f5f5;">
                            <div class="p-6 text-center text-gray-300 text-sm">{{ $tr('ui.verses_here', 'Verses will appear here') }}</div>
                        </div>
                    </div>

                    <!-- Right: verse reading + player (always visible) -->
                    <div class="lg:col-span-2 flex flex-col">
                        <!-- Bismillah -->
                        <div id="qa-bismillah" class="hidden text-center py-4 border-b" style="border-color: var(--lp-border);">
                            <span class="font-arabic text-xl lg:text-2xl" style="color: var(--lp-accent);">بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ</span>
                        </div>

                        <!-- Verses scroll area -->
                        <div id="qa-verses" class="overflow-y-auto px-4 py-4 lg:p-6 space-y-4 lg:space-y-5"
                            style="min-height: 200px; max-height: 300px; background: var(--lp-surface);">
                            <div id="qa-placeholder" class="flex flex-col items-center justify-center py-10 text-center">
                                <div class="font-arabic text-4xl mb-3" style="color: var(--gold);">﷽</div>
                                <p class="text-gray-400 text-sm max-w-xs">{{ $tr('ui.choose', 'Choose a Surah and a Reciter to start reading and listening.') }}</p>
                            </div>
                            <div id="qa-loading" class="hidden flex-col items-center justify-center py-10">
                                <svg class="w-7 h-7 animate-spin mb-3" style="color:var(--lp-accent);" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <p class="text-gray-400 text-sm">{{ $tr('ui.loading_verses', 'Loading verses…') }}</p>
                            </div>
                        </div>

                        <!-- Audio player -->
                        <div id="qa-player" class="border-t px-4 pt-3 pb-4 lg:px-5" style="border-color: var(--lp-border); background: var(--lp-surface);">
                            <audio id="qa-audio" preload="none" onended="qaOnAudioEnded()" onloadedmetadata="qaOnMetadata()"></audio>

                            <!-- Visualizer canvas -->
                            <canvas id="qa-canvas" class="w-full mb-2.5 rounded-xl"
                                style="display:none; height:56px; background: linear-gradient(135deg, #0d2618 0%, #0a1e12 100%); box-shadow: inset 0 1px 0 rgba(255,255,255,0.04), 0 1px 3px rgba(0,0,0,0.12);"></canvas>

                            <!-- Progress bar — always full width -->
                            <div class="mb-2.5">
                                <div id="qa-progress-track" class="relative h-2 rounded-full cursor-pointer" style="background: #f0f0f0;" onclick="qaSeek(event, this)">
                                    <div id="qa-progress-bar" class="h-2 rounded-full" style="width:0%; background: linear-gradient(90deg, var(--lp-accent), var(--gold-light));"></div>
                                </div>
                                <div class="flex justify-between items-center text-xs text-gray-400 mt-1">
                                    <span id="qa-current-time">0:00</span>
                                    <span id="qa-no-audio" class="italic text-center px-2">{{ $tr('ui.select_audio', 'Select reciter for audio') }}</span>
                                    <span id="qa-duration">0:00</span>
                                </div>
                            </div>

                            <!-- Controls row -->
                            <div class="flex items-center gap-2">
                                <!-- Avatar (sm+) -->
                                <img id="qa-reciter-avatar" src="" alt=""
                                    class="hidden sm:block w-8 h-8 rounded-full object-cover flex-shrink-0"
                                    style="border: 2px solid var(--gold);">

                                <!-- Playback buttons — centered -->
                                <div class="flex items-center gap-1 mx-auto">
                                    <button onclick="qaPrevSurah()" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-all" title="Previous Surah">
                                        <svg class="w-4 h-4 text-gray-500" fill="currentColor" viewBox="0 0 24 24"><path d="M6 6h2v12H6zm3.5 6l8.5 6V6z"/></svg>
                                    </button>
                                    <button onclick="qaSkipBackward()" class="w-7 h-7 rounded-full flex items-center justify-center hover:bg-gray-100 transition-all" title="−10s">
                                        <svg class="w-3.5 h-3.5 text-gray-400" fill="currentColor" viewBox="0 0 24 24"><path d="M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z"/></svg>
                                    </button>
                                    <button id="qa-play-btn" onclick="qaTogglePlay()"
                                        class="w-11 h-11 rounded-full flex items-center justify-center flex-shrink-0 mx-1 hover:scale-105 transition-all"
                                        style="background: linear-gradient(135deg, var(--green-dark), var(--green-mid));" disabled>
                                        <svg id="qa-icon-play" class="w-4 h-4 text-white ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        <svg id="qa-icon-pause" class="hidden w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                                        <svg id="qa-icon-loading" class="hidden w-4 h-4 text-white animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    </button>
                                    <button onclick="qaSkipForward()" class="w-7 h-7 rounded-full flex items-center justify-center hover:bg-gray-100 transition-all" title="+10s">
                                        <svg class="w-3.5 h-3.5 text-gray-400" fill="currentColor" viewBox="0 0 24 24"><path d="M12 5V1l5 5-5 5V7c-3.31 0-6 2.69-6 6s2.69 6 6 6 6-2.69 6-6h2c0 4.42-3.58 8-8 8s-8-3.58-8-8 3.58-8 8-8z"/></svg>
                                    </button>
                                    <button onclick="qaNextSurah()" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-all" title="Next Surah">
                                        <svg class="w-4 h-4 text-gray-500" fill="currentColor" viewBox="0 0 24 24"><path d="M6 18l8.5-6L6 6v12zm2-8.14L11.03 12 8 14.14V9.86zM16 6h2v12h-2z"/></svg>
                                    </button>
                                </div>

                                <!-- Volume — hidden on mobile -->
                                <div class="hidden sm:flex items-center gap-1.5 flex-shrink-0">
                                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02z"/></svg>
                                    <input type="range" id="qa-volume" min="0" max="100" value="80"
                                        class="w-16 h-1.5 rounded-full appearance-none cursor-pointer"
                                        style="accent-color: var(--lp-accent);"
                                        oninput="qaSetVolume(this.value)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <p class="text-center text-gray-400 text-sm mt-5">{{ $tr('quran.offline_note', $s['quran_offline_note']) }}</p>
        </div>
    </section>

    <!-- ===================== PRAYER TIMES HIGHLIGHT ===================== -->
    <section id="prayer" class="py-24 bg-gray-50 lp-theme">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid lg:grid-cols-2 gap-16 items-center">

                <!-- Text -->
                <div class="reveal">
                    <div class="section-divider" style="margin-left: 0;"></div>
                    <h2 class="text-4xl font-black text-gray-900 mb-6">
                        <span>{{ $tr('prayer.title', $s['prayer_title']) }}</span><br>
                        <span style="color: var(--lp-accent);">{{ $tr('prayer.highlight', $s['prayer_title_highlight']) }}</span>
                    </h2>
                    <p class="text-gray-500 text-lg leading-relaxed mb-8">{{ $tr('prayer.description', $s['prayer_description']) }}</p>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white rounded-2xl p-4 card-hover" style="border: 1px solid var(--lp-border);">
                            <div class="text-2xl mb-2">🧭</div>
                            <h4 class="font-semibold text-gray-900 text-sm mb-1">{{ $tr('prayer.qibla_title', 'Qibla Finder') }}</h4>
                            <p class="text-gray-500 text-xs">{{ $tr('prayer.qibla_desc', 'Accurate compass with improved precision') }}</p>
                        </div>
                        <div class="bg-white rounded-2xl p-4 card-hover" style="border: 1px solid var(--lp-border);">
                            <div class="text-2xl mb-2">🔔</div>
                            <h4 class="font-semibold text-gray-900 text-sm mb-1">{{ $tr('prayer.adhan_title', 'Adhan Alerts') }}</h4>
                            <p class="text-gray-500 text-xs">{{ $tr('prayer.adhan_desc', 'Multiple beautiful reciters to choose from') }}</p>
                        </div>
                        <div class="bg-white rounded-2xl p-4 card-hover" style="border: 1px solid var(--lp-border);">
                            <div class="text-2xl mb-2">🌙</div>
                            <h4 class="font-semibold text-gray-900 text-sm mb-1">{{ $tr('prayer.ramadan_title', 'Ramadan Mode') }}</h4>
                            <p class="text-gray-500 text-xs">{{ $tr('prayer.ramadan_desc', 'Iftar & Sehri times for your city') }}</p>
                        </div>
                        <div class="bg-white rounded-2xl p-4 card-hover" style="border: 1px solid var(--lp-border);">
                            <div class="text-2xl mb-2">⚙️</div>
                            <h4 class="font-semibold text-gray-900 text-sm mb-1">{{ $tr('prayer.custom_title', 'Customizable') }}</h4>
                            <p class="text-gray-500 text-xs">{{ $tr('prayer.custom_desc', 'Manual adjustments & AM/PM format') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Prayer times visual -->
                <div class="reveal" style="transition-delay: 0.2s;">
                    <div id="prayer-card" class="bg-white rounded-3xl p-6 shadow-xl max-w-sm mx-auto" style="border: 1px solid var(--lp-border);">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-gray-400 text-xs">{{ $tr('prayer.card_label', 'Today\'s Prayer Times') }}</p>
                                <p id="prayer-city" class="font-bold text-gray-900">{{ $tr('prayer.near_you_title', 'Prayer times near you') }}</p>
                                <p id="prayer-method" class="text-gray-400 text-xs hidden"></p>
                            </div>
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background: linear-gradient(135deg, var(--green-dark), var(--green-mid));">
                                <span class="text-lg" aria-hidden="true">🌙</span>
                            </div>
                        </div>
                        <button type="button" id="prayer-detect-btn" onclick="detectLocalPrayerTimes()"
                                class="w-full mb-4 py-2.5 px-4 rounded-xl text-sm font-semibold text-white transition-all flex items-center justify-center gap-2 hover:opacity-95"
                                style="background: linear-gradient(135deg, var(--green-dark), var(--green-mid));">
                            <span aria-hidden="true">📍</span>
                            <span>{{ $tr('prayer.use_location', 'Use my location') }}</span>
                        </button>
                        <div id="prayer-rows"></div>
                        <div class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <a id="prayer-city-link" href="{{ route("prayer-pages.$landingLocale.world") }}" class="font-semibold text-emerald-700 hover:underline hidden">{{ $tr('prayer.full_calendar', 'View full monthly calendar →') }}</a>
                            <a href="{{ route("prayer-pages.$landingLocale.world") }}" class="font-semibold text-emerald-700 hover:underline">{{ __('prayer_pages.world_heading', [], $landingLocale) }}</a>
                        </div>
                    </div>
                </div>
            </div>

            @if(!empty($popularCities))
            <div class="mt-14 pt-10 border-t border-gray-200 reveal">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                    <h3 class="text-lg font-bold text-gray-900">{{ $tr('prayer.popular_cities', 'Today\'s prayer times by city') }}</h3>
                    <a href="{{ route("prayer-pages.$landingLocale.world") }}" class="text-sm font-semibold text-emerald-700 hover:underline">{{ __('prayer_pages.world_heading', [], $landingLocale) }}</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                    @foreach($popularCities as $city)
                    <a href="{{ $city['urls'][$landingLocale] }}"
                       class="bg-white rounded-2xl px-4 py-3 text-sm font-semibold text-gray-900 hover:text-emerald-700 transition-all card-hover flex items-center justify-between gap-2"
                       style="border: 1px solid var(--lp-border);">
                        <span>{{ $city['names'][$landingLocale] ?? $city['names']['en'] }}</span>
                        <span class="text-emerald-700" aria-hidden="true">→</span>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </section>

    <section id="dhikr" class="py-24 bg-white lp-theme">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16 reveal">
                <div class="section-divider"></div>
                <h2 class="text-4xl font-black text-gray-900 mb-4">{{ $tr('dhikr.title', $s['dhikr_title']) }}</h2>
                <p class="text-gray-500 text-lg max-w-2xl mx-auto">{{ $tr('dhikr.description', $s['dhikr_description']) }}</p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach([
                    ['📿', 'Tasbih Counter', 'Digital dhikr counter with customizable phrases and haptic feedback.', '#d4edda', config('brand.secondary'), 'dhikr.tasbih', 'dhikr.tasbih_desc'],
                    ['🤲', 'Dua Collection', 'Comprehensive duas for morning, evening, travel, eating, and special occasions.', '#fef3c7', '#92400e', 'dhikr.dua', 'dhikr.dua_desc'],
                    ['💎', '99 Names of Allah', 'All Asma ul Husna with meanings, transliteration, and virtues.', '#ede9fe', '#6d28d9', 'dhikr.names', 'dhikr.names_desc'],
                ] as $item)
                <div class="rounded-2xl p-6 card-hover reveal" style="background: {{ $item[3] }}20; border: 1px solid {{ $item[3] }}40;">
                    <div class="text-4xl mb-4">{{ $item[0] }}</div>
                    <h3 class="font-bold text-gray-900 mb-2">{{ $tr($item[5], $item[1]) }}</h3>
                    <p class="text-gray-500 text-sm leading-relaxed">{{ $tr($item[6], $item[2]) }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ===================== TECH SPECS ===================== -->
    <section id="tech-specs" class="py-20 bg-gray-50 lp-theme">
        <div class="max-w-6xl mx-auto px-6">
            <div class="text-center mb-12 reveal">
                <h2 class="text-3xl font-black text-gray-900 mb-3">{{ $tr('tech.title', $s['tech_title']) }}</h2>
                <p class="text-gray-500">{{ $tr('tech.subtitle', $s['tech_subtitle']) }}</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @php
                    // A card changed in the admin has no translation: it keeps its own text.
                    $specKeys = ['Flutter Framework' => 'flutter', 'Cross-Platform' => 'cross', 'Free Updates' => 'updates', 'Privacy First' => 'privacy'];
                    $specKey = fn ($spec, $suffix = '') => 'tech.'.($specKeys[$spec['title'] ?? ''] ?? 'custom').$suffix;
                @endphp
                @foreach($s['tech_specs'] as $spec)
                <div class="bg-white rounded-2xl p-6 text-center card-hover reveal" style="border: 1px solid var(--lp-border);">
                    <div class="text-3xl mb-3">{{ $spec['icon'] ?? '' }}</div>
                    <h3 class="font-bold text-gray-900 mb-2 text-sm">{{ $tr($specKey($spec), $spec['title'] ?? '') }}</h3>
                    <p class="text-gray-500 text-xs leading-relaxed">{{ $tr($specKey($spec, '_desc'), $spec['description'] ?? '') }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ===================== GUIDES & HIJRI CALENDAR ===================== -->
    <section id="guides" class="py-24 bg-white lp-theme">
        <div class="max-w-7xl mx-auto px-6">
            @if($guides)
            <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                <h2 class="text-3xl font-black text-gray-900">{{ config("blog.ui.$landingLocale.hero_title") }}</h2>
                <a href="{{ \App\Http\Controllers\Quran\Blog\BlogPublicController::url($landingLocale) }}" class="text-sm font-semibold text-emerald-700 hover:underline">{{ config("blog.ui.$landingLocale.blog") }}</a>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
                @foreach($guides as $guide)
                <a href="{{ $guide['url'] }}" class="bg-white rounded-2xl p-6 card-hover" style="border: 1px solid var(--lp-border);">
                    <span class="text-xs font-semibold text-emerald-700">{{ $guide['category'] }}</span>
                    <h3 class="font-bold text-gray-900 mt-1">{{ $guide['title'] }}</h3>
                </a>
                @endforeach
            </div>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                <h2 class="text-3xl font-black text-gray-900">{{ __('hijri_pages.hub') }}</h2>
                <a href="{{ \App\Http\Controllers\HijriPageController::url($landingLocale) }}" class="text-sm font-semibold text-emerald-700 hover:underline">{{ __('hijri_pages.today_label') }}</a>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($hijriLinks as $link)
                <a href="{{ $link['url'] }}" class="bg-white rounded-2xl p-6 card-hover font-bold text-gray-900" style="border: 1px solid var(--lp-border);">{{ $link['label'] }}</a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ===================== DOWNLOAD CTA ===================== -->
    <section id="download" class="py-24 hero-gradient pattern-bg relative overflow-hidden">
        <div class="absolute top-10 right-20 w-72 h-72 rounded-full opacity-5" style="background: radial-gradient(circle, var(--gold), transparent);"></div>
        <div class="absolute bottom-10 left-10 w-48 h-48 rounded-full opacity-5" style="background: radial-gradient(circle, #ffffff, transparent);"></div>

        <div class="max-w-4xl mx-auto px-6 text-center relative">
            <div class="reveal">
                <div class="font-arabic text-gold-400 text-3xl mb-6 arabic-glow" style="color: var(--gold);">
                    الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ
                </div>
                <h2 class="text-4xl lg:text-5xl font-black text-white mb-6">
                    <span>{{ $tr('download.title', $s['download_title']) }}</span><br>
                    <span style="background: linear-gradient(135deg, var(--gold), var(--gold-light)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                        <span>{{ $tr('download.highlight', $s['download_title_highlight']) }}</span>
                    </span>
                </h2>
                <p class="text-white/70 text-lg mb-10 max-w-2xl mx-auto">{{ $tr('download.description', $s['download_description']) }}</p>

                <div class="flex flex-wrap justify-center gap-4 mb-12">
                    @if($hasAppStoreLink)
                    <a href="{{ $s['app_store_url'] }}" class="store-badge-lp sb-xl" rel="noopener" data-store-click="app_store" data-store-medium="download"><svg class="sb-icon" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg><span class="sb-text"><small>{{ $tr('download.app_store_top', 'Download on the') }}</small><strong>App Store</strong></span></a>
                    @endif
                    <a href="{{ $s['play_store_url'] }}" class="store-badge-lp sb-xl" rel="noopener" data-store-click="google_play" data-store-medium="download"><svg class="sb-icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M22.018 13.298l-3.919 2.218-3.515-3.493 3.543-3.521 3.891 2.202a1.49 1.49 0 0 1 0 2.594zM1.337.924a1.486 1.486 0 0 0-.112.568v21.017c0 .217.045.419.124.6l11.155-11.087L1.337.924zm12.207 10.065l3.258-3.238L3.45.195a1.466 1.466 0 0 0-.946-.179l11.04 10.973zm0 2.067l-11 10.933c.298.036.612-.016.906-.183l13.324-7.54-3.23-3.21z"/></svg><span class="sb-text"><small>{{ $tr('download.play_top', 'Get it on') }}</small><strong>Google Play</strong></span></a>
                </div>
            </div>
        </div>
    </section>
    </main>

    <!-- ===================== FOOTER ===================== -->
    <footer class="site-footer bg-gray-950 text-white py-16">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid md:grid-cols-4 gap-10 mb-12">
                <!-- Brand -->
                <div class="md:col-span-2">
                    <a href="{{ $canonical }}" class="inline-flex items-center mb-5" aria-label="{{ $s['app_name'] }} home">
                        @if(!empty($s['web_logo']))
                            <img src="{{ asset($s['web_logo']) }}?v=20260827" alt="{{ $s['app_name'] }}" width="190" height="48" loading="lazy" decoding="async" class="footer-logo h-12 w-auto max-w-[190px] object-contain" />
                        @else
                            <img src="{{ asset('assets/img/logo-570.webp') }}" alt="{{ $s['app_name'] }}" width="190" height="48" loading="lazy" decoding="async" class="footer-logo h-12 w-auto max-w-[190px] object-contain" />
                        @endif
                    </a>
                    <p class="text-gray-400 text-sm leading-relaxed mb-4 max-w-xs">{{ $tr('footer.description', $s['footer_description']) }}</p>
                    <div class="font-arabic text-gray-600 text-lg">
                        بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ
                    </div>
                    @include('shared.source-links', ['sourceLinksAlign' => 'flex-start'])
                </div>

                <!-- Features -->
                <div>
                    <h4 class="font-semibold text-white mb-4">{{ $tr('footer.features', 'Features') }}</h4>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="#quran" class="hover:text-white transition-colors">{{ $tr('footer.holy_quran', 'Holy Quran') }}</a></li>
                        <li><a href="#prayer" class="hover:text-white transition-colors">{{ $tr('footer.prayer_times', 'Prayer Times') }}</a></li>
                        <li><a href="{{ route("prayer-pages.$landingLocale.world") }}" class="hover:text-white transition-colors">{{ __('prayer_pages.world_heading', [], $landingLocale) }}</a></li>
                        <li><a href="{{ \App\Http\Controllers\HijriPageController::url($landingLocale) }}" class="hover:text-white transition-colors">{{ __('hijri_pages.hub', [], $landingLocale) }}</a></li>
                        <li><a href="#features" class="hover:text-white transition-colors">{{ $tr('footer.qibla', 'Qibla Finder') }}</a></li>
                        <li><a href="#features" class="hover:text-white transition-colors">{{ $tr('footer.zakat', 'Zakat Calculator') }}</a></li>
                        <li><a href="#features" class="hover:text-white transition-colors">{{ $tr('footer.mosque', 'Mosque Finder') }}</a></li>
                    </ul>
                </div>

                <!-- Links -->
                <div>
                    <h4 class="font-semibold text-white mb-4">{{ $tr('footer.links', 'Links') }}</h4>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="{{ url('privacy-policy') }}" class="hover:text-white transition-colors">{{ $tr('footer.privacy', 'Privacy Policy') }}</a></li>
                        <li><a href="{{ url('support') }}" class="hover:text-white transition-colors">{{ $tr('footer.support', 'Support') }}</a></li>
                        <li><a href="{{ \App\Http\Controllers\ContactController::url($landingLocale) }}" class="hover:text-white transition-colors">{{ __('contact.nav', [], $landingLocale) }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-gray-800 pt-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-gray-500 text-sm">
                    © {{ date('Y') }} {{ $s['app_name'] }} — <span>{{ $tr('footer.copyright', 'Islamic App. All rights reserved.') }}</span>
                </p>
                <p class="text-gray-600 text-sm">{{ $tr('footer.built', 'Built with Flutter • Laravel • Love ❤️') }}</p>
            </div>
        </div>
    </footer>

    @include('shared.language-picker-script')
    <!-- ===================== SCRIPTS ===================== -->
    <script>
        // ── Navbar scroll ────────────────────────────────────────
        const navbar = document.getElementById('navbar');
        if (navbar) window.addEventListener('scroll', () => {
            navbar.classList.toggle('navbar-scrolled', window.scrollY > 50);
        });

        // ── Mobile menu ──────────────────────────────────────────
        function toggleMenu() {
            const menu = document.getElementById('mobile-menu');
            const button = document.getElementById('menu-btn');
            if (!menu || !button) return;
            const isOpen = menu.classList.toggle('open');
            button.setAttribute('aria-expanded', String(isOpen));
            button.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
        }

        // ── Reveal on scroll ─────────────────────────────────────
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
        }, { threshold: 0.1 });
        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        // ── Smooth scroll ────────────────────────────────────────
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const target = document.querySelector(this.getAttribute('href'));
                if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            });
        });

        const PRAYER_NAMES = {
            en: { Fajr:'Fajr', Sunrise:'Sunrise', Dhuhr:'Dhuhr', Asr:'Asr', Maghrib:'Maghrib', Isha:'Isha', Next:'Next', detecting:'Detecting location…', sample:'Sample Times' },
            ar: { Fajr:'الفجر', Sunrise:'الشروق', Dhuhr:'الظهر', Asr:'العصر', Maghrib:'المغرب', Isha:'العشاء', Next:'التالي', detecting:'جارٍ تحديد الموقع…', sample:'أوقات نموذجية' },
            bn: { Fajr:'ফজর', Sunrise:'সূর্যোদয়', Dhuhr:'যোহর', Asr:'আসর', Maghrib:'মাগরিব', Isha:'ইশা', Next:'পরবর্তী', detecting:'অবস্থান শনাক্ত হচ্ছে…', sample:'নমুনা সময়' },
            hi: { Fajr:'फ़ज्र', Sunrise:'सूर्योदय', Dhuhr:'ज़ुहर', Asr:'अस्र', Maghrib:'मग़रिब', Isha:'इशा', Next:'अगली', detecting:'स्थान पता किया जा रहा है…', sample:'नमूना समय' },
            es: { Fajr:'Fajr', Sunrise:'Amanecer', Dhuhr:'Dhuhr', Asr:'Asr', Maghrib:'Maghrib', Isha:'Isha', Next:'Próxima', detecting:'Detectando ubicación…', sample:'Horarios de Muestra' },
            fr: { Fajr:'Fajr', Sunrise:'Lever du Soleil', Dhuhr:'Dhuhr', Asr:'Asr', Maghrib:'Maghrib', Isha:'Isha', Next:'Suivante', detecting:'Détection localisation…', sample:'Horaires Exemples' },
        };

        const currentLang = @json($landingLocale);

        // ── Prayer times ─────────────────────────────────────────
        const FALLBACK_PRAYERS = [
            { name:'Fajr',    time:'05:12 AM', is_next:false },
            { name:'Sunrise', time:'06:34 AM', is_next:false },
            { name:'Dhuhr',   time:'12:30 PM', is_next:false },
            { name:'Asr',     time:'04:30 PM', is_next:true  },
            { name:'Maghrib', time:'06:42 PM', is_next:false },
            { name:'Isha',    time:'08:10 PM', is_next:false },
        ];
        let detectedNearestCity = null;

        function renderPrayerRows(prayers) {
            const pn = PRAYER_NAMES[currentLang] || PRAYER_NAMES.en;
            const container = document.getElementById('prayer-rows');
            if (!container) return;
            container.innerHTML = prayers.map((p, i) => `
                <div class="flex items-center justify-between py-3 ${i < prayers.length - 1 ? 'border-b border-gray-50' : ''}">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full ${p.is_next ? 'bg-green-500 animate-pulse' : 'bg-gray-200'}"></div>
                        <span class="font-medium text-gray-900 text-sm">${escapeHtml(pn[p.name] || p.name)}</span>
                        ${p.is_next ? `<span class="text-xs px-2 py-0.5 rounded-full text-white" style="background:var(--green-mid);">${escapeHtml(pn.Next || 'Next')}</span>` : ''}
                    </div>
                    <span class="font-semibold text-sm ${p.is_next ? 'text-emerald-700' : 'text-gray-500'}" dir="ltr">${escapeHtml(p.time)}</span>
                </div>
            `).join('');
        }

        function loadPrayerTimes(lat, lng) {
            const btn = document.getElementById('prayer-detect-btn');
            const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            fetch(`/api/prayer-by-location?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}&timezone=${encodeURIComponent(timezone)}&lang=${encodeURIComponent(currentLang)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.status && Array.isArray(data.prayers)) {
                        const cityEl = document.getElementById('prayer-city');
                        cityEl.textContent = data.city;
                        const methodEl = document.getElementById('prayer-method');
                        if (methodEl && data.method_label) {
                            methodEl.textContent = data.method_label;
                            methodEl.classList.remove('hidden');
                        }
                        const cityLink = document.getElementById('prayer-city-link');
                        if (cityLink && data.nearest_city_url) {
                            detectedNearestCity = data.nearest_city || null;
                            cityLink.href = data.nearest_city_url;
                            cityLink.classList.remove('hidden');
                        }
                        cachedPrayers = data.prayers;
                        renderPrayerRows(data.prayers);
                    } else { showFallback(); }
                })
                .catch(() => showFallback())
                .finally(() => {
                    if (btn) btn.disabled = false;
                });
        }

        function showFallback() {
            const pn = PRAYER_NAMES[currentLang] || PRAYER_NAMES.en;
            const cityEl = document.getElementById('prayer-city');
            if (cityEl) {
                cityEl.textContent = pn.sample;
            }
            cachedPrayers = FALLBACK_PRAYERS;
            renderPrayerRows(FALLBACK_PRAYERS);
        }

        function detectLocalPrayerTimes() {
            const btn = document.getElementById('prayer-detect-btn');
            const pn = PRAYER_NAMES[currentLang] || PRAYER_NAMES.en;
            if (!navigator.geolocation) {
                showFallback();
                return;
            }
            if (btn) btn.disabled = true;
            const cityEl = document.getElementById('prayer-city');
            cityEl.textContent = pn.detecting;
            navigator.geolocation.getCurrentPosition(
                pos => loadPrayerTimes(pos.coords.latitude, pos.coords.longitude),
                ()  => {
                    if (btn) btn.disabled = false;
                    showFallback();
                },
                { timeout: 8000 }
            );
        }

        // Render initial sample preview without prompting geolocation on page load.
        cachedPrayers = FALLBACK_PRAYERS;
        renderPrayerRows(FALLBACK_PRAYERS);

        // ── Theme toggle ─────────────────────────────────────────
        function updateThemeIcons(isDark) {
            document.querySelectorAll('.theme-icon-sun').forEach(el => el.classList.toggle('hidden', !isDark));
            document.querySelectorAll('.theme-icon-moon').forEach(el => el.classList.toggle('hidden', isDark));
        }

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('zabi_theme', isDark ? 'dark' : 'light');
            updateThemeIcons(isDark);
        }

        updateThemeIcons(document.documentElement.classList.contains('dark'));

        // ════════════════════════════════════════════════════════
        function escapeHtml(str) {
            return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }

        // QURAN AUDIO PLAYER MODULE
        // ════════════════════════════════════════════════════════

        // All 114 surahs hardcoded — avoids /api/chapters which requires translator_id
        const QA_SURAHS = [
            {id:1,  ar:'الفاتحة',   en:'Al-Fatiha',       v:7},
            {id:2,  ar:'البقرة',    en:'Al-Baqarah',      v:286},
            {id:3,  ar:'آل عمران',  en:"Ali 'Imran",      v:200},
            {id:4,  ar:'النساء',    en:"An-Nisa",         v:176},
            {id:5,  ar:'المائدة',   en:'Al-Maidah',       v:120},
            {id:6,  ar:'الأنعام',   en:"Al-An'am",        v:165},
            {id:7,  ar:'الأعراف',   en:"Al-A'raf",        v:206},
            {id:8,  ar:'الأنفال',   en:'Al-Anfal',        v:75},
            {id:9,  ar:'التوبة',    en:'At-Tawbah',       v:129},
            {id:10, ar:'يونس',      en:'Yunus',           v:109},
            {id:11, ar:'هود',       en:'Hud',             v:123},
            {id:12, ar:'يوسف',      en:'Yusuf',           v:111},
            {id:13, ar:'الرعد',     en:"Ar-Ra'd",         v:43},
            {id:14, ar:'إبراهيم',   en:'Ibrahim',         v:52},
            {id:15, ar:'الحجر',     en:'Al-Hijr',         v:99},
            {id:16, ar:'النحل',     en:'An-Nahl',         v:128},
            {id:17, ar:'الإسراء',   en:"Al-Isra",         v:111},
            {id:18, ar:'الكهف',     en:'Al-Kahf',         v:110},
            {id:19, ar:'مريم',      en:'Maryam',          v:98},
            {id:20, ar:'طه',        en:'Ta-Ha',           v:135},
            {id:21, ar:'الأنبياء',  en:'Al-Anbiya',       v:112},
            {id:22, ar:'الحج',      en:'Al-Hajj',         v:78},
            {id:23, ar:'المؤمنون',  en:"Al-Mu'minun",     v:118},
            {id:24, ar:'النور',     en:'An-Nur',          v:64},
            {id:25, ar:'الفرقان',   en:'Al-Furqan',       v:77},
            {id:26, ar:'الشعراء',   en:"Ash-Shu'ara",     v:227},
            {id:27, ar:'النمل',     en:'An-Naml',         v:93},
            {id:28, ar:'القصص',     en:'Al-Qasas',        v:88},
            {id:29, ar:'العنكبوت',  en:'Al-Ankabut',      v:69},
            {id:30, ar:'الروم',     en:'Ar-Rum',          v:60},
            {id:31, ar:'لقمان',     en:'Luqman',          v:34},
            {id:32, ar:'السجدة',    en:'As-Sajdah',       v:30},
            {id:33, ar:'الأحزاب',   en:'Al-Ahzab',        v:73},
            {id:34, ar:'سبأ',       en:'Saba',            v:54},
            {id:35, ar:'فاطر',      en:'Fatir',           v:45},
            {id:36, ar:'يس',        en:'Ya-Sin',          v:83},
            {id:37, ar:'الصافات',   en:'As-Saffat',       v:182},
            {id:38, ar:'ص',         en:'Sad',             v:88},
            {id:39, ar:'الزمر',     en:'Az-Zumar',        v:75},
            {id:40, ar:'غافر',      en:'Ghafir',          v:85},
            {id:41, ar:'فصلت',      en:'Fussilat',        v:54},
            {id:42, ar:'الشورى',    en:'Ash-Shura',       v:53},
            {id:43, ar:'الزخرف',    en:'Az-Zukhruf',      v:89},
            {id:44, ar:'الدخان',    en:'Ad-Dukhan',       v:59},
            {id:45, ar:'الجاثية',   en:'Al-Jathiyah',     v:37},
            {id:46, ar:'الأحقاف',   en:'Al-Ahqaf',        v:35},
            {id:47, ar:'محمد',      en:'Muhammad',        v:38},
            {id:48, ar:'الفتح',     en:'Al-Fath',         v:29},
            {id:49, ar:'الحجرات',   en:'Al-Hujurat',      v:18},
            {id:50, ar:'ق',         en:'Qaf',             v:45},
            {id:51, ar:'الذاريات',  en:'Adh-Dhariyat',    v:60},
            {id:52, ar:'الطور',     en:'At-Tur',          v:49},
            {id:53, ar:'النجم',     en:'An-Najm',         v:62},
            {id:54, ar:'القمر',     en:'Al-Qamar',        v:55},
            {id:55, ar:'الرحمن',    en:'Ar-Rahman',       v:78},
            {id:56, ar:'الواقعة',   en:"Al-Waqi'ah",      v:96},
            {id:57, ar:'الحديد',    en:'Al-Hadid',        v:29},
            {id:58, ar:'المجادلة',  en:'Al-Mujadila',     v:22},
            {id:59, ar:'الحشر',     en:'Al-Hashr',        v:24},
            {id:60, ar:'الممتحنة',  en:'Al-Mumtahanah',   v:13},
            {id:61, ar:'الصف',      en:'As-Saf',          v:14},
            {id:62, ar:'الجمعة',    en:"Al-Jumu'ah",      v:11},
            {id:63, ar:'المنافقون', en:'Al-Munafiqun',    v:11},
            {id:64, ar:'التغابن',   en:'At-Taghabun',     v:18},
            {id:65, ar:'الطلاق',    en:'At-Talaq',        v:12},
            {id:66, ar:'التحريم',   en:'At-Tahrim',       v:12},
            {id:67, ar:'الملك',     en:'Al-Mulk',         v:30},
            {id:68, ar:'القلم',     en:'Al-Qalam',        v:52},
            {id:69, ar:'الحاقة',    en:'Al-Haqqah',       v:52},
            {id:70, ar:'المعارج',   en:"Al-Ma'arij",      v:44},
            {id:71, ar:'نوح',       en:'Nuh',             v:28},
            {id:72, ar:'الجن',      en:'Al-Jinn',         v:28},
            {id:73, ar:'المزمل',    en:'Al-Muzzammil',    v:20},
            {id:74, ar:'المدثر',    en:'Al-Muddaththir',  v:56},
            {id:75, ar:'القيامة',   en:'Al-Qiyamah',      v:40},
            {id:76, ar:'الإنسان',   en:'Al-Insan',        v:31},
            {id:77, ar:'المرسلات',  en:'Al-Mursalat',     v:50},
            {id:78, ar:'النبأ',     en:"An-Naba",         v:40},
            {id:79, ar:'النازعات',  en:"An-Nazi'at",      v:46},
            {id:80, ar:'عبس',       en:'Abasa',           v:42},
            {id:81, ar:'التكوير',   en:'At-Takwir',       v:29},
            {id:82, ar:'الانفطار',  en:'Al-Infitar',      v:19},
            {id:83, ar:'المطففين',  en:'Al-Mutaffifin',   v:36},
            {id:84, ar:'الانشقاق',  en:'Al-Inshiqaq',     v:25},
            {id:85, ar:'البروج',    en:'Al-Buruj',        v:22},
            {id:86, ar:'الطارق',    en:'At-Tariq',        v:17},
            {id:87, ar:'الأعلى',    en:"Al-A'la",         v:19},
            {id:88, ar:'الغاشية',   en:'Al-Ghashiyah',    v:26},
            {id:89, ar:'الفجر',     en:'Al-Fajr',         v:30},
            {id:90, ar:'البلد',     en:'Al-Balad',        v:20},
            {id:91, ar:'الشمس',     en:'Ash-Shams',       v:15},
            {id:92, ar:'الليل',     en:'Al-Layl',         v:21},
            {id:93, ar:'الضحى',     en:'Ad-Duhaa',        v:11},
            {id:94, ar:'الشرح',     en:'Ash-Sharh',       v:8},
            {id:95, ar:'التين',     en:'At-Tin',          v:8},
            {id:96, ar:'العلق',     en:"Al-'Alaq",        v:19},
            {id:97, ar:'القدر',     en:'Al-Qadr',         v:5},
            {id:98, ar:'البينة',    en:'Al-Bayyinah',     v:8},
            {id:99, ar:'الزلزلة',   en:'Az-Zalzalah',     v:8},
            {id:100,ar:'العاديات',  en:"Al-'Adiyat",      v:11},
            {id:101,ar:'القارعة',   en:"Al-Qari'ah",      v:11},
            {id:102,ar:'التكاثر',   en:'At-Takathur',     v:8},
            {id:103,ar:'العصر',     en:"Al-'Asr",         v:3},
            {id:104,ar:'الهمزة',    en:'Al-Humazah',      v:9},
            {id:105,ar:'الفيل',     en:'Al-Fil',          v:5},
            {id:106,ar:'قريش',      en:'Quraysh',         v:4},
            {id:107,ar:'الماعون',   en:"Al-Ma'un",        v:7},
            {id:108,ar:'الكوثر',    en:'Al-Kawthar',      v:3},
            {id:109,ar:'الكافرون',  en:'Al-Kafirun',      v:6},
            {id:110,ar:'النصر',     en:'An-Nasr',         v:3},
            {id:111,ar:'المسد',     en:'Al-Masad',        v:5},
            {id:112,ar:'الإخلاص',   en:'Al-Ikhlas',       v:4},
            {id:113,ar:'الفلق',     en:'Al-Falaq',        v:5},
            {id:114,ar:'الناس',     en:'An-Nas',          v:6},
        ];

        const qa = {
            reciterSuras: {},
            currentSurah: null,
            translatorId: null,
            showTranslation: true,
            audioLoaded: false,
            autoPlay: false,
        };

        // Expand index container height on desktop
        (function qaResponsiveIndex() {
            function applyHeight() {
                const el = document.getElementById('qa-index-container');
                if (!el) return;
                el.style.maxHeight = window.innerWidth >= 1024 ? '540px' : '260px';
            }
            applyHeight();
            window.addEventListener('resize', applyHeight);
        })();

        // Populate surah dropdown immediately (no API needed)
        (function qaInit() {
            // Surah dropdown
            const sel = document.getElementById('qa-surah-select');
            QA_SURAHS.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.id + '. ' + s.ar + '  –  ' + s.en;
                opt.style.background = '{{ config('brand.primary') }}';
                sel.appendChild(opt);
            });

            // Translators → tabs
            fetch('/api/translators')
                .then(r => r.json())
                .then(data => {
                    const list = data.data || [];
                    const tabWrap = document.getElementById('qa-translator-tabs');
                    tabWrap.innerHTML = '';
                    list.forEach((t, i) => {
                        const btn = document.createElement('button');
                        btn.className = 'qa-translator-tab flex-shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap';
                        btn.dataset.tid = t.id;
                        // Show language + short name, e.g. "EN – Sahih"
                        btn.textContent = (t.language_code ? t.language_code.toUpperCase() : t.language) + ' – ' + (t.short_name || t.full_name);
                        btn.title = t.full_name;
                        btn.onclick = () => qaSetTranslator(t.id);
                        qaStyleTab(btn, false);
                        if (i === 0) {
                            qa.translatorId = t.id;
                            qaStyleTab(btn, true);
                        }
                        tabWrap.appendChild(btn);
                    });
                })
                .catch(() => {
                    document.getElementById('qa-translator-tabs').innerHTML =
                        '<span class="text-white/30 text-xs py-1.5">No translators found</span>';
                });

            // Reciters
            fetch('/api/reciters')
                .then(r => r.json())
                .then(data => {
                    const list = data.data || [];
                    const rSel = document.getElementById('qa-reciter-select');
                    list.forEach(rec => {
                        const opt = document.createElement('option');
                        opt.value = rec.id;
                        opt.textContent = rec.name;
                        opt.style.background = '{{ config('brand.primary') }}';
                        rSel.appendChild(opt);
                    });
                    if (list.length > 0) rSel.value = list[0].id;
                })
                .catch(() => {});
        })();

        function qaStyleTab(btn, active) {
            btn.style.cssText = active
                ? 'background:rgba(212,168,67,0.25);color:#d4a843;border:1px solid rgba(212,168,67,0.5);'
                : 'background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.55);border:1px solid rgba(255,255,255,0.12);';
        }

        function qaSetTranslator(id) {
            qa.translatorId = id;
            document.querySelectorAll('.qa-translator-tab').forEach(btn => {
                qaStyleTab(btn, btn.dataset.tid == id);
            });
            if (qa.currentSurah) qaFetchVerses(qa.currentSurah.id);
        }

        function qaLoadSurah(surahId) {
            if (!surahId) return;
            const ch = QA_SURAHS.find(s => s.id == surahId);
            if (!ch) return;

            qa.currentSurah = { id: ch.id, arabicName: ch.ar, englishName: ch.en, versesCount: ch.v };

            document.getElementById('qa-surah-arabic').textContent = ch.ar;
            document.getElementById('qa-surah-english').textContent = ch.en;
            document.getElementById('qa-surah-count').textContent = ch.v + ' verses';
            document.getElementById('qa-surah-place').textContent = '';
            document.getElementById('qa-bismillah').classList.toggle('hidden', ch.id === 9);

            qaFetchVerses(ch.id);
        }

        function qaFetchVerses(surahId) {
            if (!qa.translatorId) {
                // translators still loading — retry briefly
                setTimeout(() => { if (qa.translatorId) qaFetchVerses(surahId); }, 600);
                return;
            }

            // Show loading state
            document.getElementById('qa-placeholder').style.display = 'none';
            const loading = document.getElementById('qa-loading');
            loading.classList.remove('hidden');
            loading.style.display = 'flex';
            const versesContainer = document.getElementById('qa-verses');
            versesContainer.querySelectorAll('.qa-verse-card').forEach(el => el.remove());
            document.getElementById('qa-verse-index').innerHTML =
                '<div class="p-6 text-center text-gray-300 text-sm">Loading…</div>';

            fetch('/api/verses/' + surahId + '?translator_id=' + qa.translatorId)
                .then(r => r.json())
                .then(data => {
                    loading.style.display = 'none';

                    if (!data.data?.chapter_info?.length) {
                        const msg = document.createElement('div');
                        msg.className = 'qa-verse-card py-10 text-center text-gray-400 text-sm';
                        msg.textContent = {{ Illuminate\Support\Js::from($tr('ui.no_translation', 'No translation data available for this surah.')) }};
                        versesContainer.appendChild(msg);
                        return;
                    }

                    // Flatten pages → verses
                    const verses = data.data.chapter_info.flatMap(p => p.page_verses);

                    // Verse index (left panel)
                    const idx = document.getElementById('qa-verse-index');
                    idx.innerHTML = '';
                    verses.forEach((v, i) => {
                        const div = document.createElement('div');
                        div.className = 'qa-idx-item flex items-center gap-3 px-4 py-2.5 cursor-pointer transition-colors';
                        div.dataset.verse = i;
                        div.style.cssText = 'border-bottom:1px solid var(--lp-border);';
                        div.onmouseenter = () => { div.style.background = 'var(--lp-track)'; };
                        div.onmouseleave = () => { div.style.background = ''; };
                        const preview = v.arabic_name.length > 38 ? v.arabic_name.substring(0, 38) + '…' : v.arabic_name;
                        div.innerHTML = `
                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs flex-shrink-0 font-semibold" style="background:var(--lp-track);color:var(--lp-text-soft);">${v.verses_number}</div>
                            <span class="font-arabic text-right flex-1 text-sm leading-relaxed text-gray-600" dir="rtl">${preview}</span>
                        `;
                        div.addEventListener('click', () => qaScrollToVerse(i));
                        idx.appendChild(div);
                    });

                    // Verse reading cards (right panel)
                    verses.forEach((v, i) => {
                        const card = document.createElement('div');
                        card.className = 'qa-verse-card rounded-2xl p-4 lg:p-5 transition-all';
                        card.dataset.verse = i;
                        card.style.cssText = 'background:var(--lp-input-bg); border:1px solid var(--lp-border);';
                        card.innerHTML = `
                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
                                    style="background:linear-gradient(135deg,var(--green-dark),var(--green-mid));color:white;">${v.verses_number}</div>
                                <div class="h-px flex-1" style="background:var(--lp-border);"></div>
                            </div>
                            <p class="font-arabic text-xl lg:text-2xl text-gray-900 text-right mb-3"
                                dir="rtl" style="line-height:2.2;">${v.arabic_name}</p>
                            ${v.english_transliteration
                                ? `<p class="text-gray-400 text-xs italic mb-2 leading-relaxed">${escapeHtml(v.english_transliteration)}</p>`
                                : ''}
                            <p class="qa-translation text-gray-500 text-sm leading-relaxed${qa.showTranslation ? '' : ' hidden'}">${escapeHtml(v.translated_name || '')}</p>
                        `;
                        versesContainer.appendChild(card);
                    });

                    qaLoadAudio();
                })
                .catch(() => {
                    loading.style.display = 'none';
                    const msg = document.createElement('div');
                    msg.className = 'qa-verse-card py-10 text-center text-gray-400 text-sm';
                    msg.textContent = {{ Illuminate\Support\Js::from($tr('ui.load_error', 'Could not load verses. Please check your connection.')) }};
                    versesContainer.appendChild(msg);
                });
        }

        function qaScrollToVerse(idx) {
            // Scroll right panel (reading area) to the verse card
            const versesContainer = document.getElementById('qa-verses');
            const card = versesContainer.querySelector(`.qa-verse-card[data-verse="${idx}"]`);
            if (card) {
                const offset = card.offsetTop - versesContainer.offsetTop - 16;
                versesContainer.scrollTo({ top: offset, behavior: 'smooth' });
                // Brief highlight
                card.style.background = 'var(--lp-flash-bg)';
                card.style.borderColor = 'var(--lp-accent)';
                setTimeout(() => {
                    card.style.background = 'var(--lp-input-bg)';
                    card.style.borderColor = 'var(--lp-border)';
                }, 1200);
            }

            // Scroll left panel (index) to the matching index item
            const indexContainer = document.getElementById('qa-index-container');
            const idxItem = document.querySelector(`.qa-idx-item[data-verse="${idx}"]`);
            if (idxItem && indexContainer) {
                const header = document.getElementById('qa-surah-header');
                const headerH = header ? header.offsetHeight : 0;
                const offset = idxItem.offsetTop - indexContainer.offsetTop - headerH;
                indexContainer.scrollTo({ top: offset, behavior: 'smooth' });
            }
        }

        function qaLoadAudio() {
            const reciterSel = document.getElementById('qa-reciter-select');
            const reciterId = reciterSel.value;
            if (!reciterId || !qa.currentSurah) {
                document.getElementById('qa-no-audio').style.display = '';
                document.getElementById('qa-play-btn').disabled = true;
                return;
            }

            // Check cache
            if (qa.reciterSuras[reciterId]) {
                qaSetAudio(reciterId);
                return;
            }

            // Fetch reciter suras
            fetch('/api/reciter-sura/' + reciterId)
                .then(r => r.json())
                .then(data => {
                    if (data.data) {
                        qa.reciterSuras[reciterId] = data.data;
                        // Update avatar
                        if (data.data.length > 0) {
                            const avatar = document.getElementById('qa-reciter-avatar');
                            avatar.src = data.data[0].reciter_avatar || '';
                            avatar.classList.toggle('hidden', !data.data[0].reciter_avatar);
                        }
                    }
                    qaSetAudio(reciterId);
                })
                .catch(() => {
                    document.getElementById('qa-no-audio').style.display = '';
                });
        }

        function qaSetAudio(reciterId) {
            if (!qa.currentSurah) return;
            const suras = qa.reciterSuras[reciterId] || [];
            const match = suras.find(s => parseInt(s.number) === parseInt(qa.currentSurah.id));
            const audio = document.getElementById('qa-audio');
            const noAudio = document.getElementById('qa-no-audio');
            const playBtn = document.getElementById('qa-play-btn');

            // Stop everything and reset UI for the new surah
            audio.pause();
            qavStop();
            qaResetProgressUI();
            document.getElementById('qa-icon-pause').classList.add('hidden');
            document.getElementById('qa-icon-loading').classList.add('hidden');
            document.getElementById('qa-icon-play').classList.remove('hidden');

            if (match && match.path) {
                audio.src = match.path;
                audio.volume = (document.getElementById('qa-volume').value || 80) / 100;
                audio.load();
                qa.audioLoaded = true;
                noAudio.style.display = 'none';
                playBtn.disabled = false;
                // Set duration from API metadata (corrected by loadedmetadata event later)
                if (match.duration) {
                    document.getElementById('qa-duration').textContent = qaFmtTime(match.duration / 1000);
                }

                // Auto-play if advancing from previous surah ending
                if (qa.autoPlay) {
                    qa.autoPlay = false;
                    qavInit();
                    document.getElementById('qa-icon-play').classList.add('hidden');
                    document.getElementById('qa-icon-loading').classList.remove('hidden');
                    audio.play()
                        .then(() => {
                            document.getElementById('qa-icon-loading').classList.add('hidden');
                            document.getElementById('qa-icon-pause').classList.remove('hidden');
                            qavStart();
                            qaStartProgress();
                        })
                        .catch(() => {
                            document.getElementById('qa-icon-loading').classList.add('hidden');
                            document.getElementById('qa-icon-play').classList.remove('hidden');
                        });
                }
            } else {
                audio.src = '';
                qa.audioLoaded = false;
                qa.autoPlay = false;
                noAudio.style.display = '';
                playBtn.disabled = true;
                noAudio.textContent = suras.length === 0 ? 'No audio from this reciter' : 'Audio not available for this surah';
            }
        }

        // ── Frequency Visualizer ─────────────────────────────────
        const qav = { ctx: null, analyser: null, source: null, raf: null, peaks: [] };

        function qavInit() {
            if (qav.ctx) {
                // AudioContext may be suspended after page inactivity
                if (qav.ctx.state === 'suspended') qav.ctx.resume();
                return;
            }
            const audio = document.getElementById('qa-audio');
            try {
                qav.ctx      = new (window.AudioContext || window.webkitAudioContext)();
                qav.source   = qav.ctx.createMediaElementSource(audio);
                qav.analyser = qav.ctx.createAnalyser();
                qav.analyser.fftSize          = 256;   // 128 frequency bins
                qav.analyser.smoothingTimeConstant = 0.78;
                qav.source.connect(qav.analyser);
                qav.analyser.connect(qav.ctx.destination);
            } catch(e) { /* Web Audio not supported */ }
        }

        function qavStart() {
            if (!qav.analyser) return;
            const canvas = document.getElementById('qa-canvas');
            canvas.style.display = 'block';

            const bins = qav.analyser.frequencyBinCount;
            qav.peaks = new Float32Array(bins).fill(0);
            const ctx2d = canvas.getContext('2d');
            const dpr   = window.devicePixelRatio || 1;
            let lastCssW = 0;

            function syncSize() {
                // getBoundingClientRect gives the true CSS pixel width
                const cssW = Math.round(canvas.getBoundingClientRect().width);
                const cssH = 56;
                if (cssW === lastCssW) return;
                lastCssW = cssW;
                // Set physical buffer size (dpr-aware for crisp rendering)
                canvas.width  = cssW * dpr;
                canvas.height = cssH * dpr;
                ctx2d.scale(dpr, dpr);
            }

            function draw() {
                qav.raf = requestAnimationFrame(draw);
                syncSize();

                const W = lastCssW;
                const H = 56;
                if (!W) return;

                const data = new Uint8Array(bins);
                qav.analyser.getByteFrequencyData(data);

                ctx2d.clearRect(0, 0, W, H);

                // Use lower 65% of bins (bass + mids, skip ultrasonic noise)
                const useBins = Math.floor(bins * 0.65);
                const gap     = 2;
                const barW    = Math.max(2, Math.floor((W - gap * useBins) / useBins));
                const step    = barW + gap;

                // Shared vertical gradient (created once per frame is fine)
                const grad = ctx2d.createLinearGradient(0, H, 0, 0);
                grad.addColorStop(0,    '{{ config('brand.secondary') }}');
                grad.addColorStop(0.55, '#2d8a54');
                grad.addColorStop(1,    '#d4a843');

                for (let i = 0; i < useBins; i++) {
                    const ratio = data[i] / 255;
                    const barH  = Math.max(2, ratio * (H - 4));
                    const x     = i * step;
                    const y     = H - barH;

                    ctx2d.fillStyle = grad;

                    // Rounded-top bar
                    const r = Math.min(barW / 2, 2.5);
                    ctx2d.beginPath();
                    ctx2d.moveTo(x + r, y);
                    ctx2d.lineTo(x + barW - r, y);
                    ctx2d.quadraticCurveTo(x + barW, y, x + barW, y + r);
                    ctx2d.lineTo(x + barW, H);
                    ctx2d.lineTo(x, H);
                    ctx2d.lineTo(x, y + r);
                    ctx2d.quadraticCurveTo(x, y, x + r, y);
                    ctx2d.closePath();
                    ctx2d.fill();

                    // Falling peak line
                    qav.peaks[i] = ratio > qav.peaks[i]
                        ? ratio
                        : Math.max(0, qav.peaks[i] - 0.013);
                    const peakY = H - qav.peaks[i] * (H - 4) - 3;
                    ctx2d.fillStyle = 'rgba(212,168,67,0.9)';
                    ctx2d.fillRect(x, peakY, barW, 2);
                }
            }
            draw();
        }

        function qavStop() {
            if (qav.raf) { cancelAnimationFrame(qav.raf); qav.raf = null; }
            const canvas = document.getElementById('qa-canvas');
            if (!canvas) return;
            const ctx2d = canvas.getContext('2d');
            if (ctx2d) ctx2d.clearRect(0, 0, canvas.width, canvas.height);
            canvas.style.display = 'none';
            canvas.width = 0; // reset so next qavStart re-syncs size fresh
        }
        // ─────────────────────────────────────────────────────────

        function qaTogglePlay() {
            const audio = document.getElementById('qa-audio');
            if (!qa.audioLoaded || !audio.src) return;
            if (audio.paused) {
                qavInit();
                document.getElementById('qa-icon-play').classList.add('hidden');
                document.getElementById('qa-icon-loading').classList.remove('hidden');
                audio.play()
                    .then(() => {
                        document.getElementById('qa-icon-loading').classList.add('hidden');
                        document.getElementById('qa-icon-pause').classList.remove('hidden');
                        qavStart();
                        qaStartProgress();
                    })
                    .catch(() => {
                        document.getElementById('qa-icon-loading').classList.add('hidden');
                        document.getElementById('qa-icon-play').classList.remove('hidden');
                    });
            } else {
                audio.pause();
                document.getElementById('qa-icon-pause').classList.add('hidden');
                document.getElementById('qa-icon-play').classList.remove('hidden');
                qavStop();
                qaStopProgress();
            }
        }

        function qaOnAudioEnded() {
            qavStop();
            qaStopProgress();
            const currentId = qa.currentSurah?.id;
            if (currentId && currentId < 114) {
                qa.autoPlay = true;
                const nextId = currentId + 1;
                document.getElementById('qa-surah-select').value = nextId;
                qaLoadSurah(nextId);
            } else {
                document.getElementById('qa-icon-pause').classList.add('hidden');
                document.getElementById('qa-icon-play').classList.remove('hidden');
                qaResetProgressUI();
            }
        }

        // ── Progress polling (replaces unreliable ontimeupdate) ───
        let qaPollTimer = null;

        function qaStartProgress() {
            qaStopProgress();
            qaPollTimer = setInterval(() => {
                const audio = document.getElementById('qa-audio');
                const dur = audio.duration;
                if (!dur || isNaN(dur) || !isFinite(dur)) return;
                const pct = Math.min(100, (audio.currentTime / dur) * 100);
                document.getElementById('qa-progress-bar').style.width = pct + '%';
                document.getElementById('qa-current-time').textContent = qaFmtTime(audio.currentTime);
            }, 250);
        }

        function qaStopProgress() {
            if (qaPollTimer) { clearInterval(qaPollTimer); qaPollTimer = null; }
        }

        function qaResetProgressUI() {
            qaStopProgress();
            document.getElementById('qa-progress-bar').style.width = '0%';
            document.getElementById('qa-current-time').textContent = '0:00';
            document.getElementById('qa-duration').textContent = '0:00';
        }

        function qaOnMetadata() {
            const audio = document.getElementById('qa-audio');
            const dur = audio.duration;
            if (dur && isFinite(dur)) {
                document.getElementById('qa-duration').textContent = qaFmtTime(dur);
            }
        }

        function qaSeek(event, bar) {
            const audio = document.getElementById('qa-audio');
            if (!audio.duration) return;
            const rect = bar.getBoundingClientRect();
            const pct = Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width));
            audio.currentTime = pct * audio.duration;
        }

        function qaSkipBackward() {
            const audio = document.getElementById('qa-audio');
            audio.currentTime = Math.max(0, audio.currentTime - 10);
        }

        function qaSkipForward() {
            const audio = document.getElementById('qa-audio');
            audio.currentTime = Math.min(audio.duration || 0, audio.currentTime + 10);
        }

        function qaPrevSurah() {
            const currentId = qa.currentSurah?.id;
            if (!currentId || currentId <= 1) return;
            const prevId = currentId - 1;
            document.getElementById('qa-surah-select').value = prevId;
            qaLoadSurah(prevId);
        }

        function qaNextSurah() {
            const currentId = qa.currentSurah?.id;
            if (!currentId || currentId >= 114) return;
            const nextId = currentId + 1;
            document.getElementById('qa-surah-select').value = nextId;
            qaLoadSurah(nextId);
        }

        function qaSetVolume(val) {
            document.getElementById('qa-audio').volume = val / 100;
        }

        function qaToggleIndex() {
            const container = document.getElementById('qa-index-container');
            const btn = document.getElementById('qa-idx-toggle');
            const isHidden = container.classList.contains('hidden');
            container.classList.toggle('hidden', !isHidden);
            btn.style.background = isHidden ? 'rgba(212,168,67,0.2)' : 'rgba(255,255,255,0.1)';
            btn.style.color      = isHidden ? '#d4a843' : 'rgba(255,255,255,0.8)';
            btn.style.borderColor= isHidden ? 'rgba(212,168,67,0.3)' : 'rgba(255,255,255,0.2)';
        }

        function qaToggleTranslation() {
            qa.showTranslation = !qa.showTranslation;
            document.querySelectorAll('.qa-translation').forEach(el => {
                el.classList.toggle('hidden', !qa.showTranslation);
            });
            const btn = document.getElementById('qa-trans-toggle');
            btn.style.background = qa.showTranslation ? 'rgba(212,168,67,0.2)' : 'rgba(255,255,255,0.08)';
            btn.style.color = qa.showTranslation ? '#d4a843' : 'rgba(255,255,255,0.5)';
            btn.style.borderColor = qa.showTranslation ? 'rgba(212,168,67,0.3)' : 'rgba(255,255,255,0.15)';
        }

        function qaFmtTime(seconds) {
            if (!seconds || isNaN(seconds)) return '0:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return m + ':' + String(s).padStart(2, '0');
        }
    </script>

    @if($showBuy)
    <a href="{{ $s['codecanyon_url'] }}" target="_blank"
       style="position:fixed;bottom:28px;right:28px;z-index:9999;display:flex;align-items:center;gap:8px;padding:12px 20px;border-radius:50px;background:linear-gradient(135deg,#81B441,#5d8f2a);color:#fff;font-family:'Inter',sans-serif;font-size:14px;font-weight:600;text-decoration:none;box-shadow:0 4px 20px rgba(0,0,0,0.35);transition:transform 0.2s,box-shadow 0.2s;"
       onmouseover="this.style.transform='scale(1.06)';this.style.boxShadow='0 6px 28px rgba(0,0,0,0.45)';"
       onmouseout="this.style.transform='scale(1)';this.style.boxShadow='0 4px 20px rgba(0,0,0,0.35)';">
        <img src="{{ asset('assets/img/icons/buy_now.png') }}" alt="" width="20" height="20" style="display:inline-block;flex-shrink:0;">
        {{ $tr('nav.buy_btn', 'Buy Now') }}
    </a>
    @endif

</body>
</html>
