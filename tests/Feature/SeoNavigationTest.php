<?php

namespace Tests\Feature;

use App\Http\Controllers\HijriPageController;
use App\Http\Controllers\Quran\Blog\BlogPublicController;
use App\Services\Prayer\PrayerIndexPolicy;
use App\Services\Prayer\PrayerPageCatalog;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class SeoNavigationTest extends TestCase
{
    public function test_localized_links_follow_the_city_date_at_the_month_boundary(): void
    {
        $catalog = app(PrayerPageCatalog::class);
        $start = app(\App\Services\Hijri\HijriCalendar::class)->toGregorian(1448, 9, 1);
        CarbonImmutable::setTestNow($start->startOfDay()->subHours(2));
        try {
            foreach (config('landing_locales.locales') as $locale => $settings) {
                $home = config('seo.site_url').$settings['path'];
                $this->get($catalog->url($locale, 'PK', 'faisalabad-1179400'))->assertOk()
                    ->assertSee('href="'.$home.'"', false)
                    ->assertSee('href="'.$home.'#features"', false)
                    ->assertDontSee('/?lang=', false)
                    ->assertSee(BlogPublicController::url($locale, 'how-to-find-qibla-direction'), false)
                    ->assertSee(HijriPageController::url($locale, 1448, 9), false)
                    ->assertDontSee('prayer_pages.qibla_guide');
            }
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_city_does_not_link_to_an_unsupported_hijri_year(): void
    {
        $year = config('hijri_pages.last_year') + 1;
        CarbonImmutable::setTestNow(app(\App\Services\Hijri\HijriCalendar::class)->toGregorian($year, 1, 5));
        try {
            $this->get(app(PrayerPageCatalog::class)->url('en', 'MA', 'safi'))->assertOk()
                ->assertDontSee(HijriPageController::url('en', $year, 1), false);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_japan_overview_includes_all_six_curated_cities_and_keeps_the_directory(): void
    {
        $catalog = app(PrayerPageCatalog::class);
        $policy = app(PrayerIndexPolicy::class);
        $page = $this->get($catalog->url('en', 'JP'))->assertOk();
        $featured = collect($page->viewData('countryOverview'))->pluck('slug');
        $this->assertCount(8, $featured);
        $this->assertCount(6, $featured->filter(fn ($slug) => $policy->isIndexable('en', 'JP', $slug)));
        foreach (array_keys($catalog->cities('JP')) as $slug) {
            $page->assertSee('href="'.$catalog->url('en', 'JP', $slug).'"', false);
        }
    }
}
