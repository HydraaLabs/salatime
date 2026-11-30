@php $homeUrl = $locale === 'en' ? config('seo.site_url').'/' : config('seo.site_url').'/?lang='.$locale; @endphp
<div class="container breadcrumbs" aria-label="{{ __('prayer_pages.breadcrumb') }}">
    <a href="{{ $homeUrl }}">{{ __('prayer_pages.home') }}</a><span>›</span>
    @foreach($trail as $i => [$name, $href])
        @if($href)<a href="{{ $href }}">{{ $name }}</a><span>›</span>@else<span>{{ $name }}</span>@endif
    @endforeach
</div>
@push('structured-data')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
    'itemListElement' => collect(array_merge([[__('prayer_pages.home'), $homeUrl]], $trail))->values()->map(fn ($item, $i) => array_filter([
        '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1] ?: $canonical,
    ]))->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
