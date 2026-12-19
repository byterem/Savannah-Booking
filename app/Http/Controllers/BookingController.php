<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;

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

        return redirect()->route('booking.show', $booking->cancel_token);
    }

    public function show(string $token)
    {
        $booking = Booking::where('cancel_token', $token)->firstOrFail();

        return view('booked', ['booking' => $booking, 'cfg' => config('restaurant')]);
    }
}
