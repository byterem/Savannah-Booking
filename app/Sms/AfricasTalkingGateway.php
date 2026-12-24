<?php

namespace App\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class AfricasTalkingGateway implements SmsGateway
{
    public function __construct(private string $mode) {}

    public function send(string $to, string $message, array $context = []): SmsResult
    {
        $username = (string) config('sms.username', '');
        $apiKey = (string) config('sms.api_key', '');
        $senderId = (string) config('sms.sender_id', '');

        // Never send a request when keys are missing.
        if ($username === '' || $apiKey === '' || $senderId === '') {
            return SmsResult::skipped('missing_keys');
        }

        $endpoint = config('sms.endpoints')[$this->mode] ?? null;
        if ($endpoint === null) {
            return SmsResult::skipped('bad_mode');
        }

        try {
            $response = Http::withHeaders([
                'apiKey' => $apiKey,
                'Accept' => 'application/json',
            ])
                ->asForm()
                ->timeout((int) config('sms.timeout', 10))
                ->post($endpoint, [
                    'username' => $username,
                    'to' => $to,
                    'message' => $message,
                    'from' => $senderId,
                ]);
        } catch (ConnectionException|Throwable $e) {
            return SmsResult::failed('connection_error');
        }

        if ($response->failed()) {
            return SmsResult::failed('http_'.$response->status());
        }

        $recipient = $response->json('SMSMessageData.Recipients.0');
        if (! is_array($recipient)) {
            return SmsResult::failed('invalid_response');
        }

        $statusCode = (int) ($recipient['statusCode'] ?? 0);
        if (in_array($statusCode, [100, 101, 102], true)) {
            $messageId = $recipient['messageId'] ?? null;

            return SmsResult::sent(is_string($messageId) && $messageId !== '' ? $messageId : null);
        }

        return SmsResult::failed($statusCode > 0 ? (string) $statusCode : 'invalid_response');
    }
}
