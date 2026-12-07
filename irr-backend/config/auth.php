<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Bawaan Autentikasi
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan "guard" autentikasi dan "broker" reset kata sandi
    | bawaan aplikasi. Anda boleh mengubahnya sesuai kebutuhan, tetapi nilai
    | ini sudah pas untuk sebagian besar aplikasi.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Guard Autentikasi
    |--------------------------------------------------------------------------
    |
    | Selanjutnya, Anda dapat mendefinisikan setiap guard autentikasi
    | aplikasi. Konfigurasi bawaan yang baik sudah disediakan, yaitu memakai
    | penyimpanan sesi dan penyedia pengguna Eloquent.
    |
    | Setiap guard autentikasi memiliki penyedia pengguna (user provider),
    | yang menentukan cara data pengguna diambil dari database atau sistem
    | penyimpanan lain yang dipakai aplikasi. Umumnya memakai Eloquent.
    |
    | Didukung: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Penyedia Pengguna (User Provider)
    |--------------------------------------------------------------------------
    |
    | Setiap guard autentikasi memiliki penyedia pengguna, yang menentukan
    | cara data pengguna diambil dari database atau sistem penyimpanan lain
    | yang dipakai aplikasi. Umumnya memakai Eloquent.
    |
    | Jika Anda punya beberapa tabel atau model pengguna, Anda dapat mengatur
    | beberapa penyedia untuk mewakili tiap model / tabel. Penyedia tersebut
    | lalu bisa dipasangkan ke guard tambahan yang Anda definisikan.
    |
    | Didukung: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Reset Kata Sandi
    |--------------------------------------------------------------------------
    |
    | Opsi ini mengatur perilaku fitur reset kata sandi Laravel, termasuk
    | tabel untuk menyimpan token dan penyedia pengguna yang dipanggil untuk
    | mengambil data pengguna.
    |
    | Waktu kedaluwarsa (expire) adalah jumlah menit setiap token reset
    | dianggap masih berlaku. Fitur keamanan ini membuat token berumur pendek
    | sehingga lebih sulit ditebak. Ubah sesuai kebutuhan.
    |
    | Pengaturan throttle adalah jumlah detik pengguna harus menunggu sebelum
    | membuat token reset lagi. Ini mencegah pengguna membuat token reset
    | dalam jumlah sangat banyak secara cepat.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Waktu Konfirmasi Kata Sandi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan jumlah detik sebelum jendela konfirmasi
    | kata sandi kedaluwarsa dan pengguna diminta memasukkan ulang kata
    | sandinya di layar konfirmasi. Bawaannya tiga jam.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
