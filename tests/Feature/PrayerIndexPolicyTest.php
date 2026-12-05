<?php

namespace Tests\Feature;

use App\Services\Prayer\PrayerCityInsights;
use App\Services\Prayer\PrayerIndexPolicy;
use App\Services\Prayer\PrayerPageCatalog;
use Tests\TestCase;

class PrayerIndexPolicyTest extends TestCase
{
    public function test_listed_city_in_a_country_language_is_indexable_with_hreflang_to_its_indexed_versions(): void
    {
        $catalog = app(PrayerPageCatalog::class);
        $html = $this->get($catalog->url('en', 'PK', 'faisalabad-1179400'))->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="robots" content="index,follow,max-image-preview:large">', $html);
        $this->assertStringContainsString('hreflang="x-default" href="'.$catalog->url('en', 'PK', 'faisalabad-1179400').'"', $html);
        // Pakistan pages are only indexed in English: no hreflang towards French or Bengali.
        $this->assertStringNotContainsString('rel="alternate" hreflang="fr"', $html);
        $this->assertStringNotContainsString('rel="alternate" hreflang="bn"', $html);
    }

    public function test_city_in_a_language_not_spoken_there_is_noindex_without_hreflang_but_still_served(): void
    {
        $catalog = app(PrayerPageCatalog::class);
        $html = $this->get($catalog->url('bn', 'MA', 'safi'))->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
        $this->assertStringNotContainsString('rel="alternate" hreflang', $html);
        // The language switcher still offers every language to visitors.
        $this->assertStringContainsString($catalog->url('fr', 'MA', 'safi'), $html);
    }

    public function test_unlisted_city_is_noindex_and_missing_from_the_sitemap(): void
    {
        $policy = app(PrayerIndexPolicy::class);
        $catalog = app(PrayerPageCatalog::class);
        $unlisted = collect($catalog->cities('CN'))->keys()->first(fn ($slug) => ! $policy->isIndexable('en', 'CN', $slug));
        $this->assertNotNull($unlisted);

        $this->get($catalog->url('en', 'CN', $unlisted))->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString('<loc>'.$catalog->url('en', 'CN', $unlisted).'</loc>', $sitemap);
        $this->assertStringContainsString('<loc>'.$catalog->url('en', 'PK', 'faisalabad-1179400').'</loc>', $sitemap);
        $this->assertStringContainsString('<loc>'.$catalog->url('fr', 'MA', 'safi').'</loc>', $sitemap);
        $this->assertStringNotContainsString('<loc>'.$catalog->url('hi', 'MA', 'safi').'</loc>', $sitemap);
        $this->assertStringNotContainsString('<loc>'.$catalog->url('fr', 'PK').'</loc>', $sitemap);
        $this->assertLessThan(2500, substr_count($sitemap, '<loc>'));
    }

    public function test_every_sitemap_prayer_url_is_served_as_indexable(): void
    {
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        preg_match_all('~<loc>([^<]+/(?:prayer-times|horaires-priere|horarios-oracion)/[^<]+)</loc>~', $sitemap, $urls);
        $this->assertNotEmpty($urls[1]);
        foreach (array_slice($urls[1], 0, 1500, true) as $i => $url) {
            if ($i % 15 !== 0) {
                continue;
            }
            $path = parse_url($url, PHP_URL_PATH);
            $this->get($path)->assertOk()->assertSee('content="index,follow,max-image-preview:large"', false);
        }
    }

    public function test_qibla_bearing_and_city_faq_are_specific_to_the_city(): void
    {
        [$bearing, $distance] = app(PrayerCityInsights::class)->qibla(51.5074, -0.1278);
        $this->assertEqualsWithDelta(119, $bearing, 1.5);       // London
        $this->assertEqualsWithDelta(4790, $distance, 60);

        $catalog = app(PrayerPageCatalog::class);
        $html = $this->get($catalog->url('fr', 'MA', 'safi'))->assertOk()->getContent();
        $this->assertStringContainsString('Quelle est la direction de la qibla à Safi', $html);
        $this->assertStringContainsString('Qibla et jeûne à Safi', $html);
        $this->assertStringNotContainsString('prayer_pages.', $html);
    }

    public function test_only_current_and_next_hijri_year_months_are_indexed(): void
    {
        \Carbon\CarbonImmutable::setTestNow(\Carbon\CarbonImmutable::parse('2026-12-06 12:00:00', 'UTC')); // 1448 AH
        try {
            $current = \App\Http\Controllers\HijriPageController::url('fr', 1448, 9);
            $next = \App\Http\Controllers\HijriPageController::url('fr', 1449, 9);
            $old = \App\Http\Controllers\HijriPageController::url('fr', 1446, 9);
            foreach ([$current, $next] as $url) {
                $this->get(parse_url($url, PHP_URL_PATH))->assertOk()
                    ->assertSee('content="index,follow,max-image-preview:large"', false)
                    ->assertSee('rel="alternate" hreflang="x-default"', false);
            }
            $this->get(parse_url($old, PHP_URL_PATH))->assertOk()
                ->assertSee('content="noindex,follow"', false)
                ->assertDontSee('rel="alternate" hreflang', false);
            $this->get(parse_url(\App\Http\Controllers\HijriPageController::url('fr', 1446), PHP_URL_PATH))->assertOk()
                ->assertSee('content="index,follow,max-image-preview:large"', false);

            $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
            $this->assertStringContainsString('<loc>'.$current.'</loc>', $sitemap);
            $this->assertStringContainsString('<loc>'.$next.'</loc>', $sitemap);
            $this->assertStringNotContainsString('<loc>'.$old.'</loc>', $sitemap);
        } finally {
            \Carbon\CarbonImmutable::setTestNow();
        }
    }
}
