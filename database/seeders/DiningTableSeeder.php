<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use App\Models\Restaurant;
use Illuminate\Database\Seeder;

// Example layout: 12 tables, 40 seats. Replace with the real layout from the owner.
class DiningTableSeeder extends Seeder
{
    public function run(): void
    {
        $restaurantId = Restaurant::where('slug', 'savannah-grill')->value('id');

        foreach (range(1, 4) as $i) {
            DiningTable::create(['restaurant_id' => $restaurantId, 'name' => "T$i", 'seats' => 2]);
        }
        foreach (range(5, 12) as $i) {
            DiningTable::create(['restaurant_id' => $restaurantId, 'name' => "T$i", 'seats' => 4]);
        }
    }
}
