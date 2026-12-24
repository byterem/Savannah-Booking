<?php

return [
    // log (default) writes the message text to the log and sends nothing.
    // sandbox and live send through Africa's Talking.
    'mode' => env('SMS_MODE', 'log'),

    'username' => env('AT_USERNAME'),
    'api_key' => env('AT_API_KEY'),
    'sender_id' => env('AT_SENDER_ID'),

    // Cost control: messages over this many sent SMS per day are skipped.
    'daily_cap' => (int) env('SMS_DAILY_CAP', 300),
    // No more than this many sent SMS per booking.
    'max_per_booking' => 3,

    'timezone' => 'Africa/Nairobi',
    'timeout' => 10,

    'endpoints' => [
        'sandbox' => 'https://api.sandbox.africastalking.com/version1/messaging',
        'live' => 'https://api.africastalking.com/version1/messaging',
    ],
];
