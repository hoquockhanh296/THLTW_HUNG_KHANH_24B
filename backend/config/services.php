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

    'momo' => [
        'endpoint' => env('MOMO_ENDPOINT', 'https://test-payment.momo.vn/v2/gateway/api/create'),
        'partner_code' => env('MOMO_PARTNER_CODE', ''),
        'access_key' => env('MOMO_ACCESS_KEY', ''),
        'secret_key' => env('MOMO_SECRET_KEY', ''),
        'redirect_url' => env('MOMO_REDIRECT_URL', env('APP_URL') . '/api/payments/momo/return'),
        'ipn_url' => env('MOMO_IPN_URL', env('APP_URL') . '/api/payments/momo/ipn'),
        'sandbox_mock' => env('MOMO_SANDBOX_MOCK', true),
    ],

    'ocb' => [
        'endpoint' => env('OCB_ENDPOINT', ''),
        'merchant_id' => env('OCB_MERCHANT_ID', ''),
        'secret_key' => env('OCB_SECRET_KEY', 'ocb-sandbox-secret'),
        'bank_bin' => env('OCB_BANK_BIN', '970448'),
        'account_number' => env('OCB_ACCOUNT_NUMBER', '0123456789'),
        'account_name' => env('OCB_ACCOUNT_NAME', 'SHOP QUAN AO'),
        'return_url' => env('OCB_RETURN_URL', env('APP_URL') . '/api/payments/ocb/return'),
        'callback_url' => env('OCB_CALLBACK_URL', env('APP_URL') . '/api/payments/ocb/callback'),
        'sandbox_mock' => env('OCB_SANDBOX_MOCK', true),
    ],

    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'client_id' => env('PAYPAL_CLIENT_ID', ''),
        'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
        'vnd_rate' => (int) env('PAYPAL_VND_RATE', 25000),
        'return_url' => env('PAYPAL_RETURN_URL', env('APP_URL') . '/api/payments/paypal/return'),
        'cancel_url' => env('PAYPAL_CANCEL_URL', env('APP_URL') . '/api/payments/paypal/cancel'),
        'sandbox_mock' => env('PAYPAL_SANDBOX_MOCK', true),
    ],

];
