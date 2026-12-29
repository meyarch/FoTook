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

    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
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

    'clip' => [
        'url' => env('CLIP_API_URL'),
        'key' => env('CLIP_API_KEY'),
    ],

    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'service_role_key' => env('SUPABASE_SERVICE_ROLE_KEY'),
        'storage_bucket' => env('SUPABASE_STORAGE_BUCKET', 'portfolios'),
        'private_bucket' => env('SUPABASE_PRIVATE_BUCKET', 'fotook-private'),
        'receipts_bucket' => env('SUPABASE_RECEIPTS_BUCKET', 'receipts'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'google_maps' => [
    'key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    'toyyibpay' => [
    'base_url' => rtrim(env('TOYYIBPAY_BASE_URL', 'https://dev.toyyibpay.com'), '/'),
    'secret_key' => env('TOYYIBPAY_SECRET_KEY'),
    'category_code' => env('TOYYIBPAY_CATEGORY_CODE'),
    ],

];
