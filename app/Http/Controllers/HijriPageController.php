<?php

namespace App\Http\Controllers;

use App\Services\Hijri\HijriCalendar;
use App\Services\Prayer\PrayerIndexPolicy;
use App\Services\Prayer\PrayerPageCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Indexable Hijri calendar: today, Hijri years, Hijri months and Gregorian years. */
class HijriPageController extends Controller
{
    public function __construct(private HijriCalendar $hijri, private PrayerPageCatalog $catalog)
    {
    }

    public static function url(string $locale, ?int $year = null, ?int $month = null): string
    {
        $path = config("hijri_pages.slugs.$locale");
        if ($year !== null) {
            $path .= '/'.$year;
        }
        if ($month !== null) {
            $path .= '/'.config("hijri_pages.months.$month");
        }

        return rtrim(config('seo.site_url'), '/').'/'.$path;
    }

    public function index(Request $request): Response
    {
        $locale = $this->locale($request);
        $now = CarbonImmutable::now('UTC');
        $today = $this->hijri->fromGregorian($now);
        $events = array_merge($this->hijri->events($today['year']), $this->hijri->events($today['year'] + 1));
        $upcoming = array_slice(array_values(array_filter($events, fn ($e) => $e['date']->gte($now->startOfDay()))), 0, 6);

        return $this->render('hijri_pages.index', $locale, [
            'today' => $today,
            'todayLabel' => $this->label($today['year'], $today['month'], $today['day']),
            'todayGregorian' => $this->gregorian($now, $locale),
            'monthDays' => $this->hijri->monthDays($today['year'], $today['month']),
            'upcoming' => $upcoming,
            'years' => range(config('hijri_pages.first_year'), config('hijri_pages.last_year')),
            'gregorianYears' => range(config('hijri_pages.first_gregorian_year'), config('hijri_pages.last_gregorian_year')),
            'todayDate' => $now->startOfDay(),
            'calendar' => $this->calendarSettings($locale),
            'yearStart' => $this->hijri->toGregorian($today['year'], 1, 1),
            'yearEnd' => $this->hijri->toGregorian($today['year'] + 1, 1, 1)->subDay(),
            'nextRamadan' => collect($events)->first(fn ($e) => $e['key'] === 'ramadan' && $e['date']->gte($now->startOfDay())),
        ], fn ($l) => self::url($l), max(60, min(3600, $now->diffInSeconds($now->addDay()->startOfDay()))));
    }

    public function year(Request $request): Response
    {
        $locale = $this->locale($request);
        $year = (int) $request->route('year');
        if ($year >= config('hijri_pages.first_gregorian_year') && $year <= config('hijri_pages.last_gregorian_year')) {
            return $this->render('hijri_pages.gregorian', $locale, [
                'year' => $year,
                'events' => $this->hijri->eventsInGregorianYear($year),
            ], fn ($l) => self::url($l, $year));
        }
        abort_unless($this->inRange($year), 404);

        $months = [];
        foreach (range(1, 12) as $month) {
            $start = $this->hijri->toGregorian($year, $month, 1);
            $days = $this->hijri->monthLength($year, $month);
            $months[] = ['month' => $month, 'start' => $start, 'end' => $start->addDays($days - 1), 'days' => $days];
        }

        return $this->render('hijri_pages.year', $locale, [
            'year' => $year,
            'months' => $months,
            'events' => $this->hijri->events($year),
        ], fn ($l) => self::url($l, $year));
    }

    /**
     * Month pages repeat the same "about" text from one year to the next. Only
     * the current and next Hijri years are indexed; other months stay
     * reachable with noindex,follow and are left out of the sitemap.
     */
    public function isMonthIndexable(int $year): bool
    {
        $current = $this->hijri->fromGregorian(CarbonImmutable::now('UTC'))['year'];

        return $year >= $current && $year <= $current + 1;
    }

    public function month(Request $request): Response
    {
        $locale = $this->locale($request);
        $year = (int) $request->route('year');
        $month = array_search((string) $request->route('month'), config('hijri_pages.months'), true);
        abort_unless($this->inRange($year) && $month !== false, 404);

        $days = $this->hijri->monthDays($year, $month);
        [$prevYear, $prevMonth] = $month === 1 ? [$year - 1, 12] : [$year, $month - 1];
        [$nextYear, $nextMonth] = $month === 12 ? [$year + 1, 1] : [$year, $month + 1];

        return $this->render('hijri_pages.month', $locale, [
            'year' => $year,
            'month' => $month,
            'days' => $days,
            'start' => $days[0]['date'],
            'end' => end($days)['date'],
            'events' => array_values(array_filter($this->hijri->events($year), fn ($e) => $e['month'] === $month)),
            'previousUrl' => $this->inRange($prevYear) ? self::url($locale, $prevYear, $prevMonth) : null,
            'previousName' => __("hijri_pages.months.$prevMonth").' '.$prevYear,
            'nextUrl' => $this->inRange($nextYear) ? self::url($locale, $nextYear, $nextMonth) : null,
            'nextName' => __("hijri_pages.months.$nextMonth").' '.$nextYear,
            'todayDate' => CarbonImmutable::now('UTC')->startOfDay(),
            'nextEvent' => collect(array_merge($this->hijri->events($year), $this->hijri->events($year + 1)))
                ->first(fn ($e) => $e['date']->gt(end($days)['date'])),
        ], fn ($l) => self::url($l, $year, $month), 86400, $this->isMonthIndexable($year));
    }

