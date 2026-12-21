<?php

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    // Site public : production + développement (séparer plusieurs adresses par des virgules)
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173'))))),

    // En développement local : tout port de localhost (Vite prend 5174, 5175... si 5173 est occupé)
    'allowed_origins_patterns' => env('APP_ENV') === 'local' ? ['#^http://(localhost|127\.0\.0\.1)(:\d+)?$#'] : [],

    'allowed_headers' => ['Content-Type', 'Accept', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => false,
];
