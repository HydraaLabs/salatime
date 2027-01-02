<?php

namespace App\Support;

use App\Http\Controllers\HijriPageController;
use App\Http\Controllers\Quran\Blog\BlogPublicController;
use Illuminate\Support\Facades\Route;

/** Entries of the site menu, identical on the home page, the blog, the prayer times and the Hijri pages. */
class SiteMenu
{
    /** The home page in $locale: "/", "/fr", "/ar"... never the "?lang=" form, which redirects. */
    public static function homeUrl(string $locale): string
    {
        return rtrim(config('seo.site_url'), '/').config("landing_locales.locales.$locale.path", '/');
    }

    /** @return array<int, array{key: string, url: string, label: string}> */
    public static function items(string $locale): array
    {
        $home = self::homeUrl($locale);
        $world = Route::has("prayer-pages.$locale.world") ? "prayer-pages.$locale.world" : 'prayer-pages.en.world';
        $ui = config("blog.ui.$locale", config('blog.ui.en'));

        return [
            ['key' => 'features', 'url' => $home.'#features', 'label' => $ui['nav_features']],
            ['key' => 'prayer_times', 'url' => route($world), 'label' => __('prayer_pages.world_heading', [], $locale)],
            ['key' => 'hijri', 'url' => HijriPageController::url($locale), 'label' => __('hijri_pages.nav_label', [], $locale)],
            ['key' => 'blog', 'url' => BlogPublicController::url($locale), 'label' => $ui['blog']],
        ];
    }
}