    /** Data for the interactive calendar: countries, usual offsets and labels. */
    private function calendarSettings(string $locale): array
    {
        $countries = [];
        $timezones = config('hijri_pages.timezone_aliases');
        foreach ($this->catalog->countries() as $code => $country) {
            $countries[$code] = $country['names'][$locale] ?? $country['names']['en'];
            foreach ($country['cities'] as $city) {
                $timezones[$city['timezone']] ??= $code;
            }
        }
        $collator = class_exists(\Collator::class) ? new \Collator($locale) : null;
        $collator ? $collator->asort($countries) : asort($countries);

        $monthPages = [];
        foreach (range(config('hijri_pages.first_year'), config('hijri_pages.last_year')) as $year) {
            foreach (range(1, 12) as $month) {
                $monthPages[$year.'-'.$month] = self::url($locale, $year, $month);
            }
        }

        return [
            'countries' => array_map(fn ($code, $name) => [$code, $name], array_keys($countries), $countries),
            'timezones' => $timezones,
            'offsets' => (object) config('hijri_pages.country_offsets'),
            'months' => array_values(__('hijri_pages.months')),
            'events' => array_map(fn ($key, $date) => ['name' => __("hijri_pages.events.$key"), 'month' => $date[0], 'day' => $date[1]],
                array_keys(config('hijri_pages.events')), config('hijri_pages.events')),
            'monthPages' => $monthPages,
            'text' => [
                'dateFormat' => __('hijri_pages.date_format'),
                'today' => __('hijri_pages.today'),
                'tomorrow' => __('hijri_pages.tomorrow'),
                'inDays' => __('hijri_pages.in_days'),
                'countryNote' => __('hijri_pages.country_note'),
            ],
        ];
    }

    /** "20 Jumada al-Akhirah 1448 AH" in the page language. */
    public function label(int $year, int $month, int $day): string
    {
        return __('hijri_pages.date_format', ['day' => $day, 'month' => __("hijri_pages.months.$month"), 'year' => $year]);
    }

    public function gregorian(CarbonImmutable $date, string $locale): string
    {
        return $date->locale($locale)->isoFormat('D MMMM YYYY');
    }

    private function inRange(int $year): bool
    {
        return $year >= config('hijri_pages.first_year') && $year <= config('hijri_pages.last_year');
    }

    private function locale(Request $request): string
    {
        $locale = (string) $request->route('locale');
        abort_unless(is_array(config("prayer_pages.locales.$locale")), 404);
        app()->setLocale($locale);

        return $locale;
    }

    private function render(string $view, string $locale, array $data, callable $urlFor, int $ttl = 86400, bool $indexable = true): Response
    {
        $alternates = collect(config('prayer_pages.locales'))->mapWithKeys(fn ($settings, $l) => [
            $settings['language_tag'] => $urlFor($l),
        ])->all();
        if (! $indexable) {
            // A noindex page must not expire on the new Hijri year without being re-rendered.
            $ttl = min($ttl, 3600);
        }
        // The pages show today's (UTC) date: a cached copy ends at the next UTC midnight.
        $now = CarbonImmutable::now('UTC');
        $ttl = max(1, min($ttl, (int) $now->diffInSeconds($now->addDay()->startOfDay())));
        $browserTtl = min($ttl, (int) config('performance.html_cache_browser_ttl'));

        return response()->view($view, $data + [
            'locale' => $locale,
            'localeConfig' => config("prayer_pages.locales.$locale"),
            'canonical' => $urlFor($locale),
            'alternates' => $alternates,
            'robots' => $indexable ? PrayerIndexPolicy::INDEX : PrayerIndexPolicy::NOINDEX,
            'hreflang' => $indexable ? $alternates : [],
            'worldUrl' => $this->catalog->url($locale),
            'hubUrl' => self::url($locale),
            'pages' => $this,
        ])->header('Cache-Control', "public, max-age=$browserTtl, s-maxage=$ttl")->header('Vary', 'Accept-Encoding');
    }
}
