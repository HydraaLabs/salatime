{{-- Site menu shared by the blog pages (same entries as the home page navbar). Expects $locale, $ui, $langLinks (locale => url). --}}
@php
    $homeUrl = rtrim(url('/'), '/') . '/' . ($locale !== 'en' ? '?lang=' . $locale : '');
    $worldUrl = \Illuminate\Support\Facades\Route::has("prayer-pages.$locale.world") ? route("prayer-pages.$locale.world") : route('prayer-pages.en.world');
    $blogUrl = \App\Http\Controllers\Quran\Blog\BlogPublicController::url($locale);
    $navItems = [
        [$homeUrl . '#features', $ui['nav_features']],
        [$homeUrl . '#quran', $ui['nav_quran']],
        [$homeUrl . '#quran-audio', $ui['nav_listen']],
        [$homeUrl . '#prayer', $ui['nav_prayer']],
        [$worldUrl, __('prayer_pages.world_heading', [], $locale)],
        [$blogUrl, $ui['blog'], true],
    ];
    $languages = config('prayer_pages.locales');
    $current = $languages[$locale] ?? ['flag' => '', 'name' => config("blog.locales.$locale.name")];
@endphp
<style>
    .site-nav { position: sticky; top: 0; z-index: 60; padding: 10px 16px; background: #f8faf9; }
    .site-nav-shell { max-width: 1400px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 10px 14px 10px 20px; border-radius: 18px; background: linear-gradient(135deg, #0a2e1e 0%, #1a5c38 100%); box-shadow: 0 6px 24px rgba(10,46,30,.28); border: 1px solid rgba(255,255,255,.08); }
    .site-nav-logo { display: flex; align-items: center; flex-shrink: 0; }
    .site-nav-logo img { height: 40px; width: auto; max-width: 160px; object-fit: contain; }
    .site-nav-links { display: flex; align-items: center; gap: 22px; }
    .site-nav-links a { color: rgba(255,255,255,.75); font-size: .88rem; font-weight: 500; text-decoration: none; white-space: nowrap; transition: color .15s; }
    .site-nav-links a:hover, .site-nav-links a[aria-current] { color: #fff; }
    .site-nav-links a[aria-current] { font-weight: 700; }
    .site-nav-actions { display: flex; align-items: center; gap: 10px; }
    .site-nav-lang { position: relative; }
    .site-nav-lang summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,.22); color: #fff; font-size: .88rem; font-weight: 600; white-space: nowrap; }
    .site-nav-lang summary::-webkit-details-marker { display: none; }
    .site-nav-lang summary::after { content: ''; width: 7px; height: 7px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(45deg) translateY(-2px); opacity: .7; }
    .site-nav-lang-list { position: absolute; top: calc(100% + 8px); inset-inline-end: 0; min-width: 190px; background: #fff; border-radius: 14px; box-shadow: 0 12px 32px rgba(0,0,0,.18); padding: 6px; display: flex; flex-direction: column; }
    .site-nav-lang-list a { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 10px; color: #1a1f2e; text-decoration: none; font-size: .9rem; }
    .site-nav-lang-list a:hover { background: #eef5f0; }
    .site-nav-lang-list a[aria-current] { font-weight: 700; color: #1a5c38; }
    .site-nav-burger { display: none; }
    .site-nav-burger summary { list-style: none; cursor: pointer; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; color: #fff; border-radius: 10px; }
    .site-nav-burger summary::-webkit-details-marker { display: none; }
    .site-nav-burger svg { width: 24px; height: 24px; }
    .site-nav-mobile { position: absolute; top: calc(100% + 8px); left: 16px; right: 16px; padding: 12px; border-radius: 16px; background: rgba(10,46,30,.97); box-shadow: 0 12px 32px rgba(0,0,0,.3); display: flex; flex-direction: column; }
    .site-nav-mobile a { display: block; padding: 10px 14px; color: rgba(255,255,255,.85); text-decoration: none; font-size: .95rem; border-radius: 10px; }
    .site-nav-mobile a:hover, .site-nav-mobile a[aria-current] { background: rgba(255,255,255,.08); color: #fff; }
    .site-nav-mobile-langs { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 8px 4px; margin-top: 6px; border-top: 1px solid rgba(255,255,255,.12); }
    .site-nav-mobile-langs a { padding: 6px 12px; font-size: .85rem; border: 1px solid rgba(255,255,255,.2); border-radius: 999px; }
    .store-badges { display: flex; gap: 8px; }
    .store-badge { display: inline-flex; align-items: center; gap: 7px; height: 42px; padding: 0 12px 0 10px; border-radius: 9px; background: #000; border: 1px solid #a6a6a6; color: #fff; text-decoration: none; white-space: nowrap; transition: transform .15s, background .15s; }
    .store-badge:hover { transform: translateY(-1px); background: #111; }
    .store-badge-icon { width: 22px; height: 22px; flex-shrink: 0; }
    .store-badge-text { display: flex; flex-direction: column; line-height: 1.05; text-align: start; }
    .store-badge-text small { font-size: .6rem; font-weight: 500; letter-spacing: .01em; }
    .store-badge-text strong { font-size: .98rem; font-weight: 600; letter-spacing: -.01em; }
    .site-nav-mobile-stores { padding: 12px 8px 4px; margin-top: 6px; border-top: 1px solid rgba(255,255,255,.12); }
    .site-nav-mobile-stores .store-badges { flex-wrap: wrap; }
    .site-nav-mobile .store-badge { display: inline-flex; padding: 0 12px 0 10px; border-radius: 9px; background: #000; color: #fff; }
    @media (max-width: 1360px) {
        .site-nav-links, .site-nav-actions { display: none; }
        .site-nav-burger { display: block; }
        .site-nav-shell { position: relative; }
        .site-nav-mobile { left: 0; right: 0; }
    }
</style>
<header class="site-nav">
    <nav class="site-nav-shell" aria-label="{{ $ui['nav_menu'] }}">
        <a href="{{ $homeUrl }}" class="site-nav-logo" aria-label="{{ $s['app_name'] ?? 'SalaTime' }}">
            <img src="{{ asset(!empty($s['web_logo']) ? $s['web_logo'] : 'assets/img/logo.png') }}?v=20260827" alt="{{ $s['app_name'] ?? 'SalaTime' }}" width="160" height="40" decoding="async">
        </a>

        <div class="site-nav-links">
            @foreach($navItems as $item)
                <a href="{{ $item[0] }}" @if(!empty($item[2])) aria-current="page" @endif>{{ $item[1] }}</a>
            @endforeach
        </div>

        <div class="site-nav-actions">
            @if(count($langLinks) > 1)
            <details class="site-nav-lang">
                <summary aria-label="{{ $ui['nav_languages'] }}"><span aria-hidden="true">{{ $current['flag'] }}</span><span lang="{{ $locale }}">{{ $current['name'] }}</span></summary>
                <div class="site-nav-lang-list">
                    @foreach($langLinks as $code => $href)
                        <a href="{{ $href }}" hreflang="{{ $code }}" lang="{{ $code }}" @if($code === $locale) aria-current="page" @endif><span aria-hidden="true">{{ $languages[$code]['flag'] ?? '' }}</span>{{ $languages[$code]['name'] ?? config("blog.locales.$code.name") }}</a>
                    @endforeach
                </div>
            </details>
            @endif
            @include('blog._store_badges', ['medium' => 'blog-nav'])
        </div>

        <details class="site-nav-burger">
            <summary aria-label="{{ $ui['nav_menu'] }}"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></summary>
            <div class="site-nav-mobile">
                @foreach($navItems as $item)
                    <a href="{{ $item[0] }}" @if(!empty($item[2])) aria-current="page" @endif>{{ $item[1] }}</a>
                @endforeach
                @if(count($langLinks) > 1)
                <div class="site-nav-mobile-langs">
                    @foreach($langLinks as $code => $href)
                        <a href="{{ $href }}" hreflang="{{ $code }}" lang="{{ $code }}" @if($code === $locale) aria-current="page" @endif>{{ $languages[$code]['name'] ?? config("blog.locales.$code.name") }}</a>
                    @endforeach
                </div>
                @endif
                <div class="site-nav-mobile-stores">@include('blog._store_badges', ['medium' => 'blog-nav-mobile'])</div>
            </div>
        </details>
    </nav>
</header>
