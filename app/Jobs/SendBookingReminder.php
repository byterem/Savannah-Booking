<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Support\Phone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendBookingReminder implements ShouldQueue
{
    use Queueable;

    // Retry a few times before giving up and writing the failure to the log.
    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public int $bookingId, public string $rawToken) {}

    public function handle(): void
    {
        $config = config('services.whatsapp');
        $mode = $config['mode'] ?? 'log';

        $booking = Booking::withoutGlobalScopes()->with('restaurant')->find($this->bookingId);
        if ($booking === null) {
            return;
        }

        if ($mode === 'log') {
            Log::info('WhatsApp booking reminder (log mode)', [
                'booking_id' => $booking->id,
                'message' => $this->message($booking),
            ]);

            return;
        }

        if ($mode !== 'cloud') {
            return;
        }

        if (empty($config['token']) || empty($config['phone_id'])) {
            Log::info('WhatsApp booking reminder skipped: not configured', ['booking_id' => $this->bookingId]);

            return;
        }

        Http::withToken($config['token'])
            ->asJson()
            ->post("https://graph.facebook.com/v21.0/{$config['phone_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => Phone::whatsapp($booking->phone),
                'type' => 'template',
                'template' => [
                    'name' => $config['templates']['booking_reminder'] ?? 'booking_reminder_guest',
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

    /** Runs after the last retry fails. Never write the guest's name or phone here. */
    public function failed(Throwable $e): void
    {
        Log::error('WhatsApp booking reminder failed', [
            'booking_id' => $this->bookingId,
            'error' => $e::class,
        ]);
    }

    private function message(Booking $booking): string
    {
        $restaurantName = $booking->restaurant?->name ?? 'Savannah Grill';

        return implode("\n", [
            'Hello '.$booking->name.', this is a reminder of your booking at '.$restaurantName.' on '
                .$booking->starts_at->format('D j M Y').' at '.$booking->starts_at->format('g:i A')
                .' for '.$booking->party_size.' people.',
            'View or cancel your booking: '.$this->link($booking),
            'See you soon.',
        ]);
    }

    /** Template body values, in the same order as README section 17. */
    private function parameters(Booking $booking): array
    {
        return [
            $booking->name,
            $booking->starts_at->format('D j M Y'),
            $booking->starts_at->format('g:i A'),
            (string) $booking->party_size,
            $this->link($booking),
        ];
    }

    private function link(?Booking $booking = null): string
    {
        if ($booking && $booking->restaurant?->slug) {
            return route('restaurants.booking.show', [
                'slug' => $booking->restaurant->slug,
                'token' => $this->rawToken,
            ]);
        }

        return route('booking.show', $this->rawToken);
    }
}
