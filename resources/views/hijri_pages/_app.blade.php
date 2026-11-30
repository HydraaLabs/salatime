<section class="section" style="padding-top: 0">
    <div class="container surface app-cta">
        <div><h2>{{ __('prayer_pages.app_heading') }}</h2><p>{{ __('prayer_pages.app_text') }}</p></div>
        @include('prayer_pages.store-links', ['medium' => $medium, 'labeled' => true])
    </div>
</section>
