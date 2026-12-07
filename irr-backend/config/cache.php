<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan Cache Bawaan
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan penyimpanan cache bawaan yang dipakai framework.
    | Koneksi ini dipakai jika tidak ada koneksi lain yang disebutkan secara
    | khusus saat menjalankan operasi cache di aplikasi.
    |
    */

    'default' => env('CACHE_STORE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Daftar Penyimpanan Cache
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat mendefinisikan semua "store" cache aplikasi beserta
    | driver-nya. Anda juga bisa membuat beberapa store dengan driver yang
    | sama untuk mengelompokkan jenis data yang disimpan di cache.
    |
    | Driver yang didukung: "array", "database", "file", "memcached", "redis",
    | "dynamodb", "octane", "null"
    |
    */

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],

        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
            'sasl' => [
                env('MEMCACHED_USERNAME'),
                env('MEMCACHED_PASSWORD'),
            ],
            'options' => [
                // Memcached::OPT_CONNECT_TIMEOUT => 2000,
            ],
            'servers' => [
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                    'port' => env('MEMCACHED_PORT', 11211),
                    'weight' => 100,
                ],
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
        ],

        'dynamodb' => [
            'driver' => 'dynamodb',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
            'endpoint' => env('DYNAMODB_ENDPOINT'),
        ],

        'octane' => [
            'driver' => 'octane',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Awalan Kunci Cache
    |--------------------------------------------------------------------------
    |
    | Saat memakai penyimpanan cache APC, database, memcached, Redis, atau
    | DynamoDB, bisa jadi ada aplikasi lain yang memakai cache yang sama.
    | Karena itu, Anda dapat memberi awalan pada setiap kunci cache agar tidak
    | bertabrakan.
    |
    */

    'prefix' => env('CACHE_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_cache_'),

];
