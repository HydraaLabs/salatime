<?php

namespace Tests\Feature;

use App\Http\Controllers\HijriPageController;
use App\Services\Hijri\HijriCalendar;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class HijriPagesTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_umm_al_qura_dates_match_announced_saudi_dates(): void
    {
        $hijri = app(HijriCalendar::class);
        $this->assertSame('2025-03-01', $hijri->toGregorian(1446, 9, 1)->toDateString());
        $this->assertSame('2025-03-30', $hijri->toGregorian(1446, 10, 1)->toDateString());
        $this->assertSame('2025-06-06', $hijri->toGregorian(1446, 12, 10)->toDateString());
        $this->assertSame(['year' => 1446, 'month' => 9, 'day' => 1], $hijri->fromGregorian(CarbonImmutable::parse('2025-03-01')));
        // A Gregorian year can touch three Hijri years.
        $this->assertContains('eid_al_adha', array_column($hijri->eventsInGregorianYear(2027), 'key'));
    }

    public function test_today_page_shows_the_hijri_date_in_every_locale(): void
    {
        CarbonImmutable::setTestNow('2026-11-30 10:00:00');
        foreach (array_keys(config('hijri_pages.slugs')) as $locale) {
            app()->setLocale($locale);
            $label = __('hijri_pages.date_format', ['day' => 20, 'month' => __('hijri_pages.months.6'), 'year' => 1448]);
            $html = $this->get(HijriPageController::url($locale))->assertOk()->getContent();
            preg_match('~<title>([^<]+)</title>~', $html, $title);
            $this->assertStringContainsString($label, html_entity_decode($title[1], ENT_QUOTES), $locale);
            $this->assertStringContainsString('<link rel="canonical" href="'.HijriPageController::url($locale).'">', $html);
            $this->assertStringContainsString('hreflang="ar" href="'.HijriPageController::url('ar').'"', $html);
            $this->assertMatchesRegularExpression('~class="hc-day[^"]*\bis-today\b~', $html);
            $this->assertStringContainsString('id="hijri-calendar-data"', $html);
            $this->assertStringContainsString('utm_medium%3Dhijri_today', $html);
        }
    }

    public function test_year_month_and_gregorian_pages_are_complete_and_linked(): void
    {
        $year = $this->get(HijriPageController::url('en', 1448))->assertOk()->getContent();
        foreach (config('hijri_pages.months') as $month => $slug) {
            $this->assertStringContainsString(HijriPageController::url('en', 1448, $month), $year);
        }
        $this->assertStringContainsString('Monday 8 February 2027', $year); // 1 Ramadan 1448

        $ramadan = $this->get(HijriPageController::url('fr', 1448, 9))->assertOk()->getContent();
        $days = app(HijriCalendar::class)->monthLength(1448, 9);
        $this->assertSame($days, preg_match_all('~<td><strong>\d+</strong></td>~', $ramadan)); // one row per day
        $this->assertStringContainsString('"@type":"FAQPage"', $ramadan);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $ramadan);
        $this->assertStringContainsString('Début du Ramadan', $ramadan);
        $this->assertStringContainsString(HijriPageController::url('fr', 1448, 8), $ramadan);
        $this->assertStringContainsString(HijriPageController::url('fr', 1448, 10), $ramadan);

        $gregorian = $this->get(HijriPageController::url('ar', 2027))->assertOk()->getContent();
        $this->assertStringContainsString('بداية رمضان', $gregorian);
        $this->assertStringContainsString('عيد الأضحى', $gregorian);
    }

    public function test_out_of_range_years_and_unknown_months_are_not_found(): void
    {
        foreach (['/en/hijri-calendar/1300', '/en/hijri-calendar/2050', '/en/hijri-calendar/1448/unknown',
            '/fr/calendrier-hijri/1452/ramadan', '/en/hijri-calendar/2027/ramadan'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_sitemap_lists_every_indexable_hijri_page_once(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $years = config('hijri_pages.last_year') - config('hijri_pages.first_year') + 1;
        $gregorian = config('hijri_pages.last_gregorian_year') - config('hijri_pages.first_gregorian_year') + 1;
        // Month pages only for the current and next Hijri years (HijriPageController::isMonthIndexable).
        $pages = app(\App\Http\Controllers\HijriPageController::class);
        $monthYears = count(array_filter(
            range(config('hijri_pages.first_year'), config('hijri_pages.last_year')),
            fn ($year) => $pages->isMonthIndexable($year)
        ));
        $this->assertSame(2, $monthYears);
        $expected = 6 * (1 + $years + $monthYears * 12 + $gregorian);
        preg_match_all('~<loc>([^<]*(?:hijri-calendar|calendrier-hijri|calendario-hijri)[^<]*)</loc>~', $xml, $matches);
        $this->assertCount($expected, $matches[1]);
        $this->assertCount($expected, array_unique($matches[1]));
    }
}
