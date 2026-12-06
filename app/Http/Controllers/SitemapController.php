<?php

namespace App\Http\Controllers;

use App\Http\Controllers\HijriPageController;
use App\Models\BlogPost;
use App\Services\Prayer\PrayerIndexPolicy;
use App\Services\Prayer\PrayerPageCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function __invoke(PrayerPageCatalog $catalog, PrayerIndexPolicy $policy): Response
    {
        $posts = collect();

        try {
            if (Schema::hasTable('blog_posts')) {
                $posts = BlogPost::published()
                    ->select(['id', 'slug', 'updated_at', 'published_at'])
                    ->with('translations:id,blog_post_id,locale,updated_at')
                    ->orderByDesc('published_at')
                    ->get();
            }
        } catch (\Throwable) {
            // The core public pages must remain discoverable during DB maintenance.
        }

        $blogSignature = $posts->map(
            fn ($post) => $post->slug.':'.optional($post->updated_at ?? $post->published_at)->timestamp
                .':'.$post->translations->map(fn ($t) => $t->locale.optional($t->updated_at)->timestamp)->implode(',')
        )->implode('|');
        $cacheKey = 'sitemap:v5:'.hash('sha256', implode('|', [
            config('seo.site_url'),
            CarbonImmutable::now('UTC')->format('Y-m-d-H'),
            $blogSignature,
        ]));

        $xml = Cache::remember($cacheKey, now()->addHour(), function () use ($catalog, $policy, $posts) {
            $countries = $catalog->countries();
            $dateByTimezone = [];
            $prayerPages = [];

            foreach (config('prayer_pages.locales') as $locale => $settings) {
                $prayerPages[] = [
                    'loc' => $catalog->url($locale),
                    'changefreq' => 'monthly',
                    'priority' => '0.8',
                    'lastmod' => null,
                ];
                foreach ($countries as $code => $country) {
                    // Only indexable pages belong in the sitemap (see PrayerIndexPolicy).
                    if (! $policy->isIndexable($locale, $code)) {
                        continue;
                    }
                    $prayerPages[] = [
                        'loc' => $catalog->url($locale, $code),
                        'changefreq' => 'monthly',
                        'priority' => '0.8',
                        'lastmod' => null,
                    ];
                    foreach ($country['cities'] as $slug => $city) {
                        if (! $policy->isIndexable($locale, $code, $slug)) {
                            continue;
                        }
                        $tz = $city['timezone'];
                        $dateByTimezone[$tz] ??= CarbonImmutable::now($tz)->startOfDay()->toAtomString();
                        $prayerPages[] = [
                            'loc' => $catalog->url($locale, $code, $slug),
                            'changefreq' => 'daily',
                            'priority' => '0.8',
                            'lastmod' => $dateByTimezone[$tz],
                        ];
                    }
                }
            }

            foreach (array_keys(config('hijri_pages.slugs')) as $locale) {
                $prayerPages[] = ['loc' => HijriPageController::url($locale), 'changefreq' => 'daily', 'priority' => '0.8',
                    'lastmod' => CarbonImmutable::now('UTC')->startOfDay()->toAtomString()];
                foreach (range(config('hijri_pages.first_year'), config('hijri_pages.last_year')) as $year) {
                    $prayerPages[] = ['loc' => HijriPageController::url($locale, $year), 'changefreq' => 'monthly', 'priority' => '0.7', 'lastmod' => null];
                    if (! app(HijriPageController::class)->isMonthIndexable($year)) {
                        continue;
                    }
                    foreach (range(1, 12) as $month) {
                        $prayerPages[] = ['loc' => HijriPageController::url($locale, $year, $month), 'changefreq' => 'monthly', 'priority' => '0.6', 'lastmod' => null];
                    }
                }
                foreach (range(config('hijri_pages.first_gregorian_year'), config('hijri_pages.last_gregorian_year')) as $year) {
                    $prayerPages[] = ['loc' => HijriPageController::url($locale, $year), 'changefreq' => 'monthly', 'priority' => '0.7', 'lastmod' => null];
                }
            }

            return view('sitemap', compact('posts', 'prayerPages'))->render();
        });

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600, s-maxage=3600')
            ->header('Vary', 'Accept-Encoding');
    }
}
