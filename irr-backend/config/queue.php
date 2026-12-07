<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nama Koneksi Antrean Bawaan
    |--------------------------------------------------------------------------
    |
    | Antrean (queue) Laravel mendukung berbagai backend lewat satu API yang
    | seragam, sehingga setiap backend bisa diakses dengan sintaks yang sama.
    | Koneksi antrean bawaan didefinisikan di bawah.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Koneksi Antrean
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat mengatur opsi koneksi untuk setiap backend antrean
    | yang dipakai aplikasi. Tersedia contoh konfigurasi untuk setiap backend
    | yang didukung Laravel. Anda juga bebas menambah yang lain.
    |
    | Driver: "sync", "database", "beanstalkd", "sqs", "redis", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_QUEUE_CONNECTION'),
            'table' => env('DB_QUEUE_TABLE', 'jobs'),
            'queue' => env('DB_QUEUE', 'default'),
            'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
            'queue' => env('BEANSTALKD_QUEUE', 'default'),
            'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
            'after_commit' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Pengelompokan Job (Job Batching)
    |--------------------------------------------------------------------------
    |
    | Opsi berikut mengatur database dan tabel penyimpan informasi kelompok
    | job. Nilainya bisa diganti ke koneksi database dan tabel mana pun yang
    | sudah didefinisikan aplikasi.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Job Antrean yang Gagal
    |--------------------------------------------------------------------------
    |
    | Opsi ini mengatur pencatatan job antrean yang gagal, sehingga Anda bisa
    | menentukan cara dan tempat penyimpanannya. Laravel mendukung penyimpanan
    | job gagal di file sederhana atau di database.
    |
    | Driver yang didukung: "database-uuids", "dynamodb", "file", "null"
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'failed_jobs',
    ],

];
