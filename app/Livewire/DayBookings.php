<?php

namespace App\Livewire;

use App\Models\BlockedDay;
use App\Models\Booking;
use App\Services\SmsService;
use Carbon\Carbon;
use Livewire\Component;

class DayBookings extends Component
{
    public string $date;

    public bool $showPicker = false;

    public bool $statusActions = false;

    public string $emptyMessage = 'No bookings for this day.';

    public function mount(string $date, bool $showPicker = false, string $emptyMessage = 'No bookings for this day.', bool $statusActions = false): void
    {
        $this->date = $this->validDate($date) ?? today()->toDateString();
        $this->showPicker = $showPicker;
        $this->emptyMessage = $emptyMessage;
        $this->statusActions = $statusActions;
    }

    public function updatedDate(): void
    {
        if ($this->validDate($this->date) === null) {
            $this->date = today()->toDateString();
        }
    }

    public function confirm(int $bookingId): void
    {
        $this->staffOnly();

        $booking = Booking::findOrFail($bookingId);

        if ($booking->status !== 'pending') {
            $this->toast('Only pending bookings can be confirmed.', 'error');

            return;
        }

        $booking->update(['status' => 'confirmed']);
        app(SmsService::class)->queueStatusSms($booking, 'confirmed');
        $this->toast('Booking confirmed.');
    }

    public function cancel(int $bookingId): void
    {
        $this->staffOnly();

        $booking = Booking::findOrFail($bookingId);

        if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
            $this->toast('This booking cannot be cancelled now.', 'error');

            return;
        }

        $previous = $booking->status;
        $booking->update(['status' => 'cancelled']);

        if (in_array($previous, ['pending', 'confirmed'], true)) {
            app(SmsService::class)->queueStatusSms($booking, $previous === 'pending' ? 'declined' : 'cancelled');
        }

        $this->toast('Booking cancelled. The tables are free again.');
    }

    public function seat(int $bookingId): void
    {
        $this->staffOnly();

        $booking = Booking::findOrFail($bookingId);

        if ($booking->status !== 'confirmed') {
            $this->toast('Only confirmed bookings can be seated.', 'error');

            return;
        }

        $booking->update(['status' => 'seated']);
        $this->toast('Booking marked as seated.');
    }

    public function complete(int $bookingId): void
    {
        $this->staffOnly();

        $booking = Booking::findOrFail($bookingId);

        if ($booking->status !== 'seated') {
            $this->toast('Only seated bookings can be completed.', 'error');

            return;
        }

        $booking->update(['status' => 'completed']);
        $this->toast('Booking completed. The table is free again.');
    }

    public function noShow(int $bookingId): void
    {
        $this->staffOnly();

        $booking = Booking::findOrFail($bookingId);

        if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
            $this->toast('Only pending or confirmed bookings can be marked as no-show.', 'error');

            return;
        }

        $booking->update(['status' => 'no_show']);
        $this->toast('Booking marked as no-show. The table is free again.');
    }

    public function deposit(int $bookingId): void
    {
        if (! auth()->user()?->isOwner()) {
            abort(403);
        }

        $booking = Booking::findOrFail($bookingId);

        if (! $booking->deposit_required) {
            $this->toast('This booking does not need a deposit.', 'error');

            return;
        }

        if ($booking->deposit_paid) {
            $this->toast('This deposit is already marked as paid.', 'error');

            return;
        }

        $booking->update(['deposit_paid' => true]);
        $this->toast('Deposit marked as paid.');
    }

    public function render()
    {
        $day = $this->day();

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

        return view('livewire.day-bookings', [
            'day' => $day,
            'bookings' => $bookings,
            'stats' => $stats,
            'blockedToday' => BlockedDay::where('date', $day->toDateString())->first(),
        ]);
    }

    private function staffOnly(): void
    {
        if (! auth()->check()) {
            abort(403);
        }
    }

    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }

    private function day(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $this->validDate($this->date) ?? today()->toDateString())->startOfDay();
    }

    private function validDate(?string $value): ?string
    {
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $value;
        }

        return null;
    }
}
