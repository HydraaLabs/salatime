{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach(array_keys(config('landing_locales.locales')) as $homeLocale)
    <url>
        <loc>{{ \App\Support\SiteMenu::homeUrl($homeLocale) }}</loc>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
    </url>
    @endforeach
    <url>
        <loc>{{ config('seo.site_url') }}/privacy-policy</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    <url>
        <loc>{{ config('seo.site_url') }}/terms-and-conditions</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    <url>
        <loc>{{ config('seo.site_url') }}/support</loc>
        <changefreq>monthly</changefreq>
        <priority>0.4</priority>
    </url>
    @foreach(array_keys(config('contact.slugs')) as $contactLocale)
    <url>
        <loc>{{ \App\Http\Controllers\ContactController::url($contactLocale) }}</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    @endforeach
    @foreach($prayerPages as $page)
    <url>
        <loc>{{ $page['loc'] }}</loc>
        @if($page['lastmod'])<lastmod>{{ $page['lastmod'] }}</lastmod>@endif
        <changefreq>{{ $page['changefreq'] }}</changefreq>
        <priority>{{ $page['priority'] }}</priority>
    </url>
    @endforeach
    @if($posts->isNotEmpty())
    @php($blogLocales = $posts->flatMap(fn ($post) => $post->translations->pluck('locale'))->unique()->prepend('en')->all())
    @foreach(array_keys(config('blog.locales')) as $blogLocale)
    @if(in_array($blogLocale, $blogLocales, true))
    <url>
        <loc>{{ \App\Http\Controllers\Quran\Blog\BlogPublicController::url($blogLocale) }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
    @endif
    @endforeach
    @foreach($posts as $post)
    <url>
        <loc>{{ config('seo.site_url') }}/blog/{{ rawurlencode($post->slug) }}</loc>
        <lastmod>{{ ($post->updated_at ?? $post->published_at)->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    @foreach($post->translations as $translation)
    <url>
        <loc>{{ \App\Http\Controllers\Quran\Blog\BlogPublicController::url($translation->locale, $post->slug) }}</loc>
        <lastmod>{{ ($translation->updated_at ?? $post->updated_at ?? $post->published_at)->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach
    @endforeach
    @endif
</urlset>
