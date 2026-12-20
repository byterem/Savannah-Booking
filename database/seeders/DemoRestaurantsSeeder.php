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
            ['name' => 'Nyama Terrace', 'slug' => 'nyama-terrace', 'cuisine' => 'Grill & Steakhouse', 'area' => 'Kilimani', 'price_range' => 2, 'about' => 'Charcoal-grilled nyama choma and local sides on a leafy terrace.', 'cover_image' => 'https://images.unsplash.com/photo-1529216726098-3017e7c3f34a?w=800&h=600&fit=crop'],
            ['name' => 'Coastal Spice', 'slug' => 'coastal-spice', 'cuisine' => 'Swahili', 'area' => 'Lavington', 'price_range' => 2, 'about' => 'Slow-cooked biryani, coconut curries, and Swahili seafood classics.', 'cover_image' => 'https://images.unsplash.com/photo-1519708227418-c8fd9a32b7a2?w=800&h=600&fit=crop'],
            ['name' => 'Verde Kitchen', 'slug' => 'verde-kitchen', 'cuisine' => 'Vegetarian', 'area' => 'Karen', 'price_range' => 3, 'about' => 'Seasonal farm-to-table plates harvested from local Kenyan growers.', 'cover_image' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=800&h=600&fit=crop'],
            ['name' => 'Sakura Nairobi', 'slug' => 'sakura-nairobi', 'cuisine' => 'Japanese', 'area' => 'Westlands', 'price_range' => 4, 'about' => 'Fresh sushi bar, ramen bowls, and robata skewers.', 'cover_image' => 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=800&h=600&fit=crop'],
            ['name' => 'Trattoria Roma', 'slug' => 'trattoria-roma', 'cuisine' => 'Italian', 'area' => 'Gigiri', 'price_range' => 3, 'about' => 'Wood-fired sourdough pizza and handmade pasta in a relaxed courtyard.', 'cover_image' => 'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=800&h=600&fit=crop'],
            ['name' => 'Kivu Coffee & Bistro', 'slug' => 'kivu-coffee-bistro', 'cuisine' => 'Cafe & Bistro', 'area' => 'Upper Hill', 'price_range' => 1, 'about' => 'Specialty Kenyan coffee, brunch plates, and quick lunch bowls.', 'cover_image' => 'https://images.unsplash.com/photo-1509042353770-64717ebcd98f?w=800&h=600&fit=crop'],
        ];

        foreach ($samples as $data) {
            $restaurant = Restaurant::firstOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'address' => $data['area'].', Nairobi',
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

        Restaurant::where('slug', 'savannah-grill')->update([
            'cover_image' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=800&h=600&fit=crop',
        ]);
    }
}
