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

    'firebase' => [
        'api_key' => env('FIREBASE_API_KEY', 'AIzaSyDuAHVlDbSE0pNc7Axv0_wHwvQYFaDRO4w'),
        'auth_domain' => env('FIREBASE_AUTH_DOMAIN', 'san-cau-long-uhuo.firebaseapp.com'),
        'project_id' => env('FIREBASE_PROJECT_ID', 'san-cau-long-uhuo'),
        'app_id' => env('FIREBASE_APP_ID', '1:615209918271:web:10d4ace91a9eb0db5d7d8a'),
    ],

];
