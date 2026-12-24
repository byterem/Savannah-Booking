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
        // Spaces around a value count as an empty value.
        $username = trim((string) config('sms.username', ''));
        $apiKey = trim((string) config('sms.api_key', ''));
        $senderId = trim((string) config('sms.sender_id', ''));

        // Never send a request when a required key is missing. The sender ID is optional.
        if ($username === '') {
            return SmsResult::skipped('missing_username');
        }

        if ($apiKey === '') {
            return SmsResult::skipped('missing_api_key');
        }

        $endpoint = config('sms.endpoints')[$this->mode] ?? null;
        if ($endpoint === null) {
            return SmsResult::skipped('bad_mode');
        }

        $payload = [
            'username' => $username,
            'to' => $to,
            'message' => $message,
        ];

        // Send without a "from" value when no sender ID is set.
        if ($senderId !== '') {
            $payload['from'] = $senderId;
        }

        try {
            $response = Http::withHeaders([
                'apiKey' => $apiKey,
                'Accept' => 'application/json',
            ])
                ->asForm()
                ->timeout((int) config('sms.timeout', 10))
                ->post($endpoint, $payload);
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
