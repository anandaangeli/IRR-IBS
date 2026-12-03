<?php

// Halaman Vue berada di folder frontend (repo terpisah dari backend).
// Hanya dipakai Inertia untuk memeriksa keberadaan halaman (mis. saat tes).
return [
    'pages' => [
        'paths' => [
            base_path('../frontend/src/Pages'),
        ],
        'extensions' => ['vue'],
    ],
];
