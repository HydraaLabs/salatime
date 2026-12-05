<?php

namespace App\Services\Prayer;

use Carbon\CarbonInterface;

/**
 * Facts that differ from one city to the next, computed from its coordinates
 * and schedule: Qibla direction and distance, fasting length, the next Friday
 * prayer and how Fajr and Maghrib move during the month. They give each city
 * page content of its own instead of a template around a timetable.
 */
class PrayerCityInsights
{
    private const KAABA_LAT = 21.4225;

    private const KAABA_LNG = 39.8262;

    private const COMPASS = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];

    /**
     * @param  array<int, array{date: CarbonInterface, times: array<string, string>}>  $weekly
     * @param  array<int, array{date: CarbonInterface, times: array<string, string>}>  $monthly
     */
    public function build(array $city, array $today, array $weekly, array $monthly): array
    {
        [$bearing, $distance] = $this->qibla((float) $city['latitude'], (float) $city['longitude']);

        $friday = collect($weekly)->first(fn ($day) => $day['date']->dayOfWeek === CarbonInterface::FRIDAY);
        $first = $monthly[0] ?? null;
        $last = $monthly[count($monthly) - 1] ?? null;

        return [
            'qibla_bearing' => (int) round($bearing),
            'qibla_compass' => self::COMPASS[(int) round($bearing / 45) % 8],
            'kaaba_distance' => (int) round($distance),
            'fasting' => $this->duration($today['times']['Fajr'] ?? null, $today['times']['Maghrib'] ?? null),
            'friday' => $friday && $this->isTime($friday['times']['Dhuhr'] ?? null)
                ? ['date' => $friday['date'], 'dhuhr' => $friday['times']['Dhuhr']]
                : null,
            'month' => $first && $last && $this->allTimes([$first, $last], ['Fajr', 'Maghrib'])
                ? [
                    'fajr_first' => $first['times']['Fajr'], 'fajr_last' => $last['times']['Fajr'],
                    'maghrib_first' => $first['times']['Maghrib'], 'maghrib_last' => $last['times']['Maghrib'],
                    'first' => $first['date'], 'last' => $last['date'],
                ]
                : null,
        ];
    }

    /** Initial great-circle bearing (degrees from true north) and distance (km) to the Kaaba. */
    public function qibla(float $lat, float $lng): array
    {
        $phi1 = deg2rad($lat);
        $phi2 = deg2rad(self::KAABA_LAT);
        $dLambda = deg2rad(self::KAABA_LNG - $lng);
        $bearing = rad2deg(atan2(
            sin($dLambda) * cos($phi2),
            cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($dLambda)
        ));
        $a = sin(($phi2 - $phi1) / 2) ** 2 + cos($phi1) * cos($phi2) * sin($dLambda / 2) ** 2;

        return [fmod($bearing + 360, 360), 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a))];
    }

    private function duration(?string $from, ?string $to): ?array
    {
        if (! $this->isTime($from) || ! $this->isTime($to)) {
            return null;
        }
        $minutes = $this->minutes($to) - $this->minutes($from);
        if ($minutes <= 0) {
            return null;
        }

        return ['hours' => intdiv($minutes, 60), 'minutes' => $minutes % 60];
    }

    private function allTimes(array $days, array $keys): bool
    {
        foreach ($days as $day) {
            foreach ($keys as $key) {
                if (! $this->isTime($day['times'][$key] ?? null)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function isTime(?string $value): bool
    {
        return $value !== null && preg_match('/^\d{1,2}:\d{2}$/', $value) === 1;
    }

    private function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }
}
