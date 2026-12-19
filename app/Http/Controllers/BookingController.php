<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Jobs\SendOwnerWhatsAppAlert;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Support\Facades\Log;
use Throwable;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function create()
    {
        return view('book', ['slots' => $this->bookings->slots(), 'cfg' => config('restaurant')]);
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

        return view('booked', ['booking' => $booking, 'cfg' => config('restaurant')]);
    }
}
