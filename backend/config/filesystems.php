<?php

return [

    'default' => env('FILESYSTEM_DISK', 'media-private-local'),

    /*
    | Two kinds of media, each on the server's own disk or on S3-compatible storage.
    | MEDIA_STORE in .env picks the pair in use, see config/media.php.
    */

    'disks' => [

        'media-local' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('MEDIA_URL') ?: rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => true,
        ],

        'media-private-local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/files',
            'serve' => true,
            'throw' => true,
        ],

        // Laravel adds this disk by itself and would serve it at /storage, over the public files.
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false],

        'media-s3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('MEDIA_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'visibility' => 'public',
            'throw' => true,
        ],

        'media-private-s3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_PRIVATE_BUCKET', env('AWS_BUCKET')),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => true,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
