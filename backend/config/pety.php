<?php

/*
| Settings that belong to the platform itself.
*/
return [
    // Country code added to local numbers such as 0944 123 456.
    'phone_code' => env('PETY_PHONE_CODE', '963'),

    // Address of the Nuxt app. QR codes and links in messages point here.
    'web_url' => rtrim((string) env('PETY_WEB_URL', 'http://localhost:3000'), '/'),

    // Where browsers and phones reach the live server (php artisan reverb:start). An empty host means the address
    // of the site itself, with a proxy passing /app to the live server.
    'live' => [
        'host' => env('LIVE_HOST') ?: null,
        'port' => env('LIVE_PORT') ? (int) env('LIVE_PORT') : null,
        'secure' => env('LIVE_SECURE') === '' ? null : env('LIVE_SECURE'),
    ],
];
