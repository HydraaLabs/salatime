@extends('prayer_pages.layout')
@php
    $name = __('hijri_pages.months.'.$month);
    $startText = $start->locale($locale)->isoFormat('D MMMM YYYY');
    $endText = $end->locale($locale)->isoFormat('D MMMM YYYY');
    $params = ['month' => $name, 'year' => $year, 'start' => $startText, 'end' => $endText, 'days' => count($days)];
    $faqs = [
        [__('hijri_pages.faq_start_q', $params), __('hijri_pages.faq_start_a', $params)],
        [__('hijri_pages.faq_length_q', $params), __('hijri_pages.faq_length_a', $params)],
    ];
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
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">{{ __('hijri_pages.hub') }}</span>
            <h1>{{ __('hijri_pages.month_heading', $params) }}</h1>
            <p class="hero-copy">{{ __('hijri_pages.month_intro', $params) }}</p>
        </div>
        <div class="next-card">
            <span>{{ __('hijri_pages.starts_col') }}</span>
            <strong>{{ $startText }}</strong>
            <div class="next-time"><span>{{ __('hijri_pages.days_col') }}</span><b>{{ count($days) }}</b></div>
        </div>
    </div>
</section>
@if($events)
<section class="section" style="padding-bottom: 0">
    <div class="container">
        <h2 class="section-title">{{ __('hijri_pages.month_events') }}</h2>
        @include('hijri_pages._events', ['events' => $events])
    </div>
</section>
@endif
<section class="section">
    <div class="container">
        <h2 class="section-title">{{ __('hijri_pages.day_table') }}</h2>
        <div class="surface table-wrap is-compact">
            <table>
                <thead><tr><th>{{ __('hijri_pages.months.'.$month) }} {{ $year }}</th><th>{{ __('hijri_pages.gregorian_col') }}</th></tr></thead>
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
        <div class="city-grid" style="margin-top: 20px">
            @if($previousUrl)<a class="city-card" href="{{ $previousUrl }}"><strong>‹ {{ $previousName }}</strong><span>{{ __('hijri_pages.previous_month') }}</span></a>@endif
            @if($nextUrl)<a class="city-card" href="{{ $nextUrl }}"><strong>{{ $nextName }} ›</strong><span>{{ __('hijri_pages.next_month') }}</span></a>@endif
        </div>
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
        <p class="section-intro" style="margin-top: 16px">{{ __('hijri_pages.date_note') }}</p>
    </div>
</section>
@include('hijri_pages._app', ['medium' => 'hijri_month'])
@endsection
