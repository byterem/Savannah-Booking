<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReleasePendingBookings extends Command
{
    protected $signature = 'bookings:release-pending';

    protected $description = 'Cancel pending bookings the owner did not answer in time';

    public function handle(): int
    {
        $hours = (int) config('restaurant.pending_release_hours', 12);
        $cutoff = now()->subHours($hours);
        $released = 0;

        Booking::where('status', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$released) {
                foreach ($bookings as $booking) {
                    $booking->update(['status' => 'cancelled']);
                    // Log only the booking id, never guest details.
                    Log::info('Pending booking auto-released', ['booking_id' => $booking->id]);
                    $released++;
                }
            });

        $this->info("Released {$released} pending booking(s).");

        return self::SUCCESS;
    }
}
