<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    */

    'disks' => [

        // ==========================================
        // PENYIMPANAN LOKAL PRIVAT
        // ==========================================

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // ==========================================
        // PENYIMPANAN LOKAL PUBLIK
        // ==========================================

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // ==========================================
        // AWS S3
        // ==========================================

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        // ==========================================
        // BACKBLAZE B2 - FOTO ANGGOTA PENDAMPING
        // ==========================================

        'b2_photos' => [
            'driver' => 's3',
            'key' => env('B2_PHOTOS_KEY_ID'),
            'secret' => env('B2_PHOTOS_APPLICATION_KEY'),
            'region' => env('B2_PHOTOS_REGION', 'us-east-005'),
            'bucket' => env('B2_PHOTOS_BUCKET', 'campuscare-photos'),
            'endpoint' => env(
                'B2_PHOTOS_ENDPOINT',
                'https://s3.us-east-005.backblazeb2.com'
            ),
            'use_path_style_endpoint' => true,
            'visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

        // ==========================================
        // BACKBLAZE B2 - BUKTI PENGADUAN
        // ==========================================

        'b2_evidence' => [
            'driver' => 's3',
            'key' => env('B2_EVIDENCE_KEY_ID'),
            'secret' => env('B2_EVIDENCE_APPLICATION_KEY'),
            'region' => env('B2_EVIDENCE_REGION', 'us-east-005'),
            'bucket' => env('B2_EVIDENCE_BUCKET', 'campuscare-evidence'),
            'endpoint' => env(
                'B2_EVIDENCE_ENDPOINT',
                'https://s3.us-east-005.backblazeb2.com'
            ),
            'use_path_style_endpoint' => true,
            'visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
