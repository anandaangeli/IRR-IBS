<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Disk Filesystem Bawaan
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan disk filesystem bawaan yang dipakai
    | framework. Disk "local" maupun berbagai disk berbasis cloud tersedia
    | bagi aplikasi untuk menyimpan file.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Daftar Disk Filesystem
    |--------------------------------------------------------------------------
    |
    | Di bawah ini Anda dapat mengatur disk filesystem sebanyak yang
    | dibutuhkan, termasuk beberapa disk dengan driver yang sama. Contoh untuk
    | sebagian besar driver yang didukung disediakan sebagai acuan.
    |
    | Driver yang didukung: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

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

    ],

    /*
    |--------------------------------------------------------------------------
    | Tautan Simbolis (Symbolic Link)
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat mengatur tautan simbolis yang dibuat saat perintah
    | Artisan `storage:link` dijalankan. Kunci array adalah lokasi tautan dan
    | nilainya adalah folder tujuannya.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
