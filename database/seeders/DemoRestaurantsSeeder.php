<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use App\Models\OpeningHour;
use App\Models\Restaurant;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoRestaurantsSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoRestaurantsSeeder must not run in production.');
        }

        $samples = [
            ['name' => 'Nyama Terrace', 'slug' => 'nyama-terrace', 'cuisine' => 'Grill & Steakhouse', 'area' => 'Kilimani', 'price_range' => 2, 'about' => 'Charcoal-grilled nyama choma and local sides on a leafy terrace.'],
            ['name' => 'Coastal Spice', 'slug' => 'coastal-spice', 'cuisine' => 'Swahili', 'area' => 'Lavington', 'price_range' => 2, 'about' => 'Slow-cooked biryani, coconut curries, and Swahili seafood classics.'],
            ['name' => 'Verde Kitchen', 'slug' => 'verde-kitchen', 'cuisine' => 'Vegetarian', 'area' => 'Karen', 'price_range' => 3, 'about' => 'Seasonal farm-to-table plates harvested from local Kenyan growers.'],
            ['name' => 'Sakura Nairobi', 'slug' => 'sakura-nairobi', 'cuisine' => 'Japanese', 'area' => 'Westlands', 'price_range' => 4, 'about' => 'Fresh sushi bar, ramen bowls, and robata skewers.'],
            ['name' => 'Trattoria Roma', 'slug' => 'trattoria-roma', 'cuisine' => 'Italian', 'area' => 'Gigiri', 'price_range' => 3, 'about' => 'Wood-fired sourdough pizza and handmade pasta in a relaxed courtyard.'],
            ['name' => 'Kivu Coffee & Bistro', 'slug' => 'kivu-coffee-bistro', 'cuisine' => 'Cafe & Bistro', 'area' => 'Upper Hill', 'price_range' => 1, 'about' => 'Specialty Kenyan coffee, brunch plates, and quick lunch bowls.'],
        ];

        foreach ($samples as $data) {
            $restaurant = Restaurant::firstOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'address' => $data['area'].', Nairobi',
                    'cover_image' => null,
                    'is_published' => true,
                ]),
            );

            if ($restaurant->tables()->count() === 0) {
                for ($i = 1; $i <= 6; $i++) {
                    DiningTable::withoutGlobalScopes()->create([
                        'restaurant_id' => $restaurant->id,
                        'name' => 'Table '.$i,
                        'seats' => $i <= 4 ? 4 : 6,
                    ]);
                }
            }

            if ($restaurant->openingHours()->count() === 0) {
                foreach (range(0, 6) as $day) {
                    OpeningHour::withoutGlobalScopes()->create([
                        'restaurant_id' => $restaurant->id,
                        'day_of_week' => $day,
                        'opens' => $day === 1 ? null : '11:00',
                        'closes' => $day === 1 ? null : '22:00',
                        'is_closed' => $day === 1,
                    ]);
                }
            }
        }
    }
}
