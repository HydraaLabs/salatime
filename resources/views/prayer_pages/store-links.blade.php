@php
    // Google Play keeps the referrer with the install: Play Console reports
    // installs by utm_source / utm_medium. The App Store link stays plain.
    $storeMedium = $medium ?? 'page';
    $storeLabeled = $labeled ?? false;
    $storeLocale = $locale ?? app()->getLocale();
    $playUrl = config('seo.play_store_url').'&referrer='.rawurlencode(
        'utm_source=salatime.net&utm_medium='.$storeMedium.'&utm_campaign=web-'.$storeLocale
    );
    $storeUi = config("blog.ui.$storeLocale", config('blog.ui.en'));
@endphp
{{-- Official-style badges: black, Apple logo in white, Google Play logo in its colours. --}}
<div class="app-store-links">
    <a @class(['store-badge', 'store-badge--icon' => !$storeLabeled]) href="{{ config('seo.app_store_url') }}" rel="noopener"
       data-store-click="app_store" data-store-medium="{{ $storeMedium }}"
       aria-label="{{ __('prayer_pages.open_app_store') }}" title="{{ __('prayer_pages.open_app_store') }}">
        <svg class="store-badge-icon" viewBox="0 0 24 24" fill="#fff" aria-hidden="true" focusable="false"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg>
        @if($storeLabeled)<span class="store-badge-text"><small>{{ $storeUi['store_apple_kicker'] }}</small><strong>App Store</strong></span>@endif
    </a>
    <a @class(['store-badge', 'store-badge--icon' => !$storeLabeled]) href="{{ $playUrl }}" rel="noopener"
       data-store-click="google_play" data-store-medium="{{ $storeMedium }}"
       aria-label="{{ __('prayer_pages.open_google_play') }}" title="{{ __('prayer_pages.open_google_play') }}">
        <svg class="store-badge-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path fill="#4285F4" d="M3.6 1.8C3.3 2.1 3.1 2.6 3.1 3.2v17.6c0 .6.2 1.1.5 1.4L13.5 12 3.6 1.8z"/>
            <path fill="#34A853" d="M16.8 8.7 5.2 2.1c-.6-.4-1.2-.5-1.6-.3L13.5 12l3.3-3.3z"/>
            <path fill="#FBBC04" d="m20.3 10.7-3.5-2L13.5 12l3.3 3.3 3.5-2c1-.6 1-2 0-2.6z"/>
            <path fill="#EA4335" d="M3.6 22.2c.4.3 1 .3 1.6-.1l11.6-6.8-3.3-3.3-9.9 10.2z"/>
        </svg>
        @if($storeLabeled)<span class="store-badge-text"><small>{{ $storeUi['store_play_kicker'] }}</small><strong>Google Play</strong></span>@endif
    </a>
</div>
