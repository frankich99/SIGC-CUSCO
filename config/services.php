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

    'perudevs' => [
        'key' => env('PERUDEVS_API_KEY'),
        'base_url' => env('PERUDEVS_BASE_URL') ?: 'https://api.perudevs.com/api/v1',
        'timeout' => (int) env('PERUDEVS_TIMEOUT', 4),
        'connect_timeout' => (int) env('PERUDEVS_CONNECT_TIMEOUT', 2),
    ],

    'sigc' => [
        'signing_key' => env('SIGC_SIGNING_KEY') ?: env('APP_KEY'),
        'sgd_token' => env('SIGC_SGD_TOKEN'),
    ],

];
