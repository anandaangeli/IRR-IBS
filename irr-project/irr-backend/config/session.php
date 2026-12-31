<?php

use Illuminate\Support\Str;

return [

    // Penyimpanan sesi

    'driver' => env('SESSION_DRIVER', 'database'),

    // Lama sesi (menit)

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    // Enkripsi sesi

    'encrypt' => env('SESSION_ENCRYPT', false),

    // Lokasi file sesi

    'files' => storage_path('framework/sessions'),

    // Koneksi database sesi

    'connection' => env('SESSION_CONNECTION'),

    // Tabel sesi

    'table' => env('SESSION_TABLE', 'sessions'),

    // Store cache sesi

    'store' => env('SESSION_STORE'),

    // Peluang pembersihan sesi lama

    'lottery' => [2, 100],

    // Nama cookie

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_session'
    ),

    // Path cookie

    'path' => env('SESSION_PATH', '/'),

    // Domain cookie

    'domain' => env('SESSION_DOMAIN'),

    // Cookie hanya lewat HTTPS

    'secure' => env('SESSION_SECURE_COOKIE'),

    // Cookie tidak bisa dibaca JavaScript

    'http_only' => env('SESSION_HTTP_ONLY', true),

    // Aturan same-site

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    // Cookie terpartisi

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
