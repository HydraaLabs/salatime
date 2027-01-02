@extends('prayer_pages.layout')

@section('title', $seoTitle)
@section('description', $seoDescription)

@push('structured-data')
@php
    $homeUrl = \App\Support\SiteMenu::home($locale);
    $hasCompleteTimes = collect(['Fajr', 'Sunrise', 'Dhuhr', 'Asr', 'Maghrib', 'Isha'])
        ->every(fn ($key) => preg_match('/^\d{1,2}:\d{2}$/', (string) ($today['times'][$key] ?? '')) === 1);
    $faqTodayAnswer = $hasCompleteTimes
        ? __('prayer_pages.faq_1_a_times', [
            'city' => $cityName,
            'fajr' => $today['times']['Fajr'],
            'sunrise' => $today['times']['Sunrise'],
            'dhuhr' => $today['times']['Dhuhr'],
            'asr' => $today['times']['Asr'],
            'maghrib' => $today['times']['Maghrib'],
            'isha' => $today['times']['Isha'],
        ])
        : __('prayer_pages.faq_1_a');
    $compassName = __('prayer_pages.compass.'.$insights['qibla_compass']);
    $qiblaParams = ['city' => $cityName, 'bearing' => $insights['qibla_bearing'], 'compass' => $compassName,
        'distance' => $insights['kaaba_distance']];
    $faqs = [
        [
            'question' => __('prayer_pages.faq_1_q', ['city' => $cityName]),
            'answer' => $faqTodayAnswer,
        ],
        [
            'question' => __('prayer_pages.faq_qibla_q', ['city' => $cityName]),
            'answer' => __('prayer_pages.faq_qibla_a', $qiblaParams),
        ],
        [
            'question' => __('prayer_pages.faq_2_q'),
            'answer' => $methodText,
        ],
        [
            'question' => __('prayer_pages.faq_3_q'),
            'answer' => __('prayer_pages.faq_3_a'),
        ],
    ];
    if ($insights['friday']) {
        $faqs[] = [
            'question' => __('prayer_pages.faq_friday_q', ['city' => $cityName]),
            'answer' => __('prayer_pages.faq_friday_a', ['city' => $cityName, 'time' => $insights['friday']['dhuhr'],
                'date' => $insights['friday']['date']->locale($locale)->isoFormat('dddd D MMMM')]),
        ];
    }
    if ($insights['fasting']) {
        $faqs[] = [
            'question' => __('prayer_pages.faq_fasting_q', ['city' => $cityName]),
            'answer' => __('prayer_pages.faq_fasting_a', ['city' => $cityName] + $insights['fasting']
                + ['fajr' => $today['times']['Fajr'], 'maghrib' => $today['times']['Maghrib']]),
        ];
    }
    $pageSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $canonical.'#webpage',
                'url' => $canonical,
                'name' => __('prayer_pages.city_heading', ['city' => $cityName]),
                'description' => $seoDescription,
                'dateModified' => $today['date']->toAtomString(),
                'inLanguage' => $localeConfig['language_tag'],
                'isPartOf' => ['@id' => config('seo.site_url').'/#website'],
                'publisher' => ['@id' => config('seo.site_url').'/#organization'],
                'about' => [
                    '@type' => 'City',
                    'name' => $cityName,
                    'containedInPlace' => ['@type' => 'Country', 'name' => $countryName],
                    'geo' => [
                        '@type' => 'GeoCoordinates',
                        'latitude' => $cityConfig['latitude'],
                        'longitude' => $cityConfig['longitude'],
                    ],
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => __('prayer_pages.home'), 'item' => $homeUrl],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => __('prayer_pages.world_heading'), 'item' => $worldUrl],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $countryName, 'item' => $countryUrl],
                    ['@type' => 'ListItem', 'position' => 4, 'name' => $cityName, 'item' => $canonical],
                ],
            ],
            [
                '@type' => 'ItemList',
                'name' => __('prayer_pages.today', ['date' => $today['date']->locale($locale)->isoFormat('D MMMM YYYY')]),
                'numberOfItems' => count($today['times']),
                'itemListElement' => collect($today['times'])->map(fn ($time, $key) => [
                    '@type' => 'ListItem',
                    'position' => array_search($key, array_keys($today['times']), true) + 1,
                    'name' => __('prayer_pages.prayers.'.$key),
                    'description' => $time,
                ])->values()->all(),
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => collect($faqs)->map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                ])->all(),
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($pageSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <div class="container breadcrumbs" aria-label="{{ __('prayer_pages.breadcrumb') }}">
        <a href="{{ $homeUrl }}">{{ __('prayer_pages.home') }}</a><span>›</span>
        <a href="{{ $worldUrl }}">{{ __('prayer_pages.world_heading') }}</a><span>›</span>
        <a href="{{ $countryUrl }}">{{ $countryName }}</a><span>›</span>
        <span>{{ $cityName }}</span>
    </div>

    <section class="hero">
        <div class="container hero-grid">
            <div>
                <span class="eyebrow">{{ __('prayer_pages.updated_daily') }}</span>
                <h1>{{ __('prayer_pages.city_heading', ['city' => $cityName]) }}</h1>
                <p class="hero-copy">{{ __('prayer_pages.today', ['date' => $today['date']->locale($locale)->isoFormat('dddd D MMMM YYYY')]) }}</p>
            </div>
            <div class="next-card">
                <span>{{ __('prayer_pages.next_prayer') }}</span>
                <strong data-next-name>{{ $nextPrayer['key'] ? __('prayer_pages.prayers.'.$nextPrayer['key']) : __('prayer_pages.unavailable') }}</strong>
                <div class="next-time"><span data-next-where>@if($nextPrayer['tomorrow']){{ __('prayer_pages.tomorrow') }}@else{{ $cityName }}@endif</span><b dir="ltr" data-next-time>{{ $nextPrayer['time'] }}</b></div>
            </div>
        </div>
    </section>

    @if($today['polar'])<div class="container notice">{{ __('prayer_pages.polar_note') }}</div>@endif
    <div class="container prayer-grid" aria-label="{{ __('prayer_pages.today', ['date' => $today['date']->format('Y-m-d')]) }}">
        @foreach($today['times'] as $key => $time)
        <article class="prayer-card @if(!$nextPrayer['tomorrow'] && $nextPrayer['key'] === $key) is-next @endif" data-prayer="{{ $key }}">
            <div class="prayer-icon" aria-hidden="true">{{ in_array($key, ['Fajr', 'Maghrib', 'Isha']) ? '☾' : '☀' }}</div>
            <span class="prayer-name">{{ __('prayer_pages.prayers.'.$key) }}</span>
            <span class="prayer-time" dir="ltr">{{ $time }}</span>
        </article>
        @endforeach
    </div>

    <div class="container app-strip">
        <p><strong>{{ __('prayer_pages.cta_city_title', ['city' => $cityName]) }}</strong> <span>{{ __('prayer_pages.cta_city_text') }}</span></p>
        @include('prayer_pages.store-links', ['medium' => 'city_top', 'labeled' => true])
    </div>

    <section class="section">
        <div class="container">
            <h2 class="section-title">{{ __('prayer_pages.weekly_heading', ['city' => $cityName]) }}</h2>
            <p class="section-intro">{{ __('prayer_pages.weekly_intro') }}</p>
            <div class="surface table-wrap">
                <table>
                    <thead><tr><th>{{ __('prayer_pages.date') }}</th>@foreach(array_keys($today['times']) as $key)<th>{{ __('prayer_pages.prayers.'.$key) }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($weeklySchedule as $dayIndex => $day)
                        <tr @class(['is-today' => $dayIndex === 0])>
                            <td>{{ $day['date']->locale($locale)->isoFormat('ddd D MMM') }}</td>
                            @foreach($day['times'] as $time)<td dir="ltr">{{ $time }}</td>@endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0">
        <div class="container">
            <h2 class="section-title">{{ __('prayer_pages.monthly_heading', ['month' => $today['date']->locale($locale)->isoFormat('MMMM YYYY')]) }}</h2>
            <p class="section-intro">{{ __('prayer_pages.monthly_intro', ['timezone' => $timezone]) }}</p>
            @if(collect($monthlySchedule)->contains('polar', true))<p class="notice">{{ __('prayer_pages.polar_note') }}</p>@endif
            <div class="surface table-wrap">
                <table class="monthly-calendar">
                    <caption class="sr-only">{{ __('prayer_pages.monthly_heading', ['month' => $today['date']->locale($locale)->isoFormat('MMMM YYYY')]) }} — {{ $cityName }}</caption>
                    <thead><tr><th scope="col">{{ __('prayer_pages.date') }}</th>@foreach(array_keys($today['times']) as $key)<th scope="col">{{ __('prayer_pages.prayers.'.$key) }}</th>@endforeach</tr></thead>
                    <tbody>@foreach($monthlySchedule as $day)
                        <tr @class(['is-today' => $day['date']->isSameDay($today['date'])])><th scope="row">{{ $day['date']->locale($locale)->isoFormat('ddd D MMM') }}</th>@foreach($day['times'] as $time)<td dir="ltr">{{ $time }}</td>@endforeach</tr>
                    @endforeach</tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0">
        <div class="container content-grid">
            <article class="surface info-card">
                <h2>{{ __('prayer_pages.method_heading') }}</h2>
                <p>{{ $methodText }}</p>
                <div class="notice">{{ __('prayer_pages.accuracy_note') }}</div>
                <p>{{ __('prayer_pages.high_latitude_note') }}</p>
            </article>
            <aside class="surface info-card">
                <h2>{{ $cityName }}, {{ $countryName }}</h2>
                <p>{{ number_format($cityConfig['latitude'], 4) }}, {{ number_format($cityConfig['longitude'], 4) }}<br><bdi>{{ $timezone }}</bdi><br>{{ __('prayer_pages.updated_daily') }}</p>
            </aside>
        </div>
    </section>

    <section class="section" style="padding-top: 0">
        <div class="container">
            <article class="surface info-card">
                <h2>{{ __('prayer_pages.insights_heading', ['city' => $cityName]) }}</h2>
                <p>{{ __('prayer_pages.qibla_text', $qiblaParams) }}</p>
                <p><a style="text-decoration:underline" href="{{ \App\Http\Controllers\Quran\Blog\BlogPublicController::url($locale, 'how-to-find-qibla-direction') }}">{{ __('prayer_pages.qibla_guide') }}</a></p>
                @if($hijriMonth['year'] >= config('hijri_pages.first_year') && $hijriMonth['year'] <= config('hijri_pages.last_year'))
                    <p><a style="text-decoration:underline" href="{{ \App\Http\Controllers\HijriPageController::url($locale, $hijriMonth['year'], $hijriMonth['month']) }}">
                        {{ __('hijri_pages.current_month', ['month' => __('hijri_pages.months.'.$hijriMonth['month']), 'year' => $hijriMonth['year']]) }}
                    </a></p>
                @endif
                @if($insights['fasting'])<p>{{ __('prayer_pages.fasting_text', ['city' => $cityName] + $insights['fasting']) }}</p>@endif
                @if($insights['month'])<p>{{ __('prayer_pages.month_text', ['city' => $cityName,
                    'month' => $today['date']->locale($locale)->isoFormat('MMMM'),
                    'fajr_first' => $insights['month']['fajr_first'], 'fajr_last' => $insights['month']['fajr_last'],
                    'maghrib_first' => $insights['month']['maghrib_first'], 'maghrib_last' => $insights['month']['maghrib_last']]) }}</p>@endif
            </article>
        </div>
    </section>

    <section class="section" style="padding-top: 0">
        <div class="container">
            <h2 class="section-title">{{ __('prayer_pages.nearby_heading') }}</h2>
            <div class="city-grid">
                @foreach($nearbyCities as $nearby)
                <a class="city-card" href="{{ $nearby['url'] }}">
                    <span><strong>{{ $nearby['names'][$locale] }}</strong><small>{{ (int) round($nearby['distance']) }} km</small></span><span aria-hidden="true">→</span>
                </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0">
        <div class="container">
            <h2 class="section-title">{{ __('prayer_pages.faq_heading') }}</h2>
            <div class="faq-list">
                @foreach($faqs as $faq)
                <details><summary>{{ $faq['question'] }}</summary><p>{{ $faq['answer'] }}</p></details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0">
        <div class="container surface app-cta">
            <div><h2>{{ __('prayer_pages.app_heading') }}</h2><p>{{ __('prayer_pages.app_text') }}</p></div>
            @include('prayer_pages.store-links', ['medium' => 'city_bottom', 'labeled' => true])
        </div>
    </section>

@php($nextPrayerClient = ['tz' => $today['event_zone'] ?? $timezone, 'city' => $cityName, 'tomorrow' => __('prayer_pages.tomorrow'), 'prayers' => $prayerInstants])
<script>
// This page may be served from a cache that was built earlier today: the browser picks
// the next prayer itself from the exact prayer times of yesterday, today and tomorrow.
(function () {
    var data = {!! json_encode($nextPrayerClient, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
    var name = document.querySelector('[data-next-name]');
    var where = document.querySelector('[data-next-where]');
    var time = document.querySelector('[data-next-time]');
    var cards = document.querySelectorAll('[data-prayer]');
    var day;
    try {
        day = new Intl.DateTimeFormat('en-CA', { timeZone: data.tz, year: 'numeric', month: '2-digit', day: '2-digit' });
    } catch (e) { return; }
    function refresh() {
        var now = Date.now() / 1000, next = null, i;
        for (i = 0; i < data.prayers.length; i++) {
            if (data.prayers[i].at > now) { next = data.prayers[i]; break; }
        }
        if (!next || !name || !where || !time) return;
        var tomorrow = day.format(next.at * 1000) !== day.format(now * 1000);
        name.textContent = next.label;
        where.textContent = tomorrow ? data.tomorrow : data.city;
        time.textContent = next.time;
        cards.forEach(function (card) {
            card.classList.toggle('is-next', !tomorrow && card.getAttribute('data-prayer') === next.key);
        });
        setTimeout(refresh, Math.min(2147483000, Math.max(1000, next.at * 1000 - Date.now() + 1000)));
    }
    refresh();
})();
</script>
@endsection
