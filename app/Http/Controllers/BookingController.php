<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Jobs\SendOwnerWhatsAppAlert;
use App\Models\Booking;
use App\Models\Restaurant;
use App\Services\BookingService;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings, private SmsService $sms) {}

    public function create(string $slug)
    {
        $restaurant = $this->findPublishedRestaurant($slug);
        $day = $this->pickedDay(request()->query('date', old('date')), $restaurant);

        return view('book', [
            'restaurant' => $restaurant,
            'slots' => $this->bookings->slotsFor($day, $restaurant),
            'day' => $day,
            'closed' => $this->bookings->hoursFor($day, $restaurant) === null,
            'hoursSummary' => $restaurant->hoursSummary(),
            'cfg' => config('restaurant'),
        ]);
    }

    public function store(StoreBookingRequest $request, string $slug)
    {
        try {
            $restaurant = $this->findPublishedRestaurant($slug);
            $booking = $this->bookings->create($request->validated(), 'online', $restaurant);

            $this->sms->queueBookingSms($booking);

            try {
                SendOwnerWhatsAppAlert::dispatch($booking->id);
            } catch (Throwable $e) {
                Log::warning('WhatsApp owner alert could not be sent', [
                    'booking_id' => $booking->id,
                    'error' => $e::class,
                ]);
            }

            return redirect()->route('restaurants.booking.show', [
                'slug' => $restaurant->slug,
                'token' => $booking->plainCancelToken,
            ]);
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Public create booking failed', [
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Could not create the booking. Please try again.');
        }
    }

    public function show(string $slug, string $token)
    {
        $restaurant = $this->findPublishedRestaurant($slug);
        $hash = Booking::hashCancelToken($token);

        $booking = Booking::withoutGlobalScopes()
            ->where('restaurant_id', $restaurant->id)
            ->where(function ($query) use ($hash) {
                $query->where('cancel_token', $hash)
                    ->orWhere('reminder_token', $hash);
            })
            ->firstOrFail();

        return view('booked', [
            'restaurant' => $restaurant,
            'booking' => $booking,
            'token' => $token,
            'cfg' => config('restaurant'),
            'canCancel' => $this->bookings->canDinerCancel($booking),
        ]);
    }

    public function cancel(string $slug, string $token)
    {
        $restaurant = $this->findPublishedRestaurant($slug);
        $hash = Booking::hashCancelToken($token);

        $booking = Booking::withoutGlobalScopes()
            ->where('restaurant_id', $restaurant->id)
            ->where(function ($query) use ($hash) {
                $query->where('cancel_token', $hash)
                    ->orWhere('reminder_token', $hash);
            })
            ->firstOrFail();

        if ($booking->status === 'cancelled') {
            return redirect()->route('restaurants.booking.show', ['slug' => $restaurant->slug, 'token' => $token])
                ->with('status', 'This booking is already cancelled.');
        }

        if (! $this->bookings->canDinerCancel($booking)) {
            return redirect()->route('restaurants.booking.show', ['slug' => $restaurant->slug, 'token' => $token])
                ->with('error', 'Please call us to change this booking.');
        }

        $booking->update(['status' => 'cancelled']);

        return redirect()->route('restaurants.booking.show', ['slug' => $restaurant->slug, 'token' => $token])
            ->with('status', 'Your booking is cancelled. The tables are free again.');
    }

    /** Old /booking/{token} links redirect to /r/{slug}/booking/{token}. */
    public function legacyShow(string $token)
    {
        $booking = Booking::withoutGlobalScopes()
            ->with('restaurant')
            ->where(function ($query) use ($token) {
                $hash = Booking::hashCancelToken($token);
                $query->where('cancel_token', $hash)
                    ->orWhere('reminder_token', $hash);
            })
            ->firstOrFail();

        return redirect()->route('restaurants.booking.show', [
            'slug' => $booking->restaurant->slug,
            'token' => $token,
        ], 301);
    }

    private function findPublishedRestaurant(string $slug): Restaurant
    {
        return Restaurant::published()
            ->with('openingHours')
            ->where('slug', $slug)
            ->firstOrFail();
    }

    private function pickedDay(mixed $input, Restaurant $restaurant): Carbon
    {
        if (is_string($input) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $input, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::createFromFormat('Y-m-d', $input)->startOfDay();
        }

        return $this->bookings->nextOpenDate(today(), $restaurant);
    }
}
