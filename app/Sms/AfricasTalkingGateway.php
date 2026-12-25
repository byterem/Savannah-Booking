<?php

namespace App\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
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
            // Africa's Talking always uses the username "sandbox" for the sandbox host.
            'username' => $this->mode === 'sandbox' ? 'sandbox' : $username,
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
            return SmsResult::failed(
                'http_'.$response->status(),
                $this->providerErrorDetail($response, $apiKey, $message, $to),
            );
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

    /**
     * Take only the provider's error message, mask private values and cut it to 120 characters.
     * Never keep the request, the API key, a phone number or the message text.
     */
    private function providerErrorDetail(Response $response, string $apiKey, string $message, string $to): ?string
    {
        $json = $response->json();

        if (is_array($json)) {
            $candidates = [
                $json['errorMessage'] ?? null,
                $json['error'] ?? null,
                $json['message'] ?? null,
                $json['Message'] ?? null,
                $json['detail'] ?? null,
                $json['SMSMessageData']['Message'] ?? null,
            ];
        } else {
            // Plain text and HTML error pages (for example a 403 Forbidden page).
            $candidates = [$response->body()];
        }

        // Use the HTTP reason when the body has no readable text.
        $candidates[] = $response->reason();

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            // Turn an HTML page into plain words, keeping the text only.
            $detail = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $candidate) ?? $candidate;
            $detail = preg_replace('/<[^>]+>/', ' ', $detail) ?? $detail;
            $detail = html_entity_decode($detail, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $detail = strip_tags($detail);
            $detail = str_replace($apiKey, '***', $detail);
            $detail = str_replace($to, '***', $detail);
            $detail = str_replace($message, '***', $detail);
            // Any run of 7 or more digits may be a phone number.
            $detail = preg_replace('/\d{7,}/', '***', $detail) ?? $detail;
            $detail = trim(preg_replace('/\s+/', ' ', $detail) ?? $detail);
            $detail = rtrim(mb_substr($detail, 0, 120));

            return $detail === '' ? null : $detail;
        }

        return null;
    }
}
