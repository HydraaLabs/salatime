{{-- Blog pages use the site header shared with the home, prayer times and Hijri pages. Expects $locale, $langLinks (locale => url). --}}
@include('shared.site-header', [
    'menuCurrent' => 'blog',
    'alternates' => collect($langLinks)->mapWithKeys(fn ($url, $code) => [config("prayer_pages.locales.$code.language_tag", $code) => $url])->all(),
])
