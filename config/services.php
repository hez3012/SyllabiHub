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

    'frrs' => [
        'enabled' => env('FRRS_INTEGRATION_ENABLED', false),
        'base_url' => env('FRRS_BASE_URL', 'http://localhost:8000'),
        'issuer' => env('FRRS_ISSUER', 'http://localhost:8000'),
        'client_id' => env('FRRS_CLIENT_ID'),
        'client_secret' => env('FRRS_CLIENT_SECRET'),
        'revocation_secret' => env('FRRS_REVOCATION_SECRET'),
        'redirect' => env('FRRS_REDIRECT', 'http://localhost:8001/auth/frrs/callback'),
        'return_path' => env('FRRS_RETURN_PATH', '/dashboard'),
        'introspection_ttl' => (int) env('FRRS_INTROSPECTION_TTL', 0),
        'timeout' => (int) env('FRRS_HTTP_TIMEOUT', 10),
    ],

];
