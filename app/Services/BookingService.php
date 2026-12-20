<?php

namespace App\Services;

use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\OpeningHour;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** Opening hours for a date, or null when that day is closed. */
    public function hoursFor(Carbon $date): ?OpeningHour
    {
        $hours = OpeningHour::where('day_of_week', $date->dayOfWeek)->first();

        return $hours && $hours->isOpen() ? $hours : null;
    }

    /** Time slots a diner can pick on a date, e.g. 11:00 ... 20:30 (last one still ends by closing). */
    public function slotsFor(Carbon $date): array
    {
        $hours = $this->hoursFor($date);
        if ($hours === null) {
            return [];
        }

        $cfg = config('restaurant');
        $slot = Carbon::createFromFormat('H:i', $hours->opens);
        $close = Carbon::createFromFormat('H:i', $hours->closes);
        $slots = [];
        while ($slot->copy()->addMinutes($cfg['hold_minutes'])->lte($close)) {
            $slots[] = $slot->format('H:i');
            $slot->addMinutes($cfg['slot_step_minutes']);
        }

        return $slots;
    }

    /** Today if it is open, otherwise the next open day. */
    public function nextOpenDate(Carbon $from): Carbon
    {
        $day = $from->copy()->startOfDay();
        for ($i = 0; $i < 8; $i++) {
            if ($this->hoursFor($day) !== null) {
                return $day;
            }
            $day->addDay();
        }

        return $from->copy()->startOfDay();
    }

    /**
     * Create a booking. Online bookings follow the auto-confirm rule.
     * Staff bookings are confirmed straight away, whatever the party size.
     */
    public function create(array $data, string $source = 'online'): Booking
    {
        $cfg = config('restaurant');
        $start = Carbon::parse($data['date'].' '.$data['time']);
        $end = $start->copy()->addMinutes($cfg['hold_minutes']);
        $size = (int) $data['party_size'];

        if (BlockedDay::where('date', $start->toDateString())->exists()) {
            $this->fail('date', 'Sorry, that day is not available for bookings. Please pick another date.');
        }
        if ($this->hoursFor($start) === null) {
            $this->fail('date', 'We are closed on that day. Please pick another day.');
        }
        if (! in_array($start->format('H:i'), $this->slotsFor($start), true)) {
            $this->fail('time', 'Please pick one of the times shown.');
        }
        if ($start->isPast()) {
            $this->fail('time', 'That time has already passed.');
        }

        return DB::transaction(function () use ($data, $start, $end, $size, $cfg, $source) {
            // One lock per day: two people booking the same day wait for each other,
            // so the free-table check below cannot be fooled by a simultaneous request.
            DB::select('select pg_advisory_xact_lock(?)', [crc32($start->toDateString())]);

            $tables = $this->pickTables($start, $end, $size);
            if ($tables === null) {
                $this->fail('time', 'Sorry, no table is free at that time. Please try another time.');
            }

            $token = Str::random(40);

            $booking = Booking::create([
                'starts_at' => $start,
                'ends_at' => $end,
                'party_size' => $size,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'special_requests' => $data['special_requests'] ?? null,
                'status' => $source === 'staff' || $size <= $cfg['auto_confirm_up_to'] ? 'confirmed' : 'pending',
                'source' => $source === 'staff' ? 'staff' : 'online',
                'reminder_consent' => (bool) ($data['reminder_consent'] ?? false),
                'deposit_required' => $size >= $cfg['deposit_from'],
                'cancel_token' => $token,
            ]);
            $booking->tables()->attach($tables->pluck('id'));

            // Only the hash is saved. The raw token goes back to the diner in the link.
            $booking->plainCancelToken = $token;

            return $booking;
        });
    }

    /** A diner can cancel through their link until the free cancel window before the booking. */
    public function canDinerCancel(Booking $booking): bool
    {
        if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
            return false;
        }

        $deadline = $booking->starts_at->copy()->subHours(config('restaurant.free_cancel_hours'));

        return now()->lessThanOrEqualTo($deadline);
    }

    /** Free tables for this time slot that seat the party, or null if there are none. */
    private function pickTables(Carbon $start, Carbon $end, int $size): ?Collection
    {
        $busy = DB::table('booking_dining_table as bt')
            ->join('bookings as b', 'b.id', '=', 'bt.booking_id')
            ->whereIn('b.status', Booking::ACTIVE_STATUSES)
            ->where('b.starts_at', '<', $end)
            ->where('b.ends_at', '>', $start)
            ->pluck('bt.dining_table_id');

        $free = DiningTable::whereNotIn('id', $busy)->orderBy('seats')->orderBy('id')->get();

        // 1. Best case: one table, the smallest that fits.
        $single = $free->first(fn ($t) => $t->seats >= $size);
        if ($single) {
            return collect([$single]);
        }

        // 2. Otherwise join free tables, biggest first, until there are enough seats.
        $picked = collect();
        $seats = 0;
        foreach ($free->sortByDesc('seats') as $t) {
            $picked->push($t);
            $seats += $t->seats;
            if ($seats >= $size) {
                return $picked;
            }
        }

        return null;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
