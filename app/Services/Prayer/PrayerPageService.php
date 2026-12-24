<?php

namespace App\Services\Prayer;

use App\Vendor\PrayerTimes\Method;
use App\Vendor\PrayerTimes\PrayerTimes;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class PrayerPageService
{
    private const PRAYER_KEYS = ['Fajr', 'Sunrise', 'Dhuhr', 'Asr', 'Maghrib', 'Isha'];

    // IANA 2026c, africa: Casablanca moved to permanent GMT at this instant.
    // Defer to native rules (including any future changes) once PHP knows the transition.
    private function needsCasablancaRules(string $zone): bool
    {
        return $zone === 'Africa/Casablanca'
            && CarbonImmutable::parse('2026-09-20 01:00:00 UTC')->setTimezone($zone)->offset !== 0;
    }

    public function cityNow(string $zone): CarbonImmutable
    {
        $now = CarbonImmutable::now('UTC')->setTimezone($zone);

        return $this->needsCasablancaRules($zone) && $now->gte('2026-09-20 01:00:00 UTC')
            ? $now->utc() : $now;
    }

    public function secondsToMidnight(CarbonImmutable $now): int
    {
        $midnight = $now->addDay()->startOfDay();
        if ($this->needsCasablancaRules($now->timezoneName) && $midnight->toDateString() > '2026-09-20') {
            $midnight = $midnight->shiftTimezone('UTC');
        }

        return (int) $now->utc()->diffInSeconds($midnight->utc());
    }

    public function schedule(string $slug, array $city, CarbonImmutable $start, int $days = 7): array
    {
        $timezone = $city['timezone'] ?? config('prayer_pages.timezone');
        $method = $city['method'] ?? config('prayer_pages.method', Method::METHOD_MOROCCO);
        $school = $city['school'] ?? PrayerTimes::SCHOOL_STANDARD;
        $fallback = $this->needsCasablancaRules($timezone);
        // Keep the requested civil date when crossing the last Moroccan clock change.
        $start = $start->setTimezone($fallback && $start->gte('2026-09-20 01:00:00 UTC') ? 'UTC' : $timezone)->startOfDay();
        $inputs = [$city['latitude'], $city['longitude'], $timezone, $method, $school];
        if ($timezone === 'Africa/Casablanca') {
            $inputs[] = $fallback ? 'IANA-2026c' : $start->getTimezone()->getTransitions(
                $start->timestamp, $start->addDays($days)->timestamp
            );
        }
        $fingerprint = hash('sha256', json_encode($inputs));
        $cacheKey = sprintf('prayer-pages:v4:%s:%s:%s:%d', $fingerprint, $slug, $start->format('Y-m-d'), $days);

        return Cache::remember($cacheKey, now()->addHours(30), function () use ($city, $start, $days, $timezone, $method, $school, $fallback) {
            $calculator = new PrayerTimes(
                $method,
                $school
            );
            $schedule = [];

            for ($offset = 0; $offset < $days; $offset++) {
                $date = $start->addDays($offset);
                $dayZone = $timezone;
                if ($fallback) {
                    // Midnight on the 20th was still +01. All six events occur after the rollback.
                    $dayZone = $date->toDateString() >= '2026-09-20' ? 'UTC' : $timezone;
                    $date = $date->shiftTimezone($date->toDateString() > '2026-09-20' ? 'UTC' : $timezone);
                }
                $rawTimes = $calculator->getTimesForToday(
                    // Use the daytime offset on days when clocks change after midnight.
                    $date->format('Y-m-d').' 12:00:00',
                    $city['latitude'],
                    $city['longitude'],
                    $dayZone
                );

                // At polar latitudes there may be no sunrise or sunset. Do not invent a timetable.
                $sun = date_sun_info($date->setTime(12, 0)->timestamp, $city['latitude'], $city['longitude']);
                $polar = is_bool($sun['sunrise']) || is_bool($sun['sunset']);
                $times = [];
                foreach (self::PRAYER_KEYS as $key) {
                    $value = $rawTimes[$key] ?? PrayerTimes::INVALID_TIME;
                    $times[$key] = $polar || $value === PrayerTimes::INVALID_TIME ? '—' : $value;
                }

                $schedule[] = [
                    'date' => $date,
                    'event_zone' => $dayZone,
                    'times' => $times,
                    'polar' => $polar,
                ];
            }

            return $schedule;
        });
    }

    /**
     * Every prayer of the given days with its exact instant, in time order.
     * The page ships this list so the browser can pick the next prayer itself.
     */
    public function prayerInstants(array $today, array $tomorrow, CarbonImmutable $now, ?array $yesterday = null): array
    {
        $instants = [];
        foreach (array_filter([$yesterday, $today, $tomorrow]) as $day) {
            $previous = null;
            foreach (['Fajr', 'Dhuhr', 'Asr', 'Maghrib', 'Isha'] as $key) {
                $time = $day['times'][$key] ?? '—';
                if ($time === '—') {
                    continue;
                }
                $at = CarbonImmutable::createFromFormat('!Y-m-d H:i', $day['date']->format('Y-m-d').' '.$time, $day['event_zone'] ?? $now->timezone);
                // Isha can fall after midnight and belong to the previous prayer day.
                if ($previous !== null && $at->lt($previous)) {
                    $at = $at->addDay();
                }
                $previous = $at;
                $instants[] = ['key' => $key, 'time' => $time, 'at' => $at];
            }
        }

        return collect($instants)->sortBy(fn ($prayer) => $prayer['at']->timestamp)->values()->all();
    }

    public function nextPrayer(array $today, array $tomorrow, CarbonImmutable $now, ?array $yesterday = null): array
    {
        foreach ($this->prayerInstants($today, $tomorrow, $now, $yesterday) as $prayer) {
            if ($now->lt($prayer['at'])) {
                return $prayer + ['tomorrow' => ! $prayer['at']->isSameDay($now)];
            }
        }

        return ['key' => null, 'time' => '—', 'tomorrow' => false, 'at' => null];
    }

    public function nearestCities(string $currentSlug, array $cities, int $limit = 8): array
    {
        $current = $cities[$currentSlug];

        return collect($cities)
            ->except($currentSlug)
            ->map(function (array $city, string $slug) use ($current) {
                $lat = deg2rad($city['latitude'] - $current['latitude']);
                $lng = deg2rad($city['longitude'] - $current['longitude']);
                $a = sin($lat / 2) ** 2
                    + cos(deg2rad($current['latitude'])) * cos(deg2rad($city['latitude'])) * sin($lng / 2) ** 2;

                return $city + [
                    'slug' => $slug,
                    'distance' => 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a)),
                ];
            })
            ->sortBy('distance')
            ->take($limit)
            ->values()
            ->all();
    }
}
