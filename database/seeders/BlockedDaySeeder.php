<?php

namespace Database\Seeders;

use App\Models\BlockedDay;
use App\Models\Restaurant;
use Illuminate\Database\Seeder;

class BlockedDaySeeder extends Seeder
{
    public function run(): void
    {
        $restaurantId = Restaurant::where('slug', 'savannah-grill')->value('id');

        $days = [
            ['date' => '2026-12-28', 'reason' => 'Closed for maintenance.'],
            ['date' => '2026-12-31', 'reason' => "New Year's Eve - private event."],
            ['date' => '2027-01-02', 'reason' => 'Fully booked - private hire.'],
        ];

        foreach ($days as $day) {
            BlockedDay::create([
                'restaurant_id' => $restaurantId,
                'date' => $day['date'],
                'reason' => $day['reason'],
            ]);
        }
    }
}
