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
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel'              => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // One DEKA-wide Zoho API client for the Zoho Books sync (plan 03,
    // ZS-D10). Each company signs in to its own Zoho organisation.
    'zoho_books' => [
        'client_id'     => env('ZOHO_BOOKS_CLIENT_ID'),
        'client_secret' => env('ZOHO_BOOKS_CLIENT_SECRET'),
    ],

    'msg91' => [
        'auth_key'     => env('MSG91_AUTH_KEY'),
        'sender_id'    => env('MSG91_SENDER_ID', 'AUREUS'),
        'route'        => env('MSG91_ROUTE', '4'),
        'admin_mobile' => env('MSG91_ADMIN_MOBILE'),
    ],

    /*
     * Phone alerts through Firebase Cloud Messaging (HTTP v1). The value is
     * the Google service account JSON, as text or base64. Read only by
     * Security's FcmSender; never logged. Empty means push is off.
     */
    'fcm' => [
        'service_account' => env('FCM_SERVICE_ACCOUNT_JSON'),
    ],

];
