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

    'sslcommerz' => [
        'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
        'store_id' => env('SSLCOMMERZ_STORE_ID', ''),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD', ''),
    ],

    'bkash' => [
        'sandbox' => (bool) env('BKASH_SANDBOX', true),
        'app_key' => env('BKASH_APP_KEY', ''),
        'app_secret' => env('BKASH_APP_SECRET', ''),
        'username' => env('BKASH_USERNAME', ''),
        'password' => env('BKASH_PASSWORD', ''),
    ],

    'nagad' => [
        'sandbox' => (bool) env('NAGAD_SANDBOX', true),
        'merchant_id' => env('NAGAD_MERCHANT_ID', ''),
        'merchant_number' => env('NAGAD_MERCHANT_NUMBER', ''),
        'public_key' => env('NAGAD_PUBLIC_KEY', ''),
        'private_key' => env('NAGAD_PRIVATE_KEY', ''),
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'api_version' => env('WHATSAPP_API_VERSION', 'v20.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN', ''),
        'admin_phone' => env('WHATSAPP_ADMIN_PHONE', ''),
        'use_template' => (bool) env('WHATSAPP_USE_TEMPLATE', false),
        'template_member' => env('WHATSAPP_TEMPLATE_MEMBER', 'payment_receipt_member'),
        'template_admin' => env('WHATSAPP_TEMPLATE_ADMIN', 'payment_alert_admin'),
    ],

];
