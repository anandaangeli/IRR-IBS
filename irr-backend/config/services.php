<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Layanan Pihak Ketiga
    |--------------------------------------------------------------------------
    |
    | File ini tempat menyimpan kredensial layanan pihak ketiga seperti
    | Mailgun, Postmark, AWS, dan lainnya. File ini menjadi lokasi baku untuk
    | informasi semacam itu, sehingga paket-paket punya satu file yang lazim
    | untuk mencari kredensial layanan.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'email_api' => [
        'via' => env('EMAIL_VIA', 'api'), // 'smtp' = kirim lewat MAIL_*
        'endpoint' => env('ENDPOINT_API_POST_EMAIL'),
        'user' => env('USER_EMAIL_API_AUTH'),
        'pass' => env('PASS_EMAIL_API_AUTH'),
        'app_name' => env('EMAIL_API_APP_NAME', 'IRR'),
        'redirect_to' => env('EMAIL_API_REDIRECT_TO'), // isi untuk uji coba; kosong = kirim ke penerima asli
    ],

    // API hot pipeline: sumber data site IRR New dan Renewal
    'hot_pipeline' => [
        'base_url' => env('HOT_PIPELINE_BASE_URL', 'https://intranet.ibsmulti.com/api/v1'),
        'token' => env('HOT_PIPELINE_TOKEN'),
    ],

    // Riwayat P&L dari sistem lain belum ada: true = tampilkan data contoh
    'pnl_history' => [
        'dummy' => env('PNL_HISTORY_DUMMY', false),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
