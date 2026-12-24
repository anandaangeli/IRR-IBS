<?php

return [

    // Nama aplikasi

    'name' => env('APP_NAME', 'Laravel'),

    // Lingkungan: local, production, dll.

    'env' => env('APP_ENV', 'production'),

    // Tampilkan detail error, matikan di production

    'debug' => (bool) env('APP_DEBUG', false),

    // Alamat dasar aplikasi

    'url' => env('APP_URL', 'http://localhost'),

    // Zona waktu

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    // Bahasa bawaan

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    // Kunci enkripsi

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    // Mode pemeliharaan

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
