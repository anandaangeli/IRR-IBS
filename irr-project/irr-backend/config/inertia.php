<?php

// Halaman Vue berada di folder irr-frontend (terpisah dari irr-backend).
// Hanya dipakai Inertia untuk memeriksa keberadaan halaman (mis. saat tes).
return [
    'pages' => [
        'paths' => [
            base_path('../irr-frontend/src/Pages'),
        ],
        'extensions' => ['vue'],
    ],
];
