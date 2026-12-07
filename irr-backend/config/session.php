<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Driver Sesi Bawaan
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan driver sesi bawaan untuk request yang masuk. Laravel
    | mendukung berbagai cara penyimpanan data sesi. Penyimpanan di database
    | adalah pilihan bawaan yang baik.
    |
    | Didukung: "file", "cookie", "database", "apc", "memcached", "redis",
    | "dynamodb", "array"
    |
    */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku Sesi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan berapa menit sesi boleh diam (tanpa
    | aktivitas) sebelum kedaluwarsa. Jika ingin sesi langsung berakhir saat
    | browser ditutup, atur lewat opsi expire_on_close.
    |
    */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
    |--------------------------------------------------------------------------
    | Enkripsi Sesi
    |--------------------------------------------------------------------------
    |
    | Opsi ini membuat semua data sesi dienkripsi sebelum disimpan. Seluruh
    | enkripsi dilakukan otomatis oleh Laravel dan sesi tetap bisa dipakai
    | seperti biasa.
    |
    */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
    |--------------------------------------------------------------------------
    | Lokasi File Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai driver sesi "file", file sesi disimpan di disk. Lokasi
    | bawaannya didefinisikan di sini, tetapi Anda bebas memakai lokasi lain.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Koneksi Database untuk Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai driver sesi "database" atau "redis", Anda dapat menentukan
    | koneksi yang dipakai untuk mengelola sesi. Nilainya harus sesuai dengan
    | salah satu koneksi di konfigurasi database.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Tabel Database untuk Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai driver sesi "database", Anda dapat menentukan tabel
    | penyimpan sesi. Nilai bawaan yang wajar sudah disediakan, tetapi boleh
    | diganti ke tabel lain.
    |
    */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan Cache untuk Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai backend sesi berbasis cache, Anda dapat menentukan store
    | cache yang menyimpan data sesi antar-request. Nilainya harus sama dengan
    | salah satu store cache yang didefinisikan.
    |
    | Berlaku untuk: "apc", "dynamodb", "memcached", "redis"
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Undian Pembersihan Sesi
    |--------------------------------------------------------------------------
    |
    | Beberapa driver sesi harus membersihkan sendiri sesi lama dari tempat
    | penyimpanannya. Ini adalah peluang pembersihan terjadi pada suatu
    | request. Bawaannya 2 dari 100.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Nama Cookie Sesi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat mengganti nama cookie sesi yang dibuat framework.
    | Umumnya nilai ini tidak perlu diubah karena tidak menambah keamanan
    | secara berarti.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Path Cookie Sesi
    |--------------------------------------------------------------------------
    |
    | Path cookie sesi menentukan path tempat cookie dianggap tersedia.
    | Umumnya berupa path utama aplikasi, tetapi boleh diubah bila perlu.
    |
    */

    'path' => env('SESSION_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Domain Cookie Sesi
    |--------------------------------------------------------------------------
    |
    | Nilai ini menentukan domain dan subdomain yang dapat mengakses cookie
    | sesi. Bawaannya, cookie tersedia untuk domain utama dan semua subdomain.
    | Umumnya tidak perlu diubah.
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Cookie Khusus HTTPS
    |--------------------------------------------------------------------------
    |
    | Jika bernilai true, cookie sesi hanya dikirim kembali ke server bila
    | browser memakai koneksi HTTPS. Ini mencegah cookie terkirim saat tidak
    | bisa dilakukan secara aman.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | Akses Hanya lewat HTTP
    |--------------------------------------------------------------------------
    |
    | Jika bernilai true, JavaScript tidak bisa membaca isi cookie dan cookie
    | hanya dapat diakses lewat protokol HTTP. Sebaiknya opsi ini jangan
    | dimatikan.
    |
    */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Cookie Same-Site
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan perilaku cookie saat terjadi request lintas situs,
    | dan bisa dipakai untuk mengurangi serangan CSRF. Bawaannya bernilai
    | "lax" agar request lintas situs yang aman tetap diizinkan.
    |
    | Lihat:
    | https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
    |
    | Didukung: "lax", "strict", "none", null
    |
    */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
    |--------------------------------------------------------------------------
    | Cookie Terpartisi
    |--------------------------------------------------------------------------
    |
    | Jika bernilai true, cookie diikat ke situs tingkat atas untuk konteks
    | lintas situs. Cookie terpartisi diterima browser bila ditandai "secure"
    | dan atribut Same-Site bernilai "none".
    |
    */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
