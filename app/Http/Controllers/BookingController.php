<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Jobs\SendOwnerWhatsAppAlert;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function create()
    {
        $day = $this->pickedDay(request()->query('date', old('date')));

        return view('book', [
            'slots' => $this->bookings->slotsFor($day),
            'day' => $day,
            'closed' => $this->bookings->hoursFor($day) === null,
            'hoursSummary' => OpeningHour::summary(),
            'cfg' => config('restaurant'),
        ]);
    }

    public function store(StoreBookingRequest $request)
    {
        $booking = $this->bookings->create($request->validated());

        // The alert is a queued job, so a slow or failed WhatsApp message never blocks the booking.
        try {
            SendOwnerWhatsAppAlert::dispatch($booking->id);
        } catch (Throwable $e) {
            Log::warning('WhatsApp owner alert could not be sent', [
                'booking_id' => $booking->id,
                'error' => $e::class,
            ]);
        }

        return redirect()->route('booking.show', $booking->cancel_token);
    }

    public function show(string $token)
    {
        $booking = Booking::where('cancel_token', $token)->firstOrFail();

        return view('booked', [
            'booking' => $booking,
            'cfg' => config('restaurant'),
            'canCancel' => $this->bookings->canDinerCancel($booking),
        ]);
    }

    public function cancel(string $token)
    {
        $booking = Booking::where('cancel_token', $token)->firstOrFail();

        if ($booking->status === 'cancelled') {
            return redirect()->route('booking.show', $token)
                ->with('status', 'This booking is already cancelled.');
        }

        if (! $this->bookings->canDinerCancel($booking)) {
            return redirect()->route('booking.show', $token)
                ->with('error', 'Please call us to change this booking.');
        }

        $booking->update(['status' => 'cancelled']);

        return redirect()->route('booking.show', $token)
            ->with('status', 'Your booking is cancelled. The tables are free again.');
    }

    private function pickedDay(mixed $input): Carbon
    {
        if (is_string($input) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $input, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::createFromFormat('Y-m-d', $input)->startOfDay();
        }

        return $this->bookings->nextOpenDate(today());
    }
}
