<?php

// Public Hijri calendar pages. Dates use ICU's Umm al-Qura calendar
// (identical on the OVH host and locally, checked for 1440-1460 AH).
return [
    'first_year' => 1446,
    'last_year' => 1451,
    'first_gregorian_year' => 2025,
    'last_gregorian_year' => 2030,

    'slugs' => [
        'en' => 'en/hijri-calendar',
        'ar' => 'ar/hijri-calendar',
        'bn' => 'bn/hijri-calendar',
        'hi' => 'hi/hijri-calendar',
        'es' => 'es/calendario-hijri',
        'fr' => 'fr/calendrier-hijri',
    ],

    'months' => [
        1 => 'muharram', 2 => 'safar', 3 => 'rabi-al-awwal', 4 => 'rabi-al-thani',
        5 => 'jumada-al-ula', 6 => 'jumada-al-akhirah', 7 => 'rajab', 8 => 'shaban',
        9 => 'ramadan', 10 => 'shawwal', 11 => 'dhu-al-qadah', 12 => 'dhu-al-hijjah',
    ],

    // Usual shift, in days, between the local start of the month and Umm al-Qura.
    // Countries that wait for a local sighting of the crescent usually start a
    // day later. Unlisted countries follow Umm al-Qura. Visitors can adjust it.
    'country_offsets' => [
        'MA' => -1, 'MR' => -1, 'PK' => -1, 'IN' => -1, 'BD' => -1, 'LK' => -1,
        'NP' => -1, 'IR' => -1, 'OM' => -1, 'MY' => -1, 'BN' => -1, 'SG' => -1,
    ],

    // Old time zone names some browsers still report.
    'timezone_aliases' => [
        'Asia/Calcutta' => 'IN', 'Asia/Katmandu' => 'NP', 'Asia/Dacca' => 'BD',
        'Asia/Saigon' => 'VN', 'Asia/Rangoon' => 'MM', 'Europe/Kiev' => 'UA',
        'Africa/Asmera' => 'ER', 'America/Buenos_Aires' => 'AR', 'Asia/Istanbul' => 'TR',
        'Atlantic/Faeroe' => 'FO', 'Pacific/Truk' => 'FM', 'Pacific/Ponape' => 'FM',
    ],

    // [month, day] in the Hijri calendar.
    'events' => [
        'new_year' => [1, 1],
        'ashura' => [1, 10],
        'mawlid' => [3, 12],
        'isra_miraj' => [7, 27],
        'mid_shaban' => [8, 15],
        'ramadan' => [9, 1],
        'laylat_al_qadr' => [9, 27],
        'eid_al_fitr' => [10, 1],
        'arafah' => [12, 9],
        'eid_al_adha' => [12, 10],
    ],
];
