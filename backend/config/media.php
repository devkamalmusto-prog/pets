<?php

/*
| Photos and attachments. The database keeps relative paths only, so moving to external
| storage is: set MEDIA_STORE=s3, then run `php artisan media:transfer local s3`.
*/
$store = env('MEDIA_STORE', 'local');

return [
    'disks' => [
        'public' => "media-{$store}",
        'private' => "media-private-{$store}",
    ],
    'signed_url_minutes' => 20,
    'max_upload_kb' => 10240,
    'max_edge' => 5000,
    'webp_quality' => 78,
];
