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

    // Docs: https://docs.ckan.org/en/2.12/api/index.html
    'open_data' => [
        'base_url' => env('OPEN_DATA_PORTAL_URL', 'https://data.gov.ua'),
        'organization_id' => env('OPEN_DATA_PORTAL_ORGANIZATION_ID'),
        'organization_slug' => env('OPEN_DATA_PORTAL_ORGANIZATION_SLUG'),
        'api_token' => env('OPEN_DATA_PORTAL_API_TOKEN'),
    ],

];
