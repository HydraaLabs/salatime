{{-- Liens utiles : les autres projets islamiques, en bas de toutes les pages. --}}
<nav aria-label="{{ __('useful_links.title') }}" style="display:flex;flex-wrap:wrap;align-items:baseline;justify-content:{{ $sourceLinksAlign ?? 'center' }};gap:8px 20px;margin-top:16px;font-size:0.875rem;line-height:1.6;">
    <strong style="font-weight:600;">{{ __('useful_links.title') }}</strong>
    @foreach ([
        'HadithShare' => 'https://hadithshare.com',
        'HadithHub' => 'https://hadithub.com',
        'NoorQuran' => 'https://noorquran.org',
        'MP3 Coran' => 'https://mp3coran.com',
        'The Signs' => 'https://www.thesigns.co',
        'NoorQuran · YouTube' => 'https://www.youtube.com/@NoorQuran-org',
    ] as $name => $href)
        <a href="{{ $href }}" target="_blank" rel="noopener" dir="ltr" style="color:inherit;text-decoration:underline;text-underline-offset:4px;">{{ $name }}</a>
    @endforeach
</nav>
