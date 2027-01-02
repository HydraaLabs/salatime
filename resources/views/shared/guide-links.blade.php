{{-- Blog guides at the end of the prayer times and Hijri pages. --}}
@php $guideLinks = \App\Support\GuideLinks::forPage($locale, request()->path(), 4); @endphp
@if($guideLinks)
<section class="section" data-guide-links>
    <div class="container">
        <div class="section-head"><h2><a href="{{ \App\Http\Controllers\Quran\Blog\BlogPublicController::url($locale) }}">{{ config("blog.ui.$locale.hero_title") }}</a></h2></div>
        <div class="city-grid">
            @foreach($guideLinks as $guide)
            <a class="city-card" href="{{ $guide['url'] }}"><strong>{{ $guide['title'] }}</strong></a>
            @endforeach
        </div>
    </div>
</section>
@endif
