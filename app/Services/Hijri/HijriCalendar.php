<?php

namespace App\Services\Hijri;

use Carbon\CarbonImmutable;
use IntlCalendar;

/** Umm al-Qura conversions through ICU, always at noon UTC to avoid DST edges. */
class HijriCalendar
{
    public function fromGregorian(CarbonImmutable $date): array
    {
        $calendar = $this->calendar();
        $calendar->setTime($date->setTimezone('UTC')->setTime(12, 0)->getTimestamp() * 1000);

        return [
            'year' => $calendar->get(IntlCalendar::FIELD_YEAR),
            'month' => $calendar->get(IntlCalendar::FIELD_MONTH) + 1,
            'day' => $calendar->get(IntlCalendar::FIELD_DAY_OF_MONTH),
        ];
    }

    public function toGregorian(int $year, int $month, int $day): CarbonImmutable
    {
        $calendar = $this->calendar();
        $calendar->clear();
        $calendar->set($year, $month - 1, $day, 12, 0, 0);

        return CarbonImmutable::createFromTimestampUTC(intdiv((int) $calendar->getTime(), 1000))->startOfDay();
    }

    public function monthLength(int $year, int $month): int
    {
        $calendar = $this->calendar();
        $calendar->clear();
        $calendar->set($year, $month - 1, 1, 12, 0, 0);

        return $calendar->getActualMaximum(IntlCalendar::FIELD_DAY_OF_MONTH);
    }

    /** @return list<array{day:int, date:CarbonImmutable}> */
    public function monthDays(int $year, int $month): array
    {
        $first = $this->toGregorian($year, $month, 1);

        return array_map(fn ($day) => ['day' => $day, 'date' => $first->addDays($day - 1)],
            range(1, $this->monthLength($year, $month)));
    }

    /** @return list<array{key:string, year:int, month:int, day:int, date:CarbonImmutable}> */
    public function events(int $year): array
    {
        $events = [];
        foreach (config('hijri_pages.events') as $key => [$month, $day]) {
            $events[] = ['key' => $key, 'year' => $year, 'month' => $month, 'day' => $day,
                'date' => $this->toGregorian($year, $month, $day)];
        }

        return $events;
    }

    /** Events whose Gregorian date falls in the given Gregorian year. */
    public function eventsInGregorianYear(int $gregorianYear): array
    {
        $first = $this->fromGregorian(CarbonImmutable::create($gregorianYear, 1, 1, 12, 0, 0, 'UTC'))['year'];
        // 365 Gregorian days can touch three Hijri years (354-355 days each).
        $events = array_merge($this->events($first), $this->events($first + 1), $this->events($first + 2));

        return array_values(array_filter($events, fn ($event) => $event['date']->year === $gregorianYear));
    }

    private function calendar(): IntlCalendar
    {
        return IntlCalendar::createInstance('UTC', '@calendar=islamic-umalqura');
    }
}
