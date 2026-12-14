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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'iveri' => [
        'application_id' => env('IVERI_APPLICATION_ID'),
        'shared_secret' => env('IVERI_SHARED_SECRET'),
        'gateway_url' => env('IVERI_GATEWAY_URL'),
        // The checkout code reads these names; without them the secret was empty, every
        // transaction token was wrong and iVeri ended the payment ("Session timed out").
        'app_id' => env('IVERI_APPLICATION_ID', '3a7f44fd-4bb4-432c-b483-32e5a19e100d'),
        'secret' => env('IVERI_SHARED_SECRET'),
        'url' => env('IVERI_GATEWAY_URL', 'https://portal.host.iveri.com/Lite/Authorise.aspx'),
    ],

    'mail' => [
        'support_email' => env('MAIL_SUPPORT_EMAIL', ''),
    ],

    'kcb_buni' => [
        'base_url' => env('KCB_BUNI_BASE_URL', 'https://api.buni.kcbgroup.com'),
        'consumer_key' => env('KCB_BUNI_CONSUMER_KEY'),
        'consumer_secret' => env('KCB_BUNI_CONSUMER_SECRET'),
        'environment' => env('KCB_BUNI_ENVIRONMENT', 'live'),
    ],

];
