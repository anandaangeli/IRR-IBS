<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nama Aplikasi
    |--------------------------------------------------------------------------
    |
    | Nilai ini adalah nama aplikasi Anda, yang dipakai saat framework perlu
    | menampilkan nama aplikasi di notifikasi atau elemen antarmuka lainnya.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Lingkungan Aplikasi
    |--------------------------------------------------------------------------
    |
    | Nilai ini menentukan "lingkungan" tempat aplikasi sedang berjalan. Ini
    | bisa memengaruhi cara Anda mengatur berbagai layanan yang dipakai
    | aplikasi. Atur di file ".env".
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Mode Debug Aplikasi
    |--------------------------------------------------------------------------
    |
    | Saat mode debug aktif, pesan galat rinci beserta stack trace ditampilkan
    | pada setiap galat yang terjadi di aplikasi. Jika dimatikan, hanya
    | halaman galat umum yang sederhana yang ditampilkan.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | URL Aplikasi
    |--------------------------------------------------------------------------
    |
    | URL ini dipakai konsol untuk membuat URL dengan benar saat memakai
    | perintah Artisan. Isi dengan alamat dasar aplikasi agar tersedia di
    | dalam perintah Artisan.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Zona Waktu Aplikasi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan zona waktu bawaan aplikasi, yang dipakai
    | oleh fungsi tanggal dan waktu PHP. Zona waktu bawaan Laravel adalah
    | "UTC" karena cocok untuk sebagian besar kebutuhan.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Bahasa (Locale) Aplikasi
    |--------------------------------------------------------------------------
    |
    | Locale aplikasi menentukan bahasa bawaan yang dipakai oleh metode
    | terjemahan / lokalisasi Laravel. Opsi ini bisa diisi locale apa pun yang
    | teks terjemahannya Anda sediakan.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Kunci Enkripsi
    |--------------------------------------------------------------------------
    |
    | Kunci ini dipakai layanan enkripsi Laravel dan harus diisi string acak
    | sepanjang 32 karakter agar semua nilai terenkripsi aman. Lakukan ini
    | sebelum aplikasi dipasang di server.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Driver Mode Pemeliharaan
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan driver yang dipakai untuk membaca dan mengelola
    | status "mode pemeliharaan" Laravel. Driver "cache" memungkinkan mode
    | pemeliharaan dikendalikan di banyak mesin sekaligus.
    |
    | Driver yang didukung: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
