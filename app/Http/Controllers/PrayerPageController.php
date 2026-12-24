<?php

namespace App\Http\Controllers;

use App\Services\Hijri\HijriCalendar;
use App\Services\Prayer\PrayerCityInsights;
use App\Services\Prayer\PrayerIndexPolicy;
use App\Services\Prayer\PrayerPageCatalog;
use App\Services\Prayer\PrayerPageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrayerPageController extends Controller
{
    private const TITLE_LIMIT = 65;

    private const DESCRIPTION_LIMIT = 155;

    public function index(Request $request, PrayerPageCatalog $catalog, PrayerPageService $service, PrayerIndexPolicy $policy): Response
    {
        [$locale, $localeConfig] = $this->localeContext($request);
        $code = $this->countryCode($request, $catalog, $locale);
        $country = $code === null ? null : $catalog->countries()[$code];
        $countries = collect($catalog->countries())->map(function ($country, $countryKey) use ($catalog, $locale, $code) {
            $entry = $country + ['url' => $catalog->url($locale, $countryKey)];
            if ($code === null) {
                uasort(
                    $entry['cities'],
                    fn ($a, $b) => strnatcasecmp($a['names'][$locale], $b['names'][$locale])
                );
            }

            return $entry;
        })->sortBy(fn ($country) => $country['names'][$locale], SORT_NATURAL | SORT_FLAG_CASE);
        $cities = $code === null ? [] : collect($catalog->cities($code))
            ->map(fn ($city, $slug) => $city + ['slug' => $slug, 'url' => $catalog->url($locale, $code, $slug)])
            ->sortBy(fn ($city) => $city['names'][$locale], SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
        $countryName = $country['names'][$locale] ?? '';
        $canonical = $catalog->url($locale, $code);
        $worldUrl = $catalog->url($locale);
        $alternates = $this->alternates($catalog, $code);
        $robots = $policy->robots($locale, $code);
        $hreflang = $policy->hreflang($locale, $code);
        $cityCount = $countries->sum(fn ($country) => count($country['cities']));
        $countryOverview = [];
        // A country page shows today's times for several cities: it ends at the earliest local midnight.
        $ttl = (int) config('performance.html_cache_ttl');

        if ($country !== null) {
            // The catalog contains major cities/capitals, but no population ranking.
            // Cover distinct time zones first, with a stable alphabetical tie-breaker.
            $candidates = collect($cities)->sortBy(fn ($city) => $city['names']['en'], SORT_NATURAL | SORT_FLAG_CASE);
            // Keep time-zone coverage and prefer curated cities within each zone.
            $candidates = $candidates->sortByDesc(fn ($city) => $policy->isIndexable($locale, $code, $city['slug']));
            $representatives = $candidates->unique('timezone')->take(8);
            $selectedSlugs = $representatives->pluck('slug')->all();
            $overviewCities = $representatives->concat($candidates->reject(fn ($city) => in_array($city['slug'], $selectedSlugs, true)))->take(8);
            foreach ($overviewCities as $city) {
                $now = $service->cityNow($city['timezone']);
                $countryOverview[] = $city + [
                    'today' => $service->schedule($code.'/'.$city['slug'], $city, $now->startOfDay(), 1)[0],
                ];
                // A country can span dates: no row may remain cached past its local midnight.
                $ttl = max(0, min($ttl, $service->secondsToMidnight($now)));
            }
        }

        return $this->publicResponse('prayer_pages.index', compact(
            'locale', 'localeConfig', 'country', 'countryName', 'countries', 'cities',
            'canonical', 'worldUrl', 'alternates', 'robots', 'hreflang', 'cityCount', 'countryOverview'
        ), $ttl);
    }

    public function show(Request $request, PrayerPageService $service, PrayerPageCatalog $catalog, PrayerIndexPolicy $policy, PrayerCityInsights $insightsService, HijriCalendar $calendar): Response
    {
        [$locale, $localeConfig] = $this->localeContext($request);
        $code = $this->countryCode($request, $catalog, $locale);
        abort_if($code === null, 404);
        $city = (string) $request->route('city');
        $cities = $catalog->cities($code);
        abort_unless(isset($cities[$city]), 404);
        $cityConfig = $cities[$city] + ['slug' => $city];
        $timezone = $cityConfig['timezone'];
        $now = $service->cityNow($timezone);
        $schedule = $service->schedule($code.'/'.$city, $cityConfig, $now->subDay()->startOfDay(), 9);
        $today = $schedule[1];
        // Convert the city's calendar date, independent of the UTC day.
        $hijriMonth = $calendar->fromGregorian($now->shiftTimezone('UTC'));
        $nextPrayer = $service->nextPrayer($today, $schedule[2], $now, $schedule[0]);
        $weeklySchedule = array_slice($schedule, 1, 7);
        $monthlySchedule = $service->schedule($code.'/'.$city, $cityConfig, $now->startOfMonth(), $now->daysInMonth);
        $insights = $insightsService->build($cityConfig, $today, $weeklySchedule, $monthlySchedule);
        $nearbyCities = array_map(fn ($nearby) => $nearby + [
            'url' => $catalog->url($locale, $code, $nearby['slug']),
        ], $service->nearestCities($city, $cities));
        $canonical = $catalog->url($locale, $code, $city);
        $alternates = $this->alternates($catalog, $code, $city);
        $robots = $policy->robots($locale, $code, $city);
        $hreflang = $policy->hreflang($locale, $code, $city);
        $cityName = $cityConfig['names'][$locale];
        $countryName = $catalog->countries()[$code]['names'][$locale];
        $countryUrl = $catalog->url($locale, $code);
        $worldUrl = $catalog->url($locale);
        $methodText = __('prayer_pages.method_text', [
            'city' => $cityName, 'method' => __('prayer_pages.methods.'.$cityConfig['method']),
            'school' => __('prayer_pages.schools.'.$cityConfig['school']), 'timezone' => $timezone,
        ]);
        [$seoTitle, $seoDescription] = $this->cityMeta($today['times'], $cityName, $countryName, $timezone);
        // Today's times are in the title, the description and the page: the cached copy
        // ends at the city's local midnight. The browser picks the next prayer itself
        // from `$prayerInstants`, so a prayer boundary no longer needs a new render.
        $ttl = max(1, $service->secondsToMidnight($now));
        $prayerInstants = array_map(fn ($prayer) => [
            'key' => $prayer['key'],
            'label' => __('prayer_pages.prayers.'.$prayer['key']),
            'time' => $prayer['time'],
            'at' => $prayer['at']->timestamp,
        ], $service->prayerInstants($today, $schedule[2], $now, $schedule[0]));

        return $this->publicResponse('prayer_pages.show', compact(
            'locale', 'localeConfig', 'cityConfig', 'cityName', 'countryName', 'countryUrl', 'worldUrl',
            'timezone', 'today', 'hijriMonth', 'nextPrayer', 'weeklySchedule', 'monthlySchedule', 'nearbyCities',
            'canonical', 'alternates', 'robots', 'hreflang', 'insights', 'methodText', 'seoTitle', 'seoDescription', 'prayerInstants'
        ), $ttl);
    }

    /**
     * Search results show today's times in the title and description. The cached
     * page ends at the city's local midnight, so they stay current.
     * Polar days without a time keep the generic wording.
     */
    private function cityMeta(array $times, string $cityName, string $countryName, string $timezone): array
    {
        $keys = ['Fajr', 'Sunrise', 'Dhuhr', 'Asr', 'Maghrib', 'Isha'];
        $complete = collect($keys)->every(fn ($key) => preg_match('/^\d{1,2}:\d{2}$/', (string) ($times[$key] ?? '')) === 1);
        if (! $complete) {
            return [
                __('prayer_pages.city_title', ['city' => $cityName.', '.$countryName]),
                __('prayer_pages.city_description', ['city' => $cityName, 'country' => $countryName, 'timezone' => $timezone]),
            ];
        }
        $values = collect($keys)->mapWithKeys(fn ($key) => [strtolower($key) => $times[$key]])->all();
        $title = __('prayer_pages.city_title_times', ['city' => $cityName] + $values);
        $description = __('prayer_pages.city_description_times', ['city' => $cityName, 'country' => $countryName, 'timezone' => $timezone] + $values);

        // Search results cut long snippets: fall back to the shorter wording without the times.
        if (mb_strlen($title) > self::TITLE_LIMIT) {
            $title = __('prayer_pages.city_title', ['city' => $cityName]);
        }
        if (mb_strlen($description) > self::DESCRIPTION_LIMIT) {
            // Keep the six times and drop the closing sentence about the calendars.
            $cut = strrpos($description, $values['isha']);
            if ($cut !== false) {
                $description = rtrim(substr($description, 0, $cut + strlen($values['isha'])), " ,;:،؛").'.';
            }
            if (mb_strlen($description) > self::DESCRIPTION_LIMIT) {
                $description = __('prayer_pages.city_description', ['city' => $cityName, 'country' => $countryName, 'timezone' => $timezone]);
            }
        }

        return [
            mb_strimwidth($title, 0, self::TITLE_LIMIT + 10, '…'),
            mb_strimwidth($description, 0, self::DESCRIPTION_LIMIT + 10, '…'),
        ];
    }

    private function countryCode(Request $request, PrayerPageCatalog $catalog, string $locale): ?string
    {
        if ($request->route('countryCode')) {
            return $request->route('countryCode');
        }
        $slug = $request->route('country');
        if ($slug === null) {
            return null;
        }
        $code = $catalog->countryCode($slug, $locale);
        abort_if($code === null, 404);

        return $code;
    }

    private function localeContext(Request $request): array
    {
        $locale = (string) $request->route('locale');
        $localeConfig = config("prayer_pages.locales.$locale");
        abort_unless(is_array($localeConfig), 404);
        app()->setLocale($locale);

        return [$locale, $localeConfig];
    }

    private function alternates(PrayerPageCatalog $catalog, ?string $code = null, ?string $city = null): array
    {
        return collect(config('prayer_pages.locales'))->mapWithKeys(fn ($settings, $locale) => [
            $settings['language_tag'] => $catalog->url($locale, $code, $city),
        ])->all();
    }

    private function publicResponse(string $view, array $data, int $ttl): Response
    {
        $browserTtl = min($ttl, (int) config('performance.html_cache_browser_ttl'));

        return response()->view($view, $data)
            ->header('Cache-Control', "public, max-age=$browserTtl, s-maxage=$ttl")
            ->header('Vary', 'Accept-Encoding');
    }
}
