<?php

namespace Tests\Feature;

use App\Services\Prayer\PrayerPageCatalog;
use App\Support\ApplicationCache;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicHtmlCacheTest extends TestCase
{
    private int $renders = 0;

    /** Moves the clock for the cache (Illuminate Carbon) and for the controllers (CarbonImmutable). */
    public function travelTo($date, $callback = null)
    {
        CarbonImmutable::setTestNow($date);
        parent::travelTo($date, $callback);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cache.default', 'array');
        config()->set('performance.html_cache_enabled', true);
        Cache::flush();

        Route::middleware('public.html.cache')->get('/_test/html', function () {
            return response('<html>render '.++$this->renders.'</html>')
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Cache-Control', 'public, max-age=600, s-maxage=3600');
        });
        Route::middleware('public.html.cache')->get('/_test/html-no-edge-ttl', function () {
            return response('<html>render '.++$this->renders.'</html>')->header('Content-Type', 'text/html');
        });
        Route::middleware('public.html.cache')->get('/_test/html-long', function () {
            return response('<html>render '.++$this->renders.'</html>')
                ->header('Content-Type', 'text/html')
                ->header('Cache-Control', 'public, s-maxage=999999');
        });
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_it_serves_the_second_request_from_the_cache_and_ignores_tracking_parameters(): void
    {
        $this->get('/_test/html')->assertOk()->assertHeader('X-SalaTime-Html-Cache', 'MISS')->assertSee('render 1');
        $this->get('/_test/html')->assertOk()->assertHeader('X-SalaTime-Html-Cache', 'HIT')->assertSee('render 1');
        $this->get('/_test/html?utm_source=x&fbclid=y')->assertHeader('X-SalaTime-Html-Cache', 'HIT')->assertSee('render 1');
        $this->assertSame(1, $this->renders);
    }

    public function test_it_sends_a_short_browser_ttl_and_the_remaining_edge_ttl(): void
    {
        $this->get('/_test/html');
        $response = $this->get('/_test/html');
        $this->assertSame(600, (int) $response->headers->getCacheControlDirective('max-age'));
        $this->assertLessThanOrEqual(3600, (int) $response->headers->getCacheControlDirective('s-maxage'));
        $this->assertGreaterThan(3500, (int) $response->headers->getCacheControlDirective('s-maxage'));
    }

    public function test_it_never_keeps_a_page_longer_than_the_controller_allows(): void
    {
        $this->travelTo('2026-12-17 10:00:00');
        $this->get('/_test/html')->assertHeader('X-SalaTime-Html-Cache', 'MISS');
        $this->travelTo('2026-12-17 10:59:00');
        $this->get('/_test/html')->assertHeader('X-SalaTime-Html-Cache', 'HIT');
        $remaining = (int) $this->get('/_test/html')->headers->getCacheControlDirective('s-maxage');
        $this->assertLessThanOrEqual(60, $remaining);
        $this->travelTo('2026-12-17 11:00:01');
        $this->get('/_test/html')->assertHeader('X-SalaTime-Html-Cache', 'MISS')->assertSee('render 2');
    }

    public function test_the_limit_is_48_hours_even_when_a_controller_asks_for_more(): void
    {
        $this->get('/_test/html-long');
        $this->assertLessThanOrEqual(172800, (int) $this->get('/_test/html-long')->headers->getCacheControlDirective('s-maxage'));
    }

    public function test_it_bypasses_pages_without_s_maxage_unknown_queries_and_sessions(): void
    {
        $this->get('/_test/html-no-edge-ttl')->assertHeader('X-SalaTime-Html-Cache', 'BYPASS');
        $this->get('/_test/html-no-edge-ttl')->assertSee('render 2');
        $this->get('/_test/html?q=random')->assertHeader('X-SalaTime-Html-Cache', 'BYPASS');
        $this->withCookie(config('session.cookie'), 'abc')->get('/_test/html')->assertHeader('X-SalaTime-Html-Cache', 'BYPASS');
        $this->post('/_test/html')->assertStatus(405);
    }

    public function test_an_admin_save_makes_the_next_request_render_again(): void
    {
        $this->get('/_test/html');
        $this->get('/_test/html')->assertHeader('X-SalaTime-Html-Cache', 'HIT');
        ApplicationCache::invalidatePublicHtml();
        $this->get('/_test/html')->assertHeader('X-SalaTime-Html-Cache', 'MISS')->assertSee('render 2');
    }

    public function test_a_city_page_never_serves_the_previous_days_times(): void
    {
        $url = app(PrayerPageCatalog::class)->url('en', 'JP', 'tokyo-1850147');
        $this->travelTo(CarbonImmutable::parse('2026-09-09 14:50:00', 'UTC')); // 23:50 in Tokyo
        $first = $this->get($url)->assertOk()->assertHeader('X-SalaTime-Html-Cache', 'MISS');
        $this->assertLessThanOrEqual(600, (int) $first->headers->getCacheControlDirective('s-maxage'));
        $this->get($url)->assertHeader('X-SalaTime-Html-Cache', 'HIT');

        $this->travelTo(CarbonImmutable::parse('2026-09-09 15:00:05', 'UTC')); // 00:00:05 on 10 September
        $next = $this->get($url)->assertOk()->assertHeader('X-SalaTime-Html-Cache', 'MISS');
        $next->assertSee('Thursday 10 September 2026', false);
    }

    public function test_a_city_page_lets_the_browser_pick_the_next_prayer(): void
    {
        config()->set('performance.html_cache_enabled', false);
        $url = app(PrayerPageCatalog::class)->url('en', 'FR', 'paris-2988507');
        $response = $this->get($url)->assertOk();
        $response->assertSee('data-next-name', false)->assertSee('data-prayer="Fajr"', false);
        preg_match('~var data = (\{.*?\});\n~s', $response->getContent(), $match);
        $data = json_decode($match[1], true);
        $this->assertSame('Europe/Paris', $data['tz']);
        $this->assertGreaterThanOrEqual(10, count($data['prayers']));
        $this->assertSame(array_column($data['prayers'], 'at'), collect($data['prayers'])->pluck('at')->sort()->values()->all());
    }

    public function test_titles_and_descriptions_stay_short_in_every_language(): void
    {
        config()->set('performance.html_cache_enabled', false);
        $catalog = app(PrayerPageCatalog::class);
        foreach (['AE/dubai-292223', 'IN/mumbai-1275339', 'BD/dhaka-1185241', 'SA/makkah-104515', 'ID/jakarta-1642911', 'FR/paris-2988507'] as $pair) {
            [$code, $slug] = explode('/', $pair);
            foreach (array_keys(config('prayer_pages.locales')) as $locale) {
                $html = $this->get($catalog->url($locale, $code, $slug))->assertOk()->getContent();
                preg_match('~<title>([^<]+)</title>~', $html, $title);
                preg_match('~<meta name="description" content="([^"]+)">~', $html, $description);
                $this->assertLessThanOrEqual(75, mb_strlen(html_entity_decode($title[1])), "$pair $locale title");
                $this->assertLessThanOrEqual(165, mb_strlen(html_entity_decode($description[1])), "$pair $locale description");
            }
        }
    }
}
