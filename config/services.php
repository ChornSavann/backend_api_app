<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URL'),
    ],

    'jwt' => [
        'secret' => env('JWT_SECRET'),
        'ttl'    => env('JWT_TTL', 86400),
    ],
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id'   => env('TELEGRAM_CHAT_ID'),
    ],
    'telegram_hr' => [
        'token' => env('TELEGRAM_HR_BOT_TOKEN'),
        'webapp_url' => env('TELEGRAM_HR_WEBAPP_URL'),
        'office_lat' => (float) env('OFFICE_LATITUDE', 11.5564),
        'office_lng' => (float) env('OFFICE_LONGITUDE', 104.9282),
        'allowed_radius' => (int) env('OFFICE_ALLOWED_RADIUS', 150),
    ],

    'telegram_backup' => [
        'token'   => env('TELEGRAM_BACKUP_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_BACKUP_CHAT_ID'),
    ],
   

    'bakong' => [
        'base_url'      => env('BAKONG_BASE_URL', 'https://api-bakong.nbc.gov.kh'),
        'token'         => env('BAKONG_TOKEN'),
        'account_id'    => env('BAKONG_ACCOUNT_ID'),
        'merchant_name' => env('BAKONG_MERCHANT_NAME', 'POS Shop'),
        'merchant_city' => env('BAKONG_MERCHANT_CITY', 'Phnom Penh'),
    ],

    'templates' => [
        'aba'    => env('ABA_KHQR_TEMPLATE', ''),
        'wing'   => env('WING_KHQR_TEMPLATE', ''),
        'acleda' => env('ACLEDA_KHQR_TEMPLATE', ''),
        'bakong' => env('BAKONG_KHQR_TEMPLATE', ''),
    ],
];