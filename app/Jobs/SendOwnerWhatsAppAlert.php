<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Support\Phone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendOwnerWhatsAppAlert implements ShouldQueue
{
    use Queueable;

    // Retry a few times before giving up and writing the failure to the log.
    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public int $bookingId) {}

    public function handle(): void
    {
        $config = config('services.whatsapp');
        $mode = $config['mode'] ?? 'log';

        if ($mode === 'log') {
            $booking = Booking::withoutGlobalScopes()->with('restaurant')->find($this->bookingId);
            if ($booking !== null) {
                Log::info('WhatsApp owner alert (log mode)', [
                    'booking_id' => $booking->id,
                    'message' => $this->message($booking),
                ]);
            }

            return;
        }

        if ($mode !== 'cloud') {
            return;
        }

        $booking = Booking::withoutGlobalScopes()->with('restaurant')->find($this->bookingId);
        if ($booking === null) {
            return;
        }

        $ownerNumber = $booking->restaurant?->owner_whatsapp ?: ($config['owner_number'] ?? null);

        if (empty($config['token']) || empty($config['phone_id']) || empty($ownerNumber)) {
            Log::info('WhatsApp owner alert skipped: not configured', ['booking_id' => $this->bookingId]);

            return;
        }

        Http::withToken($config['token'])
            ->asJson()
            ->post("https://graph.facebook.com/v21.0/{$config['phone_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => Phone::whatsapp((string) $ownerNumber),
                'type' => 'template',
                'template' => [
                    'name' => $config['templates']['owner_alert'] ?? 'booking_alert_owner',
                    'language' => ['code' => $config['template_language'] ?? 'en_US'],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => array_map(
                            fn (string $value) => ['type' => 'text', 'text' => $value],
                            $this->parameters($booking),
                        ),
                    ]],
                ],
            ])
            ->throw();
    }

    /** Runs after the last retry fails. Never write the diner's name or phone here. */
    public function failed(Throwable $e): void
    {
        Log::error('WhatsApp owner alert failed', [
            'booking_id' => $this->bookingId,
            'error' => $e::class,
        ]);
    }

    private function message(Booking $booking): string
    {
        $restaurantName = $booking->restaurant?->name ?? 'Savannah Grill';
        $lines = [
            'New booking at '.$restaurantName,
            'Date: '.$booking->starts_at->format('D j M Y'),
            'Time: '.$booking->starts_at->format('g:i A'),
            'Party: '.$booking->party_size.' people',
            'Name: '.$booking->name,
            'Phone: '.$booking->phone,
            'Status: '.($booking->status === 'pending' ? 'needs approval' : 'confirmed'),
        ];

        if ($booking->special_requests) {
            $lines[] = 'Requests: '.$booking->special_requests;
        }

        if ($booking->deposit_required) {
            $lines[] = 'Deposit: KES '.number_format(config('restaurant.deposit_amount')).' '.($booking->deposit_paid ? 'paid' : 'needed');
        }

        return implode("\n", $lines);
    }

    /** Template body values, in the same order as README section 17. */
    private function parameters(Booking $booking): array
    {
        $deposit = 'not needed';
        if ($booking->deposit_required) {
            $deposit = 'KES '.number_format(config('restaurant.deposit_amount')).' '.($booking->deposit_paid ? 'paid' : 'needed');
        }

        return [
            $booking->starts_at->format('D j M Y'),
            $booking->starts_at->format('g:i A'),
            (string) $booking->party_size,
            $booking->name,
            $booking->phone,
            $booking->status === 'pending' ? 'needs approval' : 'confirmed',
            $booking->special_requests ?: 'None',
            $deposit,
        ];
    }
}
