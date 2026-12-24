<?php

namespace App\Console\Commands;

use App\Jobs\SendBookingReminder;
use App\Jobs\SendBookingReminderSms;
use App\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SendBookingReminders extends Command
{
    protected $signature = 'bookings:send-reminders';

    protected $description = 'Send SMS or WhatsApp reminders for confirmed bookings with a chosen channel, about 24 hours ahead';

    public function handle(): int
    {
        $now = now();
        $windowEnd = $now->copy()->addHours(24);

        $bookings = Booking::where('status', 'confirmed')
            ->whereIn('reminder_channel', ['sms', 'whatsapp'])
            ->whereNull('reminded_at')
            ->where('starts_at', '>', $now)
            ->where('starts_at', '<=', $windowEnd)
            ->orderBy('id')
            ->get();

        $queued = 0;

        foreach ($bookings as $booking) {
            // Bookings made less than 24 hours ahead get no reminder.
            if ($booking->created_at->gt($booking->starts_at->copy()->subHours(24))) {
                continue;
            }

            $rawToken = Str::random(40);

            // Claim the booking first, so two runs cannot send two reminders.
            $claimed = Booking::whereKey($booking->id)
                ->whereNull('reminded_at')
                ->update([
                    'reminder_token' => Booking::hashCancelToken($rawToken),
                    'reminded_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($claimed === 0) {
                continue;
            }

            $channel = $booking->reminder_channel;

            try {
                if ($channel === 'sms') {
                    SendBookingReminderSms::dispatch($booking->id, $rawToken);
                } else {
                    SendBookingReminder::dispatch($booking->id, $rawToken);
                }
            } catch (Throwable $e) {
                // A slow or failed reminder never affects the booking.
                Log::error($channel === 'sms' ? 'SMS booking reminder failed' : 'WhatsApp booking reminder failed', [
                    'booking_id' => $booking->id,
                    'error' => $e::class,
                ]);
            }

            $queued++;
        }

        $this->info("Queued {$queued} reminder(s).");

        return self::SUCCESS;
    }
}
