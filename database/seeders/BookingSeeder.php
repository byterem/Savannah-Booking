<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\Restaurant;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookingSeeder extends Seeder
{
    /**
     * Dummy reservations across the open days of the week.
     */
    public function run(): void
    {
        $restaurant = Restaurant::where('slug', 'savannah-grill')->firstOrFail();
        $restaurantId = $restaurant->id;

        $tables = DiningTable::withoutGlobalScopes()
            ->where('restaurant_id', $restaurantId)
            ->get()
            ->sortBy('seats')
            ->values();

        $bookings = [
            [
                'starts_at' => Carbon::create(2026, 12, 20, 12, 0, 0, 'Africa/Nairobi'),
                'party_size' => 2,
                'name' => 'John Walker',
                'phone' => '+254 700 000 001',
                'status' => 'confirmed',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 20, 15, 0, 0, 'Africa/Nairobi'),
                'party_size' => 4,
                'name' => 'Emily Carter',
                'phone' => '+254 700 000 002',
                'status' => 'pending',
                'source' => 'online',
                'special_requests' => 'Window seat, please.',
                'reminder_channel' => 'whatsapp',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 20, 19, 30, 0, 'Africa/Nairobi'),
                'party_size' => 6,
                'name' => 'Robert Miller',
                'phone' => '+254 700 000 003',
                'status' => 'seated',
                'source' => 'staff',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => true,
                'deposit_paid' => true,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 22, 11, 0, 0, 'Africa/Nairobi'),
                'party_size' => 2,
                'name' => 'Sarah Omondi',
                'phone' => '+254 700 000 004',
                'status' => 'confirmed',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 22, 13, 30, 0, 'Africa/Nairobi'),
                'party_size' => 4,
                'name' => 'David Ochieng',
                'phone' => '+254 700 000 005',
                'status' => 'cancelled',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 22, 20, 0, 0, 'Africa/Nairobi'),
                'party_size' => 2,
                'name' => 'Grace Njeri',
                'phone' => '+254 700 000 006',
                'status' => 'pending',
                'source' => 'online',
                'special_requests' => 'Quiet corner.',
                'reminder_channel' => 'whatsapp',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 23, 12, 0, 0, 'Africa/Nairobi'),
                'party_size' => 2,
                'name' => 'Michael Kipruto',
                'phone' => '+254 700 000 007',
                'status' => 'confirmed',
                'source' => 'online',
                'special_requests' => 'Anniversary dinner.',
                'reminder_channel' => 'whatsapp',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 23, 14, 0, 0, 'Africa/Nairobi'),
                'party_size' => 4,
                'name' => 'Faith Wanjiku',
                'phone' => '+254 700 000 008',
                'status' => 'pending',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 23, 19, 0, 0, 'Africa/Nairobi'),
                'party_size' => 8,
                'name' => 'James Mwangi',
                'phone' => '+254 700 000 009',
                'status' => 'confirmed',
                'source' => 'staff',
                'special_requests' => 'Large group, please push tables together.',
                'reminder_channel' => 'none',
                'deposit_required' => true,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 24, 12, 0, 0, 'Africa/Nairobi'),
                'party_size' => 2,
                'name' => 'Peter Kamau',
                'phone' => '+254 700 000 010',
                'status' => 'confirmed',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 24, 19, 0, 0, 'Africa/Nairobi'),
                'party_size' => 4,
                'name' => 'Mercy Akinyi',
                'phone' => '+254 700 000 011',
                'status' => 'confirmed',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'whatsapp',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 25, 13, 0, 0, 'Africa/Nairobi'),
                'party_size' => 4,
                'name' => 'Daniel Otieno',
                'phone' => '+254 700 000 012',
                'status' => 'seated',
                'source' => 'staff',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 26, 11, 0, 0, 'Africa/Nairobi'),
                'party_size' => 2,
                'name' => 'Sharon Chebet',
                'phone' => '+254 700 000 013',
                'status' => 'pending',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 26, 14, 0, 0, 'Africa/Nairobi'),
                'party_size' => 6,
                'name' => 'Victor Kiprotich',
                'phone' => '+254 700 000 014',
                'status' => 'confirmed',
                'source' => 'online',
                'special_requests' => 'High chair for toddler.',
                'reminder_channel' => 'whatsapp',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 27, 12, 0, 0, 'Africa/Nairobi'),
                'party_size' => 3,
                'name' => 'Irene Bosibori',
                'phone' => '+254 700 000 015',
                'status' => 'pending',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
            [
                'starts_at' => Carbon::create(2026, 12, 27, 19, 0, 0, 'Africa/Nairobi'),
                'party_size' => 4,
                'name' => 'Brian Kipkoech',
                'phone' => '+254 700 000 016',
                'status' => 'confirmed',
                'source' => 'online',
                'special_requests' => null,
                'reminder_channel' => 'none',
                'deposit_required' => false,
                'deposit_paid' => false,
            ],
        ];

        foreach ($bookings as $data) {
            $start = $data['starts_at'];
            $seats = 0;
            $picked = collect();

            foreach ($tables as $table) {
                if ($seats >= $data['party_size']) {
                    break;
                }
                $picked->push($table);
                $seats += $table->seats;
            }

            if ($seats < $data['party_size'] && $tables->isNotEmpty()) {
                $picked = $tables;
            }

            $booking = Booking::create([
                'restaurant_id' => $restaurantId,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes(90),
                'party_size' => $data['party_size'],
                'name' => $data['name'],
                'phone' => $data['phone'],
                'status' => $data['status'],
                'source' => $data['source'],
                'special_requests' => $data['special_requests'],
                'reminder_channel' => $data['reminder_channel'],
                'deposit_required' => $data['deposit_required'],
                'deposit_paid' => $data['deposit_paid'],
                'cancel_token' => Str::random(40),
            ]);

            $booking->tables()->attach($picked->pluck('id'));
        }
    }
}
