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

    // WhatsApp messages. Mode "log" writes the message text to the log; mode "cloud" sends approved templates.
    'whatsapp' => [
        'mode' => env('WHATSAPP_MODE', 'log'),
        'token' => env('WHATSAPP_TOKEN'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
        'owner_number' => env('OWNER_WHATSAPP_NUMBER'),
        'templates' => [
            'owner_alert' => env('WHATSAPP_TEMPLATE_OWNER_ALERT', 'booking_alert_owner'),
            'booking_reminder' => env('WHATSAPP_TEMPLATE_REMINDER', 'booking_reminder_guest'),
        ],
        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en_US'),
    ],

];
