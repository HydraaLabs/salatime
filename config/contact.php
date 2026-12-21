<?php

// Public contact page. English lives at /contact, the other languages at /{locale}/{slug}.
return [
    // Where contact form messages are delivered.
    'recipient' => env('CONTACT_EMAIL', 'contact@salatime.net'),

    'slugs' => [
        'en' => 'contact',
        'fr' => 'fr/contact',
        'ar' => 'ar/contact',
        'es' => 'es/contacto',
        'bn' => 'bn/contact',
        'hi' => 'hi/contact',
    ],

    // Anti-spam: the form must be at least this old (seconds) and at most this old when posted.
    'min_seconds' => 3,
    'max_seconds' => 604800,
    // Messages accepted per visitor IP per hour.
    'per_hour' => 5,
    // Messages with more links than this are refused.
    'max_links' => 2,
    // SMTP delivery attempts (the mail provider sometimes drops the shared hosting's connection).
    'mail_attempts' => 3,
    'mail_retry_ms' => 1500,

    // Cloudflare Turnstile, active only when both keys are set in .env.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET'),
        // Hostnames the widget may be solved on (checked against siteverify's answer).
        'hostnames' => array_values(array_filter(array_map('trim', explode(',', (string) env('TURNSTILE_HOSTNAMES', 'salatime.net,www.salatime.net'))))),
    ],
];
