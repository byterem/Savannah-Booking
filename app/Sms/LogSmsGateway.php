<?php

namespace App\Sms;

use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message, array $context = []): SmsResult
    {
        // Log mode writes the message text to the log and sends nothing.
        // No phone number and no API key are written.
        Log::info('SMS message (log mode)', [
            'booking_id' => $context['booking_id'] ?? null,
            'type' => $context['type'] ?? null,
            'message' => $message,
        ]);

        return SmsResult::skipped('log_mode');
    }
}
