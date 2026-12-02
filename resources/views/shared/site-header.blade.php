{{-- Site header shared by the home page, the blog, the prayer times and the Hijri pages.
     Expects $locale; optional $clientSide (home page: language switched in the browser),
     $alternates (language tag => url, for the language picker), $menuCurrent (SiteMenu key). --}}
@php
    $shClientSide = $clientSide ?? false;
    $shHome = rtrim(config('seo.site_url'), '/').'/'.($locale === 'en' ? '' : '?lang='.$locale);
    $shItems = \App\Support\SiteMenu::items($locale);
    $shCurrent = $menuCurrent ?? null;
    $shMenuLabel = config("blog.ui.$locale.nav_menu", 'Menu');
@endphp
@once
@include('shared.language-picker-styles')
<style>
    .sh { position: sticky; top: 0; z-index: 50; border-bottom: 1px solid rgba(255,255,255,.1); background: {{ config('brand.primary') }}f5; backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); color: #fff; font-family: "Segoe UI", Tahoma, Arial, sans-serif; line-height: 1.6; }
    .sh *, .sh *::before, .sh *::after { box-sizing: border-box; }
    .sh, .sh a, .sh summary, .sh span, .sh small, .sh strong { font-family: "Segoe UI", Tahoma, Arial, sans-serif; letter-spacing: normal; }
    .sh a { color: inherit; text-decoration: none; }
    .sh-in { width: min(1160px, calc(100% - 32px)); margin-inline: auto; min-height: 74px; display: flex; align-items: center; justify-content: space-between; gap: 22px; }
    .sh-brand { display: flex; align-items: center; gap: 13px; flex-shrink: 0; }
    .sh-brand img { display: block; width: 170px; height: 46px; object-fit: contain; flex-shrink: 0; max-width: none; }
    .sh-tagline { max-width: 145px; color: #b9d6cb; font-weight: 500; font-size: 11.5px; line-height: 1.25; }
    @media (max-width: 1320px) { .sh-tagline { display: none; } }
    .sh-links { display: flex; align-items: center; gap: 22px; margin-inline-end: auto; }
    .sh-links a { color: rgba(255,255,255,.75); font-size: 14.1px; font-weight: 500; white-space: nowrap; transition: color .15s; }
    .sh-links a:hover, .sh-links a[aria-current] { color: #fff; }
    .sh-links a[aria-current] { font-weight: 700; }
    .sh-actions { display: flex; align-items: center; gap: 10px; }
    .sh .app-store-links { display: flex; flex-wrap: wrap; gap: 12px; }
    .sh .store-badge { display: inline-flex; align-items: center; gap: 9px; height: 50px; padding: 0 16px 0 13px; border-radius: 10px; background: #000; border: 1px solid #a6a6a6; color: #fff; text-decoration: none; white-space: nowrap; flex: 0 0 auto; transition: transform .15s, background .15s; }
    .sh .store-badge:hover { transform: translateY(-1px); background: #111; color: #fff; }
    .sh .store-badge svg { width: 26px; height: 26px; flex-shrink: 0; }
    .sh .store-badge--icon { width: 46px; height: 46px; padding: 0; justify-content: center; }
    .sh .store-badge--icon svg { width: 24px; height: 24px; }
    .sh .store-badge-text { display: flex; flex-direction: column; line-height: 1.05; text-align: start; }
    .sh .store-badge-text small { font-size: 10.6px; font-weight: 500; }
    .sh .store-badge-text strong { font-size: 17.9px; font-weight: 600; letter-spacing: -.01em; }
    .sh-burger { display: none; padding: 0; margin: 0; background: none; border: 0; border-radius: 0; }
    .sh-burger > summary { list-style: none; cursor: pointer; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; color: #fff; border-radius: 10px; }
    .sh-burger > summary::-webkit-details-marker { display: none; }
    .sh-burger svg { width: 24px; height: 24px; }
    .sh-mobile { position: absolute; top: calc(100% + 1px); left: 0; right: 0; z-index: 30; padding: 12px 16px 16px; background: {{ config('brand.primary') }}; box-shadow: 0 12px 32px rgba(0,0,0,.25); display: flex; flex-direction: column; }
    .sh-mobile > a { display: block; padding: 10px 14px; color: rgba(255,255,255,.85); font-size: 15.2px; border-radius: 10px; }
    .sh-mobile > a:hover, .sh-mobile > a[aria-current] { background: rgba(255,255,255,.08); color: #fff; }
    .sh-mobile-stores { padding: 12px 8px 4px; margin-top: 6px; border-top: 1px solid rgba(255,255,255,.12); }
    .sh .language-picker > summary { min-height: 44px; padding: 9px 13px; font-size: 14.4px; }
    .sh .language-picker .language-flag { font-size: 20.8px; }
    .sh .language-picker .language-links a { font-size: 14.4px; }
    .sh :focus-visible { outline: 3px solid #d6a83b; outline-offset: 4px; }
    @media (max-width: 1100px) {
        .sh-tagline { max-width: 145px; color: #b9d6cb; font-weight: 500; font-size: 11.5px; line-height: 1.25; }
    @media (max-width: 1320px) { .sh-tagline { display: none; } }
    .sh-links { display: none; }
        .sh-burger { display: block; }
    }
    @media (max-width: 640px) {
        .sh-in { width: min(100% - 22px, 1160px); min-height: 66px; }
        .sh-actions > .app-store-links { display: none; }
        .sh-brand img { width: 138px; height: 40px; }
    }
</style>
@endonce
<header class="sh">
    <div class="sh-in">
        <a class="sh-brand" href="{{ $shHome }}" aria-label="SalaTime">
            <img src="{{ asset('assets/img/logo.png') }}?v=20260827" alt="SalaTime" width="170" height="46" decoding="async">
            <span class="sh-tagline" data-sh-tagline>{{ __('prayer_pages.brand_tagline', [], $locale) }}</span>
        </a>
        <nav class="sh-links" aria-label="{{ $shMenuLabel }}">
            @foreach($shItems as $item)
                <a href="{{ $item['key'] === 'features' && isset($featuresHref) ? $featuresHref : $item['url'] }}" data-site-menu="{{ $item['key'] }}" @if($item['key'] === $shCurrent) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div class="sh-actions">
            @include('shared.language-picker', ['clientSide' => $shClientSide, 'alternates' => $alternates ?? []])
            @include('prayer_pages.store-links', ['medium' => 'header'])
            <details class="sh-burger">
                <summary aria-label="{{ $shMenuLabel }}"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></summary>
                <div class="sh-mobile">
                    @foreach($shItems as $item)
                        <a href="{{ $item['key'] === 'features' && isset($featuresHref) ? $featuresHref : $item['url'] }}" data-site-menu="{{ $item['key'] }}" @if($item['key'] === $shCurrent) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endforeach
                    <div class="sh-mobile-stores">@include('prayer_pages.store-links', ['medium' => 'header-mobile', 'labeled' => true])</div>
                </div>
            </details>
        </div>
    </div>
</header>
