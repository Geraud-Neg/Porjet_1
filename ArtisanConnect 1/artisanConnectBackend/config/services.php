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

    'push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT'),
    ],

    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'phone_number' => env('TWILIO_PHONE_NUMBER'),
        'environment' => env('TWILIO_ENVIRONMENT', 'production'),
    ],

    'nanonets' => [
        'api_key' => env('NANONETS_API_KEY'),
        'model_id_identity' => env('NANONETS_MODEL_ID_IDENTITY'),
        'model_type' => env('NANONETS_MODEL_TYPE', 'nanonets-ocr-3'),
        'ocr_endpoint' => env('NANONETS_OCR_ENDPOINT', 'https://app.nanonets.com/api/v2/OCR/Model'),
        'docstrange_async_endpoint' => env('NANONETS_DOCSTRANGE_ASYNC_ENDPOINT', 'https://extraction-api.nanonets.com/api/v1/extract/async'),
        'webhook_secret' => env('NANONETS_WEBHOOK_SECRET'),
    ],

];
