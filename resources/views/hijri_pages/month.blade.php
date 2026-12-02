@extends('prayer_pages.layout')
@php
    $name = __('hijri_pages.months.'.$month);
    $startText = $start->locale($locale)->isoFormat('D MMMM YYYY');
    $endText = $end->locale($locale)->isoFormat('D MMMM YYYY');
    $params = ['month' => $name, 'year' => $year, 'start' => $startText, 'end' => $endText, 'days' => count($days)];
    $about = __('hijri_months.descriptions.'.$month);
    $faqs = [
        [__('hijri_pages.faq_start_q', $params), __('hijri_pages.faq_start_a', $params)],
        [__('hijri_pages.faq_length_q', $params), __('hijri_pages.faq_length_a', $params)],
        [__('hijri_months.faq_about_q', $params), $about],
    ];
    // First day of the week: Saturday in Arabic, Sunday in Bengali and Hindi, Monday otherwise.
    $weekStart = ['ar' => 6, 'bn' => 0, 'hi' => 0][$locale] ?? 1;
    $lead = ($start->dayOfWeek - $weekStart + 7) % 7;
    $eventDays = collect($events)->mapWithKeys(fn ($e) => [$e['day'] => __('hijri_pages.events.'.$e['key'])]);
    $weekdays = collect(range(0, 6))->map(fn ($i) => \Carbon\CarbonImmutable::create(2026, 1, 4 + ($weekStart + $i) % 7)->locale($locale)->isoFormat('ddd'));
    $hubUrl = $pages::url($locale);
