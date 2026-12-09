<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'mercadopago' => [
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET'),
    ],

    'orders' => [
        'alert_email' => env('ORDER_ALERT_EMAIL'),
    ],

    'micorreo' => [
        'base_url' => env('MICORREO_BASE_URL'),
        'user' => env('MICORREO_USER'),
        'password' => env('MICORREO_PASSWORD'),
        'customer_id' => env('MICORREO_CUSTOMER_ID'),
        'origin_postal_code' => env('MICORREO_ORIGIN_POSTAL_CODE', '1416'),
        'timeout' => (int) env('MICORREO_TIMEOUT', 5),
        'token_cache_ttl' => (int) env('MICORREO_TOKEN_CACHE_TTL', 7200),
        'import_enabled' => (bool) env('MICORREO_IMPORT_ENABLED', false),
        'declared_value_mode' => env('MICORREO_DECLARED_VALUE_MODE', 'order'),
    ],

    'shipping' => [
        'driver' => env('SHIPPING_DRIVER', 'unavailable'),
        'fake_price' => (int) env('SHIPPING_FAKE_PRICE', 8000),
        // Estrategia de empaquetado para cotizar varios ítems. Hoy: 'conservative'.
        'packaging' => env('SHIPPING_PACKAGING', 'conservative'),
    ],

];
