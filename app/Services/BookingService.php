<?php

namespace App\Services;

use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\DiningTable;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** Time slots a diner can pick, e.g. 11:00 ... 20:30 (last one still ends by closing). */
    public function slots(): array
    {
        $cfg = config('restaurant');
        $slot = Carbon::createFromFormat('H:i', $cfg['opens']);
        $close = Carbon::createFromFormat('H:i', $cfg['closes']);
        $slots = [];
        while ($slot->copy()->addMinutes($cfg['hold_minutes'])->lte($close)) {
            $slots[] = $slot->format('H:i');
            $slot->addMinutes($cfg['slot_step_minutes']);
        }
        return $slots;
    }

    public function create(array $data): Booking
    {
        $cfg = config('restaurant');
        $start = Carbon::parse($data['date'] . ' ' . $data['time']);
        $end = $start->copy()->addMinutes($cfg['hold_minutes']);
        $size = (int) $data['party_size'];

        if (BlockedDay::where('date', $start->toDateString())->exists()) {
            $this->fail('date', 'Sorry, that day is not available for bookings. Please pick another date.');
        }
        if (! in_array($start->dayOfWeek, $cfg['open_days'], true)) {
            $this->fail('date', 'We are closed on that day. Please pick Tuesday to Sunday.');
        }
        if (! in_array($start->format('H:i'), $this->slots(), true)) {
            $this->fail('time', 'Please pick one of the times shown.');
        }
        if ($start->isPast()) {
            $this->fail('time', 'That time has already passed.');
        }

        return DB::transaction(function () use ($data, $start, $end, $size, $cfg) {
            // One lock per day: two people booking the same day wait for each other,
            // so the free-table check below cannot be fooled by a simultaneous request.
            DB::select('select pg_advisory_xact_lock(?)', [crc32($start->toDateString())]);

            $tables = $this->pickTables($start, $end, $size);
            if ($tables === null) {
                $this->fail('time', 'Sorry, no table is free at that time. Please try another time.');
            }

            $booking = Booking::create([
                'starts_at' => $start,
                'ends_at' => $end,
                'party_size' => $size,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'status' => $size <= $cfg['auto_confirm_up_to'] ? 'confirmed' : 'pending',
                'deposit_required' => $size >= $cfg['deposit_from'],
                'cancel_token' => Str::random(40),
            ]);
            $booking->tables()->attach($tables->pluck('id'));

            return $booking;
        });
    }

    /** A diner can cancel through their link until the free cancel window before the booking. */
    public function canDinerCancel(Booking $booking): bool
    {
        if ($booking->status === 'cancelled') {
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
            ->where('b.status', '!=', 'cancelled')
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
