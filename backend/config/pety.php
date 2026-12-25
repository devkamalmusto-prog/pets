<?php

/*
| Settings that belong to the platform itself.
*/
return [
    // Country code added to local numbers such as 0944 123 456.
    'phone_code' => env('PETY_PHONE_CODE', '963'),

    // Address of the Nuxt app. QR codes and links in messages point here.
    'web_url' => rtrim((string) env('PETY_WEB_URL', 'http://localhost:3000'), '/'),
];
