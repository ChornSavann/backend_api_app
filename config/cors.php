<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'https://frontend-react-app-tau.vercel.app',
        'https://frontend-react-5k73lhyz6-chornsavann01-2920s-projects.vercel.app',
        'http://localhost:5173',
    ],
    'allowed_origins_patterns' => [
        '/^https:\/\/frontend-react-.*-chornsavann01-2920s-projects\.vercel\.app$/',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false, // ដាក់ true តែបើប្រើ cookie/Sanctum
];