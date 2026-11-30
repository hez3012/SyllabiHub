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

    /*
    |--------------------------------------------------------------------------
    | FRRS authentication handoff
    |--------------------------------------------------------------------------
    |
    | Local FRRS is the only identity provider used in FoR. Institutional IDP
    | remains Capstone-only. Never log the client secret or the one-time code.
    | Specification: 09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md
    |
    */

    'frrs' => [
        'enabled' => (bool) env('FRRS_INTEGRATION_ENABLED', false),
        'issuer' => env('FRRS_ISSUER', 'http://localhost:8000'),
        'base_url' => env('FRRS_BASE_URL', 'http://localhost:8000'),
        'client_id' => env('FRRS_CLIENT_ID'),
        'client_secret' => env('FRRS_CLIENT_SECRET'),
        'revocation_secret' => env('FRRS_REVOCATION_SECRET'),
        'redirect' => env('FRRS_REDIRECT', env('APP_URL').'/auth/frrs/callback'),
        'introspection_ttl' => (int) env('FRRS_INTROSPECTION_TTL', 0),
        'timeout' => (int) env('FRRS_TIMEOUT', 10),
        // No authorised FRRS submission-receipt endpoint exists in the local
        // checkout. Empty means the handoff is recorded locally and FRRS
        // receipt is never claimed. Set only after the contract is approved.
        'submission_endpoint' => env('FRRS_SUBMISSION_ENDPOINT'),
    ],

];