@endphp
@section('title', __('hijri_pages.month_title', array_merge($params, ['start' => $start->locale($locale)->isoFormat('D MMM'), 'end' => $end->locale($locale)->isoFormat('D MMM YYYY')])))
@section('description', __('hijri_pages.month_description', $params))
@push('structured-data')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($faq) => ['@type' => 'Question', 'name' => $faq[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]]], $faqs),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@include('hijri_pages._breadcrumbs', ['trail' => [[__('hijri_pages.hub'), $hubUrl], [__('hijri_pages.year_link', ['year' => $year]), $pages::url($locale, $year)], [$name, null]]])
@include('hijri_pages._styles')
<style>
    .hm-facts { display: grid; gap: 0; }
    .hm-facts div { display: flex; justify-content: space-between; align-items: baseline; gap: 16px; padding: 12px 0; border-top: 1px solid rgba(255,255,255,.14); }
    .hm-facts div:first-child { border-top: 0; padding-top: 4px; }
    .hm-facts span { color: #c8ddd5; font-size: .9rem; }
    .hm-facts b { color: white; font-size: 1.02rem; text-align: end; }
    .hm-facts b.is-gold { color: var(--gold); font-size: 1.7rem; line-height: 1; }
    a.hc-nav { display: inline-flex; align-items: center; justify-content: center; text-decoration: none; }
    .hc-nav.is-off { visibility: hidden; }
    .hm-legend { display: flex; flex-wrap: wrap; gap: 8px 18px; margin-top: 14px; color: var(--muted); font-size: .82rem; }
    .hm-legend span { display: inline-flex; align-items: center; gap: 7px; }
    .hm-legend i { width: 14px; height: 14px; border-radius: 4px; border: 1px solid var(--line); background: white; }
    .hm-legend i.f { background: #f7faf8; }
    .hm-legend i.e { background: #fdf9ee; border-color: #ecd9a6; }
    .hm-legend i.t { background: var(--green-800); border-color: var(--green-700); }
    .hm-side { display: grid; gap: 18px; }
    .hm-about { padding: 22px; }
    .hm-about h2 { margin: 0 0 10px; font-size: 1.3rem; }
    .hm-about p { margin: 0; color: var(--muted); line-height: 1.65; }
    .hm-about a { display: inline-block; margin-top: 12px; color: var(--green-700); font-weight: 800; }
    .hm-empty { margin: 0; color: var(--muted); }
    .hm-list { margin-top: 16px; padding: 0; border: 0; background: none; }
    .hm-list > summary { cursor: pointer; color: var(--green-700); font-weight: 800; }
    .hm-list table { margin-top: 12px; }
    .hm-months { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; }
    .hm-months a { display: flex; flex-direction: column; gap: 2px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 14px; background: white; }
    .hm-months a small { color: var(--muted); font-size: .74rem; font-weight: 700; }
    .hm-months a strong { font-size: .95rem; line-height: 1.25; }
    .hm-months a:hover { border-color: var(--gold); }
    .hm-months a[aria-current] { background: var(--green-800); border-color: var(--green-800); }
    .hm-months a[aria-current] small, .hm-months a[aria-current] strong { color: white; }
    .hm-year-link { display: inline-block; margin-top: 14px; color: var(--green-700); font-weight: 800; }
    @media (max-width: 900px) { .hm-months { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .hm-months { grid-template-columns: repeat(2, minmax(0, 1fr)); } .hm-about { padding: 16px; } }
</style>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">{{ __('hijri_months.position', ['n' => $month]) }}</span>
            <h1>{{ __('hijri_pages.month_heading', $params) }}</h1>
            <p class="hero-copy">{{ __('hijri_pages.month_intro', $params) }}</p>
        </div>
        <div class="next-card hm-facts">
            <div><span>{{ __('hijri_pages.starts_col') }}</span><b>{{ $start->locale($locale)->isoFormat('dddd D MMMM YYYY') }}</b></div>
            <div><span>{{ __('hijri_pages.ends_col') }}</span><b>{{ $end->locale($locale)->isoFormat('dddd D MMMM YYYY') }}</b></div>
            <div><span>{{ __('hijri_pages.days_col') }}</span><b class="is-gold">{{ count($days) }}</b></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container hc-layout">
        <div class="surface hc-card">
            <div class="hc-head">
                @if($previousUrl)<a class="hc-nav" href="{{ $previousUrl }}" aria-label="{{ __('hijri_pages.previous_month') }} : {{ $previousName }}" title="{{ $previousName }}">‹</a>@else<span class="hc-nav is-off"></span>@endif
                <div class="hc-title">
                    <h2>{{ $name }} {{ $year }}</h2>
                    <span>{{ $start->locale($locale)->isoFormat('D MMM') }} – {{ $end->locale($locale)->isoFormat('D MMM YYYY') }}</span>
                </div>
                @if($nextUrl)<a class="hc-nav" href="{{ $nextUrl }}" aria-label="{{ __('hijri_pages.next_month') }} : {{ $nextName }}" title="{{ $nextName }}">›</a>@else<span class="hc-nav is-off"></span>@endif
            </div>
            <div class="hc-grid">
                @foreach($weekdays as $weekday)<div class="hc-wd">{{ $weekday }}</div>@endforeach
                @for($i = 0; $i < $lead; $i++)<div class="hc-pad"></div>@endfor
                @foreach($days as $row)
                    @php $isToday = $row['date']->equalTo($todayDate); @endphp
                    <div @class(['hc-day', 'is-today' => $isToday, 'is-friday' => $row['date']->isFriday(), 'has-event' => isset($eventDays[$row['day']])])
                         title="{{ $pages->label($year, $month, $row['day']) }} · {{ $row['date']->locale($locale)->isoFormat('dddd D MMMM YYYY') }}" @if($isToday) aria-current="date" @endif>
                        <b>{{ $row['day'] }}</b>
                        <small>{{ $row['date']->locale($locale)->isoFormat($row['day'] === 1 || $row['date']->day === 1 ? 'D MMM' : 'D') }}</small>
                        @isset($eventDays[$row['day']])<em>{{ $eventDays[$row['day']] }}</em>@endisset
                    </div>
                @endforeach
            </div>
            <div class="hm-legend">
                <span><i class="f"></i>{{ __('hijri_months.legend_friday') }}</span>
                <span><i class="e"></i>{{ __('hijri_months.legend_event') }}</span>
                <span><i class="t"></i>{{ __('hijri_months.legend_today') }}</span>
            </div>
            <p class="hc-note">{{ __('hijri_pages.date_note') }} <a href="{{ $hubUrl }}#hijri-calendar" style="color: var(--green-700); font-weight: 800">{{ __('hijri_months.adjust') }} ›</a></p>
            <details class="hm-list">
                <summary>{{ __('hijri_months.day_list') }}</summary>
                <div class="table-wrap is-compact">
                    <table>
                        <thead><tr><th>{{ $name }} {{ $year }}</th><th>{{ __('hijri_pages.gregorian_col') }}</th></tr></thead>
                        <tbody>
                        @foreach($days as $row)
                            <tr @class(['is-today' => $row['date']->equalTo($todayDate)])>
                                <td><strong>{{ $row['day'] }}</strong></td>
                                <td>{{ $row['date']->locale($locale)->isoFormat('dddd D MMMM YYYY') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </div>
        <aside class="hm-side">
            <div class="surface hc-events">
                <h2>{{ __('hijri_pages.month_events') }}</h2>
                @if($events)
                    <ol>
                        @foreach($events as $event)
                            <li>
                                <strong>{{ __('hijri_pages.events.'.$event['key']) }}</strong>
                                <span>{{ $pages->label($event['year'], $event['month'], $event['day']) }}</span>
                                <span>{{ $event['date']->locale($locale)->isoFormat('dddd D MMMM YYYY') }}</span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="hm-empty">{{ __('hijri_months.no_events') }}</p>
                    @if($nextEvent)
                        <p class="hm-empty" style="margin-top: 8px">{{ __('hijri_months.next_event', ['event' => __('hijri_pages.events.'.$nextEvent['key']), 'date' => $nextEvent['date']->locale($locale)->isoFormat('dddd D MMMM YYYY')]) }}</p>
                    @endif
                @endif
            </div>
            <div class="surface hm-about">
                <h2>{{ __('hijri_months.about', ['month' => $name]) }}</h2>
                <p>{{ $about }}</p>
            </div>
        </aside>
    </div>
</section>

<section class="section" style="padding-top: 0">
    <div class="container">
        <h2 class="section-title">{{ __('hijri_months.year_months', ['year' => $year]) }}</h2>
        <nav class="hm-months" aria-label="{{ __('hijri_months.year_months', ['year' => $year]) }}">
            @foreach(__('hijri_pages.months') as $number => $monthName)
                <a href="{{ $pages::url($locale, $year, $number) }}" @if($number === $month) aria-current="page" @endif><small>{{ $number }}</small><strong>{{ $monthName }}</strong></a>
            @endforeach
        </nav>
        <a class="hm-year-link" href="{{ $pages::url($locale, $year) }}">{{ __('hijri_months.year_page', ['year' => $year]) }} ›</a>
    </div>
</section>

<section class="section" style="padding-top: 0">
    <div class="container">
        <h2 class="section-title">{{ __('hijri_pages.faq_heading') }}</h2>
        <div class="faq-list">
            @foreach($faqs as [$question, $answer])
                <details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
            @endforeach
        </div>
    </div>
</section>
@include('hijri_pages._app', ['medium' => 'hijri_month'])
@endsection
