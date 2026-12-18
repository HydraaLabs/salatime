{{--
    JSON-LD for simple pages: a WebPage (or subtype) with its breadcrumb.
    Expects: $schemaType, $schemaName, $schemaDescription, $schemaUrl, $schemaLanguage
    and optionally $schemaParent (name + url of the parent page) and $schemaItems (list of url => name).
--}}
@php
    $schemaSite = config('seo.site_url');
    $schemaCrumbs = [['name' => config('seo.site_name'), 'url' => $schemaSite.'/']];
    if (! empty($schemaParent)) {
        $schemaCrumbs[] = $schemaParent;
    }
    $schemaCrumbs[] = ['name' => $schemaName, 'url' => $schemaUrl];
    $schemaPage = [
        '@type' => $schemaType,
        '@id' => $schemaUrl.'#webpage',
        'url' => $schemaUrl,
        'name' => $schemaName,
        'description' => $schemaDescription,
        'inLanguage' => $schemaLanguage,
        'isPartOf' => ['@id' => $schemaSite.'/#website'],
        'publisher' => ['@id' => $schemaSite.'/#organization'],
        'breadcrumb' => ['@id' => $schemaUrl.'#breadcrumb'],
    ];
    if (! empty($schemaItems)) {
        $position = 0;
        $schemaPage['mainEntity'] = [
            '@type' => 'ItemList',
            'itemListElement' => collect($schemaItems)->map(fn ($name, $url) => [
                '@type' => 'ListItem',
                'position' => ++$position,
                'url' => $url,
                'name' => $name,
            ])->values()->all(),
        ];
    }
    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $schemaPage,
            [
                '@type' => 'BreadcrumbList',
                '@id' => $schemaUrl.'#breadcrumb',
                'itemListElement' => collect($schemaCrumbs)->values()->map(fn ($crumb, $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ])->all(),
            ],
            [
                '@type' => 'Organization',
                '@id' => $schemaSite.'/#organization',
                'name' => config('seo.site_name'),
                'url' => $schemaSite.'/',
                'logo' => asset('assets/img/logo.png'),
            ],
            [
                '@type' => 'WebSite',
                '@id' => $schemaSite.'/#website',
                'url' => $schemaSite.'/',
                'name' => config('seo.site_name'),
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
