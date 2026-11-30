@extends('prayer_pages.layout')
@php
    $g1 = $months[0]['start']->year; $g2 = $months[11]['end']->year;
    $first = $months[0]['start']->locale($locale)->isoFormat('D MMMM YYYY');
    $last = $months[11]['end']->locale($locale)->isoFormat('D MMMM YYYY');
@endphp
@section('title', __('hijri_pages.year_title', ['year' => $year, 'g1' => $g1, 'g2' => $g2]))
@section('description', __('hijri_pages.year_description', ['year' => $year, 'g1' => $g1, 'g2' => $g2]))
@section('content')
@include('hijri_pages._breadcrumbs', ['trail' => [[__('hijri_pages.hub'), $hubUrl], [__('hijri_pages.year_link', ['year' => $year]), null]]])
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">{{ __('hijri_pages.hub') }}</span>
            <h1>{{ __('hijri_pages.year_heading', ['year' => $year]) }}</h1>
            <p class="hero-copy">{{ __('hijri_pages.year_intro', ['year' => $year, 'start' => $first, 'end' => $last]) }}</p>
        </div>
        <div class="next-card">
            <span>{{ __('hijri_pages.events.ramadan') }}</span>
            <strong>{{ $months[8]['start']->locale($locale)->isoFormat('D MMMM YYYY') }}</strong>
            <div class="next-time"><span>{{ __('hijri_pages.events.eid_al_fitr') }}</span><b>{{ $months[9]['start']->locale($locale)->isoFormat('D MMM') }}</b></div>
        </div>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="surface table-wrap is-compact">
            <table>
                <thead><tr><th>{{ __('hijri_pages.month_col') }}</th><th>{{ __('hijri_pages.starts_col') }}</th><th>{{ __('hijri_pages.ends_col') }}</th><th>{{ __('hijri_pages.days_col') }}</th></tr></thead>
                <tbody>
                @foreach($months as $row)
                    <tr>
                        <td><a href="{{ $pages::url($locale, $year, $row['month']) }}"><strong>{{ $row['month'] }}. {{ __('hijri_pages.months.'.$row['month']) }}</strong></a></td>
                        <td>{{ $row['start']->locale($locale)->isoFormat('ddd D MMMM YYYY') }}</td>
                        <td>{{ $row['end']->locale($locale)->isoFormat('ddd D MMMM YYYY') }}</td>
                        <td>{{ $row['days'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
<section class="section" style="padding-top: 0">
    <div class="container">
        <h2 class="section-title">{{ __('hijri_pages.holidays_heading', ['year' => $year]) }}</h2>
        @include('hijri_pages._events', ['events' => $events])
        <p class="section-intro" style="margin-top: 16px">{{ __('hijri_pages.date_note') }}</p>
    </div>
</section>
@include('hijri_pages._app', ['medium' => 'hijri_year'])
@endsection
