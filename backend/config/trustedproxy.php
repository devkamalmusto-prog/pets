<?php

/*
| Servers whose X-Forwarded-For header is believed: the Nuxt server and the load balancer.
*/

return [
    'proxies' => array_filter(explode(',', (string) env('TRUSTED_PROXIES', ''))),
];
