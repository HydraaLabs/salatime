<?php

/*
| App usage statistics shown in the administration ("usage-stats").
| The figures are read from the Google Analytics property that already receives
| the app's screen views (Firebase Analytics); nothing is collected here.
| Setup: docs/usage-stats.md.
*/
return [
    'property_id' => env('GA4_PROPERTY_ID'),

    // Absolute path, outside public/, of a service account key limited to
    // read-only access ("Viewer") on this Analytics property.
    'credentials_path' => env('GA4_CREDENTIALS_PATH'),

    'cache_seconds' => 1800,

    // Selectable periods, in full days ending yesterday.
    'periods' => [7, 28, 90],

    // Card => app screens that count as one use of the feature. Names come from
    // lib/service/analytics/screen_catalog.dart in the app; list screens that
    // merely lead to a feature are left out so a visit is not counted twice.
    'groups' => [
        'quran' => ['quran_reader', 'offline_quran_reader'],
        'audio' => ['audio_player'],
        'dua' => ['dua_detail', 'local_dua_detail'],
        'dhikr' => ['dhikr_counter', 'local_dhikr_counter', 'athkar_category'],
        'hadith' => ['hadith_detail'],
        'mosques' => ['mosques'],
        'qibla' => ['qibla'],
        'names' => ['names_of_allah'],
        'zakat' => ['zakat_calculator'],
        'calendar' => ['islamic_calendar'],
        'prayer_month' => ['prayer_month'],
        'wallpapers' => ['wallpaper_detail'],
    ],

    // Fixed action events of the app (never their content).
    'actions' => [
        'surah_search', 'reciter_search', 'account_sign_up', 'account_sign_in',
        'cloud_sync', 'setup_completed',
    ],
];
