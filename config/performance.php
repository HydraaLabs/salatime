<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application response caches
    |--------------------------------------------------------------------------
    |
    | These caches work with every Laravel cache store, including the current
    | file store and Memcached when it is enabled later on the server.
    |
    */
    'public_api_cache_ttl' => (int) env('PUBLIC_API_CACHE_TTL', 86400),
    /*
    | Rendered public HTML pages (landing, blog, legal, prayer and Hijri pages).
    | `html_cache_ttl` is the longest a page may be kept (48 h). Each controller
    | sets a shorter `s-maxage` when the page shows date-dependent content, such as
    | today's prayer times: the cache never outlives that value.
    */
    'html_cache_enabled' => (bool) env('HTML_CACHE_ENABLED', true),
    'html_cache_ttl' => (int) env('HTML_CACHE_TTL', 172800),
    'html_cache_browser_ttl' => (int) env('HTML_CACHE_BROWSER_TTL', 600),
    'html_cache_store' => env('HTML_CACHE_STORE'),
    'settings_cache_ttl' => (int) env('SETTINGS_CACHE_TTL', 600),
];
