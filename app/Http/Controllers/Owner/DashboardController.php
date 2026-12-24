<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\BlockedDay;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class DashboardController extends Controller
{
    public function today()
    {
        try {
            return $this->dayView(today(), 'today');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner dashboard today view failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'Could not load today\'s bookings. Please try again.');
        }
    }

    public function calendar(Request $request)
    {
        try {
            $data = $request->validate([
                'date' => ['nullable', 'date_format:Y-m-d'],
            ]);

            $day = isset($data['date'])
                ? Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay()
                : today();

            return $this->dayView($day, 'calendar');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner calendar view failed', [
                'user_id' => auth()->id(),
                'date' => $request->input('date'),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not load the calendar. Please try again.');
        }
    }

    public function createBooking(BookingService $bookings)
    {
        try {
            return view('owner.bookings.create', [
                'day' => $bookings->nextOpenDate(today()),
                'active' => 'today',
                'cfg' => config('restaurant'),
            ]);
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner create booking page failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not load the booking form. Please try again.');
        }
    }

    public function storeBooking(StoreBookingRequest $request, BookingService $bookings)
    {
        try {
            $booking = $bookings->create($request->validated(), 'staff');
            app(SmsService::class)->queueBookingSms($booking);

            return redirect()->route('owner.today')
                ->with('success', 'Booking added. It is confirmed.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner store booking failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Could not create the booking. '.$e->getMessage());
        }
    }

    public function confirm(Request $request, Booking $booking)
    {
        try {
            if ($booking->status !== 'pending') {
                return $this->redirectAfter($request, 'Only pending bookings can be confirmed.', 'error');
            }

            $booking->update(['status' => 'confirmed']);
            app(SmsService::class)->queueStatusSms($booking, 'confirmed');

            return $this->redirectAfter($request, 'Booking confirmed.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner confirm booking failed', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not confirm the booking. Please try again.');
        }
    }

    public function cancel(Request $request, Booking $booking)
    {
        try {
            if ($booking->status === 'cancelled') {
                return $this->redirectAfter($request, 'This booking is already cancelled.', 'error');
            }

            $previous = $booking->status;
            $booking->update(['status' => 'cancelled']);

            if (in_array($previous, ['pending', 'confirmed'], true)) {
                app(SmsService::class)->queueStatusSms($booking, $previous === 'pending' ? 'declined' : 'cancelled');
            }

            return $this->redirectAfter($request, 'Booking cancelled. The tables are free again.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner cancel booking failed', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not cancel the booking. Please try again.');
        }
    }

    public function seat(Request $request, Booking $booking)
    {
        try {
            return $this->changeStatus($request, $booking, 'confirmed', 'seated', 'Booking marked as seated.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner seat booking failed', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not mark the booking as seated. Please try again.');
        }
    }

    public function complete(Request $request, Booking $booking)
    {
        try {
            return $this->changeStatus($request, $booking, 'seated', 'completed', 'Booking completed. The table is free again.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner complete booking failed', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not complete the booking. Please try again.');
        }
    }

    public function noShow(Request $request, Booking $booking)
    {
        try {
            if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
                return $this->redirectAfter($request, 'Only pending or confirmed bookings can be marked as no-show.', 'error');
            }

            $booking->update(['status' => 'no_show']);

            return $this->redirectAfter($request, 'Booking marked as no-show. The table is free again.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner no-show booking failed', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not mark the booking as no-show. Please try again.');
        }
    }

    public function deposit(Request $request, Booking $booking)
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }

        try {
            if (! $booking->deposit_required) {
                return $this->redirectAfter($request, 'This booking does not need a deposit.', 'error');
            }

            if ($booking->deposit_paid) {
                return $this->redirectAfter($request, 'This deposit is already marked as paid.', 'error');
            }

            $booking->update(['deposit_paid' => true]);

            return $this->redirectAfter($request, 'Deposit marked as paid.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner mark deposit paid failed', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not mark the deposit as paid. Please try again.');
        }
    }

    private function changeStatus(Request $request, Booking $booking, string $from, string $to, string $message)
    {
        if ($booking->status !== $from) {
            $verb = $to === 'seated' ? 'seated' : 'completed';

            return $this->redirectAfter($request, 'Only '.$from.' bookings can be marked as '.$verb.'.', 'error');
        }

        $booking->update(['status' => $to]);

        return $this->redirectAfter($request, $message);
    }

    private function dayView(Carbon $day, string $active)
    {
        $bookings = Booking::with('tables')
            ->where('starts_at', '>=', $day->copy()->startOfDay())
            ->where('starts_at', '<=', $day->copy()->endOfDay())
            ->orderBy('starts_at')
            ->get();

        $activeBookings = $bookings->whereIn('status', Booking::ACTIVE_STATUSES);

        $stats = [
            'bookings' => $activeBookings->count(),
            'guests' => $activeBookings->sum('party_size'),
            'to_confirm' => $bookings->where('status', 'pending')->count(),
            'tables_in_use' => $activeBookings
                ->flatMap(fn ($booking) => $booking->tables->pluck('id'))
                ->unique()
                ->count(),
        ];

        $upcomingStart = today()->addDay()->startOfDay();
        $upcomingEnd = $upcomingStart->copy()->addDays(6)->endOfDay();
        $upcomingByDate = Booking::query()
            ->whereIn('status', Booking::ACTIVE_STATUSES)
            ->whereBetween('starts_at', [$upcomingStart, $upcomingEnd])
            ->get()
            ->groupBy(fn ($booking) => $booking->starts_at->toDateString());

        $comingUp = collect(range(0, 6))->map(function (int $offset) use ($upcomingStart, $upcomingByDate) {
            $date = $upcomingStart->copy()->addDays($offset);
            $items = $upcomingByDate->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'bookings' => $items->count(),
                'guests' => $items->sum('party_size'),
            ];
        });

        $weekStart = $day->copy()->startOfDay();
        $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();
        $weekByDate = Booking::query()
            ->whereIn('status', Booking::ACTIVE_STATUSES)
            ->whereBetween('starts_at', [$weekStart, $weekEnd])
            ->get()
            ->groupBy(fn ($booking) => $booking->starts_at->toDateString());

        $weekStrip = collect(range(0, 6))->map(function (int $offset) use ($weekStart, $weekByDate) {
            $date = $weekStart->copy()->addDays($offset);
            $items = $weekByDate->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'bookings' => $items->count(),
                'guests' => $items->sum('party_size'),
            ];
        });

        return view($active === 'today' ? 'owner.today' : 'owner.calendar', [
            'day' => $day,
            'bookings' => $bookings,
            'stats' => $stats,
            'active' => $active,
            'blockedToday' => BlockedDay::where('date', $day->toDateString())->first(),
            'blockedDays' => BlockedDay::orderBy('date')->get(),
            'comingUp' => $comingUp,
            'weekStrip' => $weekStrip,
        ]);
    }

    private function redirectAfter(Request $request, string $message, string $type = 'success')
    {
        $date = $request->input('date');

        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return redirect()->route('owner.calendar', ['date' => $date])->with($type, $message);
        }

        return redirect()->route('owner.today')->with($type, $message);
    }
}
