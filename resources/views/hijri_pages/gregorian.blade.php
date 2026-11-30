@extends('prayer_pages.layout')
@section('title', __('hijri_pages.gregorian_title', ['year' => $year]))
@section('description', __('hijri_pages.gregorian_description', ['year' => $year]))
@section('content')
@include('hijri_pages._breadcrumbs', ['trail' => [[__('hijri_pages.hub'), $hubUrl], [__('hijri_pages.gregorian_heading', ['year' => $year]), null]]])
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">{{ __('hijri_pages.hub') }}</span>
            <h1>{{ __('hijri_pages.gregorian_heading', ['year' => $year]) }}</h1>
            <p class="hero-copy">{{ __('hijri_pages.gregorian_intro', ['year' => $year]) }}</p>
        </div>
        @php $ramadan = collect($events)->firstWhere('key', 'ramadan'); $eid = collect($events)->firstWhere('key', 'eid_al_adha'); @endphp
        @if($ramadan)
        <div class="next-card">
            <span>{{ __('hijri_pages.events.ramadan') }}</span>
            <strong>{{ $ramadan['date']->locale($locale)->isoFormat('D MMMM YYYY') }}</strong>
            @if($eid)<div class="next-time"><span>{{ __('hijri_pages.events.eid_al_adha') }}</span><b>{{ $eid['date']->locale($locale)->isoFormat('D MMM') }}</b></div>@endif
        </div>
        @endif
    </div>
</section>
<section class="section">
    <div class="container">
        @include('hijri_pages._events', ['events' => $events])
        <p class="section-intro" style="margin-top: 16px">{{ __('hijri_pages.date_note') }}</p>
    </div>
</section>
@include('hijri_pages._app', ['medium' => 'hijri_gregorian'])
@endsection
