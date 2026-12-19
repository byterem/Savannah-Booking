<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\BlockedDay;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function today()
    {
        return $this->dayView(today(), 'today');
    }

    public function calendar(Request $request)
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $day = isset($data['date'])
            ? Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay()
            : today();

        return $this->dayView($day, 'calendar');
    }

    public function confirm(Request $request, Booking $booking)
    {
        if ($booking->status !== 'pending') {
            return $this->redirectAfter($request, 'Only pending bookings can be confirmed.', 'error');
        }

        $booking->update(['status' => 'confirmed']);

        return $this->redirectAfter($request, 'Booking confirmed.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        if ($booking->status === 'cancelled') {
            return $this->redirectAfter($request, 'This booking is already cancelled.', 'error');
        }

        $booking->update(['status' => 'cancelled']);

        return $this->redirectAfter($request, 'Booking cancelled. The tables are free again.');
    }

    public function deposit(Request $request, Booking $booking)
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }

        if (! $booking->deposit_required) {
            return $this->redirectAfter($request, 'This booking does not need a deposit.', 'error');
        }

        if ($booking->deposit_paid) {
            return $this->redirectAfter($request, 'This deposit is already marked as paid.', 'error');
        }

        $booking->update(['deposit_paid' => true]);

        return $this->redirectAfter($request, 'Deposit marked as paid.');
    }

    private function dayView(Carbon $day, string $active)
    {
        $bookings = Booking::with('tables')
            ->where('starts_at', '>=', $day->copy()->startOfDay())
            ->where('starts_at', '<=', $day->copy()->endOfDay())
            ->orderBy('starts_at')
            ->get();

        $activeBookings = $bookings->where('status', '!=', 'cancelled');

        $stats = [
            'bookings' => $activeBookings->count(),
            'guests' => $activeBookings->sum('party_size'),
            'to_confirm' => $bookings->where('status', 'pending')->count(),
            'tables_in_use' => $activeBookings
                ->flatMap(fn ($booking) => $booking->tables->pluck('id'))
                ->unique()
                ->count(),
        ];

        return view($active === 'today' ? 'owner.today' : 'owner.calendar', [
            'day' => $day,
            'bookings' => $bookings,
            'stats' => $stats,
            'active' => $active,
            'blockedToday' => BlockedDay::where('date', $day->toDateString())->first(),
            'blockedDays' => BlockedDay::orderBy('date')->get(),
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
