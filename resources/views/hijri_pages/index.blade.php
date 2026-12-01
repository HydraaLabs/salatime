@extends('prayer_pages.layout')
@section('title', __('hijri_pages.hub_title', ['date' => $todayLabel, 'year' => $today['year']]))
@section('description', __('hijri_pages.hub_description', ['date' => $todayLabel, 'gregorian' => $todayGregorian, 'year' => $today['year']]))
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
