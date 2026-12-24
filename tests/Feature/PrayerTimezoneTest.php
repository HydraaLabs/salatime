<?php

namespace Tests\Feature;

use App\Services\Prayer\PrayerPageCatalog;
use App\Services\Prayer\PrayerPageService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PrayerTimezoneTest extends TestCase
{
    public function test_schedules_cached_without_zone_rules_are_ignored(): void
    {
        $city = app(PrayerPageCatalog::class)->cities('MA')['casablanca'];
        $old = hash('sha256', json_encode([
            $city['latitude'], $city['longitude'], $city['timezone'], $city['method'], $city['school'],
        ]));
        Cache::put("prayer-pages:v4:$old:MA/casablanca:2026-12-24:1", [['times' => ['Sunrise' => '08:32']]], 60);
        $start = CarbonImmutable::parse('2026-12-24', $city['timezone']);
        $days = app(PrayerPageService::class)->schedule('MA/casablanca', $city, $start, 1);
        $this->assertSame('07:32', $days[0]['times']['Sunrise']);
    }

    public function test_moroccan_transition_and_city_pages(): void
    {
        $service = app(PrayerPageService::class);
        try {
            foreach ([
                '2026-09-19 23:00:00' => ['00:00:00 +01:00', 90000],
                '2026-09-20 00:59:59' => ['01:59:59 +01:00', 82801],
                '2026-09-20 01:00:00' => ['01:00:00 +00:00', 82800],
                '2026-12-24 23:30:00' => ['23:30:00 +00:00', 1800],
            ] as $utc => [$local, $ttl]) {
                CarbonImmutable::setTestNow($utc.' UTC');
                $now = $service->cityNow('Africa/Casablanca');
                $this->assertSame($local, $now->format('H:i:s P'));
                $this->assertSame($ttl, $service->secondsToMidnight($now));
            }
            foreach (['2026-09-19' => '13:24', '2026-09-20' => '12:24'] as $day => $time) {
                CarbonImmutable::setTestNow("$day 10:00 UTC");
                $this->get('/fr/horaires-priere/maroc/casablanca')->assertOk()
                    ->assertSee('<span class="prayer-time" dir="ltr">'.$time.'</span>', false);
            }
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_friday_faq_and_countdown_agree_with_city_times(): void
    {
        CarbonImmutable::setTestNow('2026-12-24 10:00 UTC');
        try {
            foreach ([
                ['maroc/casablanca', '07:32', '12:30', '12:30'],
                ['maroc/fes', '07:23', '12:20', '12:20'],
                ['france/paris-2988507', '08:43', '12:51', '11:51'],
            ] as [$path, $sunrise, $local, $utc]) {
                $response = $this->get('/fr/horaires-priere/'.$path)->assertOk();
                $ttl = str_starts_with($path, 'maroc/') ? 50400 : 46800;
                $this->assertStringContainsString("s-maxage=$ttl", $response->headers->get('Cache-Control'));
                $html = $response->getContent();
                $this->assertStringContainsString('<span class="prayer-time" dir="ltr">'.$sunrise.'</span>', $html);
                preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $schema);
                $graph = json_decode($schema[1], true, 512, JSON_THROW_ON_ERROR)['@graph'];
                $questions = collect($graph)->firstWhere('@type', 'FAQPage')['mainEntity'];
                $answer = collect($questions)->first(fn ($q) => str_contains($q['name'], 'vendredi'))['acceptedAnswer']['text'];
                $this->assertStringContainsString("vendredi 25 décembre, Dhuhr commence à $local", $answer);
                $this->assertStringContainsString('<p>'.e($answer).'</p>', $html);

                preg_match('~var data = (\{.*?\});~', $html, $client);
                $prayers = json_decode($client[1], true, 512, JSON_THROW_ON_ERROR)['prayers'];
                $friday = collect($prayers)->last(fn ($p) => $p['key'] === 'Dhuhr');
                $this->assertSame($local, $friday['time']);
                $this->assertSame("2026-12-25 $utc", gmdate('Y-m-d H:i', $friday['at']));
            }
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
