<?php

namespace App\Http\Controllers\Quran\Blog;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\Setting\SettingService;

class BlogPublicController extends Controller
{
    public function index(string $locale = 'en')
    {
        $posts = BlogPost::published()
            ->inLocale($locale)
            ->with('translations:id,blog_post_id,locale,title,excerpt')
            ->orderByDesc('published_at')
            ->paginate(9);
        $posts->getCollection()->each(fn (BlogPost $post) => $post->localize($locale));

        $s = $this->seoSettings();
        $ui = self::ui($locale);
        $translated = \App\Models\BlogPostTranslation::query()
            ->whereHas('post', fn ($q) => $q->published())
            ->distinct()->pluck('locale')->all();
        $locales = array_values(array_filter(
            array_keys(config('blog.locales')),
            fn ($l) => $l === 'en' || in_array($l, $translated, true)
        ));

        return response()
            ->view('blog.index', compact('posts', 's', 'locale', 'locales', 'ui'))
            ->header('Cache-Control', 'public, max-age='.config('performance.html_cache_browser_ttl').', s-maxage='.config('performance.html_cache_ttl'))
            ->header('Vary', 'Accept-Encoding');
    }

    public function show(string $slug, string $locale = 'en')
    {
        $post = BlogPost::published()->inLocale($locale)->where('slug', $slug)->with('translations')->firstOrFail();
        $locales = $post->availableLocales();
        $post->localize($locale);

        $related = BlogPost::published()
            ->inLocale($locale)
            ->with('translations:id,blog_post_id,locale,title,excerpt')
            ->where('id', '!=', $post->id)
            ->where('category', $post->getOriginal('category'))
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->each(fn (BlogPost $rel) => $rel->localize($locale));

        $s = $this->seoSettings();
        $ui = self::ui($locale);

        return response()
            ->view('blog.show', compact('post', 'related', 's', 'locale', 'locales', 'ui'))
            ->header('Cache-Control', 'public, max-age='.config('performance.html_cache_browser_ttl').', s-maxage='.config('performance.html_cache_ttl'))
            ->header('Vary', 'Accept-Encoding');
    }

    public static function url(string $locale = 'en', ?string $slug = null): string
    {
        $base = rtrim(config('seo.site_url'), '/').($locale === 'en' ? '' : '/'.$locale).'/blog';

        return $slug === null ? $base : $base.'/'.rawurlencode($slug);
    }

    public static function ui(string $locale): array
    {
        return array_replace(config('blog.ui.en'), config("blog.ui.$locale", []), [
            'locale' => $locale,
            'tag' => config("blog.locales.$locale.tag", 'en'),
            'dir' => config("blog.locales.$locale.dir", 'ltr'),
            'og' => config("blog.locales.$locale.og", 'en_US'),
        ]);
    }

    private function seoSettings(): array
    {
        try {
            $landing = resolve(SettingService::class)->getCachedFormattedSettings('landing');
            $app = resolve(SettingService::class)->getCachedFormattedSettings('app');
        } catch (\Throwable) {
            $landing = [];
            $app = [];
        }

        return array_merge([
            'app_name' => 'SalaTime',
            'web_logo' => $app['web_logo'] ?? null,
        ], (array) $landing, (array) $app);
    }
}
