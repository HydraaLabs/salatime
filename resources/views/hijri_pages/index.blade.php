@extends('prayer_pages.layout')
@section('title', __('hijri_pages.hub_title', ['date' => $todayLabel, 'year' => $today['year']]))
@section('description', __('hijri_pages.hub_description', ['date' => $todayLabel, 'gregorian' => $todayGregorian, 'year' => $today['year']]))
@php
    $longDate = fn ($date) => $date->locale($locale)->isoFormat('dddd D MMMM YYYY');
    $faqParams = [
        'date' => $todayLabel, 'gregorian' => $todayGregorian, 'year' => $today['year'],
        'start' => $longDate($yearStart), 'end' => $longDate($yearEnd),
        'ramadan_year' => $nextRamadan['year'] ?? $today['year'] + 1,
        'ramadan_date' => $nextRamadan ? $longDate($nextRamadan['date']) : '',
    ];
    $faqs = collect(__('hijri_guide.faq'))
        ->reject(fn ($faq) => !$nextRamadan && str_contains($faq['a'], ':ramadan_date'))
        ->map(fn ($faq) => [__($faq['q'], $faqParams), __($faq['a'], $faqParams)])->values()->all();
@endphp
@push('structured-data')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($faq) => ['@type' => 'Question', 'name' => $faq[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]]], $faqs),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@include('hijri_pages._breadcrumbs', ['trail' => [[__('hijri_pages.hub'), null]]])
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">{{ __('hijri_pages.hub') }}</span>
            <h1>{{ __('hijri_pages.today_label') }}</h1>
            <p class="hero-copy">{{ __('hijri_pages.date_note') }}</p>
        </div>
        <div class="next-card">
            <span data-hc-hero-gregorian>{{ $todayGregorian }}</span>
            <strong data-hc-hero-hijri>{{ $todayLabel }}</strong>
            <div class="next-time"><span>{{ __('hijri_pages.today') }}</span><b dir="ltr" data-hc-hero-numeric>{{ $today['day'] }}/{{ $today['month'] }}/{{ $today['year'] }}</b></div>
        </div>
    </div>
</section>

@include('hijri_pages._calendar')

<style>
    .hg-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
    .hg-card { padding: 22px 24px; }
    .hg-card h3 { margin: 0 0 10px; font-size: 1.15rem; line-height: 1.3; }
    .hg-card p { margin: 0 0 10px; color: var(--muted); line-height: 1.65; }
    .hg-card p:last-child { margin-bottom: 0; }
    .hg-months { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 16px; margin: 4px 0 12px; padding: 0; list-style: none; counter-reset: hg; }
    .hg-months li { counter-increment: hg; font-size: .92rem; }
    .hg-months li::before { content: counter(hg) ". "; color: var(--muted); font-weight: 700; }
    .hg-months a { color: var(--green-700); font-weight: 700; }
    @media (max-width: 760px) { .hg-grid { grid-template-columns: 1fr; } .hg-card { padding: 16px; } }
</style>
<section class="section" style="padding-top: 0">
    <div class="container">
        <h2 class="section-title">{{ __('hijri_guide.heading') }}</h2>
        <div class="hg-grid">
            @foreach(__('hijri_guide.sections') as $part)
                <article class="surface hg-card">
                    <h3>{{ $part['h'] }}</h3>
                    @if(!empty($part['months']))
                        <ol class="hg-months">
                            @foreach(__('hijri_pages.months') as $number => $monthName)
                                <li><a href="{{ $pages::url($locale, $today['year'], $number) }}">{{ $monthName }}</a></li>
                            @endforeach
                        </ol>
                    @endif
                    @foreach($part['p'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                </article>
            @endforeach
        </div>
        <h2 class="section-title" style="margin-top: 36px">{{ __('hijri_pages.faq_heading') }}</h2>
        <div class="faq-list">
            @foreach($faqs as [$question, $answer])
                <details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
            @endforeach
        </div>
    </div>
</section>

<section class="section" style="padding-top: 0">
    <div class="container">
        <h2 class="section-title">{{ __('hijri_pages.years_heading') }}</h2>
        <div class="city-grid">
            @foreach($years as $year)
                <a class="city-card" href="{{ $pages::url($locale, $year) }}"><strong>{{ __('hijri_pages.year_link', ['year' => $year]) }}</strong><span>›</span></a>
            @endforeach
        </div>
        <h2 class="section-title" style="margin-top: 36px">{{ __('hijri_pages.gregorian_years_heading') }}</h2>
        <div class="city-grid">
            @foreach($gregorianYears as $year)
                <a class="city-card" href="{{ $pages::url($locale, $year) }}"><strong>{{ __('hijri_pages.gregorian_year_link', ['year' => $year]) }}</strong><span>›</span></a>
            @endforeach
        </div>
    </div>
</section>
@include('hijri_pages._app', ['medium' => 'hijri_today'])
@endsection
