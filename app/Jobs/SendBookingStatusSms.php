<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\SmsService;
use App\Sms\SmsMessage;
use App\Sms\SmsSendFailedException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendBookingStatusSms implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public int $bookingId, public string $status) {}

    public function handle(): void
    {
        if (! in_array($this->status, ['confirmed', 'declined', 'cancelled'], true)) {
            return;
        }

        $booking = Booking::withoutGlobalScopes()->with('restaurant')->find($this->bookingId);
        if ($booking === null || $booking->reminder_channel !== 'sms') {
            return;
        }

        $result = app(SmsService::class)->sendForBooking(
            $booking,
            $this->status,
            SmsMessage::status($booking, $this->status),
        );

        if ($result->status === 'failed') {
            throw new SmsSendFailedException($result->errorCode);
        }
    }

    /** Runs after the last retry fails. Never write the guest's name, phone or message text. */
    public function failed(Throwable $e): void
    {
        Log::error('SMS booking status message failed', [
            'booking_id' => $this->bookingId,
            'error' => $e::class,
        ]);
    }
}
