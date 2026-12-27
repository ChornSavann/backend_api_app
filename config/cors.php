<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:5173',
        'https://frontend-react-app-tau.vercel.app',
        'https://frontend-react-19c45dlhn-chornsavann01-2920s-projects.vercel.app',
    ],

    'allowed_origins_patterns' => [
        '#^https://frontend-react-.*\.vercel\.app$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
    
];