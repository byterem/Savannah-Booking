<?php

namespace Tests\Feature;

use App\Jobs\SendOwnerWhatsAppAlert;
use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\OpeningHour;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RestaurantDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restA;

    private Restaurant $restB;

    private User $ownerA;

    private User $ownerB;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restA = Restaurant::firstOrCreate(
            ['slug' => 'savannah-grill'],
            ['name' => 'Savannah Grill', 'cuisine' => 'Grill', 'area' => 'Westlands', 'price_range' => 3, 'is_published' => true, 'owner_whatsapp' => '0711111111']
        );
        $this->restA->update(['owner_whatsapp' => '0711111111', 'is_published' => true]);

        $this->restB = Restaurant::create([
            'name' => 'Harbor Bistro',
            'slug' => 'harbor-bistro',
            'cuisine' => 'Seafood',
            'area' => 'Karen',
            'price_range' => 4,
            'is_published' => true,
            'owner_whatsapp' => '0722222222',
        ]);

        foreach ([$this->restA, $this->restB] as $r) {
            for ($d = 0; $d <= 6; $d++) {
                OpeningHour::withoutGlobalScopes()->updateOrCreate(
                    ['restaurant_id' => $r->id, 'day_of_week' => $d],
                    ['opens' => '11:00', 'closes' => '22:00', 'is_closed' => false]
                );
            }
            DiningTable::withoutGlobalScopes()->create([
                'restaurant_id' => $r->id,
                'name' => 'Table 1',
                'seats' => 4,
            ]);
        }

        $this->ownerA = User::factory()->create(['role' => 'owner', 'restaurant_id' => $this->restA->id]);
        $this->ownerB = User::factory()->create(['role' => 'owner', 'restaurant_id' => $this->restB->id]);
        $this->admin = User::factory()->create(['role' => 'platform_admin', 'restaurant_id' => null]);
    }

    public function test_staff_of_restaurant_a_cannot_see_or_change_restaurant_b_data(): void
    {
        $bookingB = Booking::withoutGlobalScopes()->create([
            'restaurant_id' => $this->restB->id,
            'starts_at' => Carbon::tomorrow()->setTime(19, 0),
            'ends_at' => Carbon::tomorrow()->setTime(20, 30),
            'party_size' => 2,
            'name' => 'Secret Guest B',
            'phone' => '0799999999',
            'status' => 'confirmed',
            'source' => 'online',
            'deposit_required' => false,
            'cancel_token' => Str::random(32),
        ]);

        $blockedB = BlockedDay::withoutGlobalScopes()->create([
            'restaurant_id' => $this->restB->id,
            'date' => Carbon::tomorrow()->addDays(5)->toDateString(),
            'reason' => 'Private B',
        ]);

        $tableB = DiningTable::withoutGlobalScopes()->where('restaurant_id', $this->restB->id)->first();

        // Owner A cannot see booking B in calendar, reports, or CSV
        $this->actingAs($this->ownerA)
            ->get(route('owner.calendar', ['date' => Carbon::tomorrow()->toDateString()]))
            ->assertOk()
            ->assertDontSee('Secret Guest B');

        $csv = $this->actingAs($this->ownerA)
            ->get(route('owner.reports.export', [
                'from' => Carbon::tomorrow()->toDateString(),
                'to' => Carbon::tomorrow()->toDateString(),
                'include_personal' => '1',
            ]))
            ->streamedContent();
        $this->assertStringNotContainsString('Secret Guest B', $csv);

        // Owner A cannot cancel booking B, delete table B, or remove blocked day B
        $this->actingAs($this->ownerA)
            ->post(route('owner.bookings.cancel', $bookingB))
            ->assertNotFound();

        $this->actingAs($this->ownerA)
            ->delete(route('owner.settings.tables.destroy', $tableB))
            ->assertNotFound();

        $this->actingAs($this->ownerA)
            ->delete(route('owner.blocked-days.destroy', $blockedB))
            ->assertNotFound();

        $this->assertSame('confirmed', $bookingB->fresh()->status);
        $this->assertNotNull(DiningTable::withoutGlobalScopes()->find($tableB->id));
        $this->assertNotNull(BlockedDay::withoutGlobalScopes()->find($blockedB->id));
    }

    public function test_hidden_restaurant_returns_404_on_all_public_urls(): void
    {
        $hidden = Restaurant::create([
            'name' => 'Secret Supper Club',
            'slug' => 'secret-supper',
            'cuisine' => 'Fusion',
            'area' => 'Lavington',
            'price_range' => 4,
            'is_published' => false,
        ]);

        $this->get(route('restaurants.show', $hidden->slug))->assertNotFound();
        $this->get(route('restaurants.book', $hidden->slug))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee('Secret Supper Club');
    }

    public function test_legacy_booking_link_redirects_to_restaurant_scoped_url(): void
    {
        $token = Str::random(32);
        Booking::withoutGlobalScopes()->create([
            'restaurant_id' => $this->restB->id,
            'starts_at' => Carbon::tomorrow()->setTime(18, 0),
            'ends_at' => Carbon::tomorrow()->setTime(19, 30),
            'party_size' => 2,
            'name' => 'Legacy Diner',
            'phone' => '0700000000',
            'status' => 'confirmed',
            'source' => 'online',
            'deposit_required' => false,
            'cancel_token' => $token,
        ]);

        $this->get(route('booking.show', $token))
            ->assertStatus(301)
            ->assertRedirect(route('restaurants.booking.show', [
                'slug' => $this->restB->slug,
                'token' => $token,
            ]));
    }

    public function test_two_restaurants_can_book_same_table_name_and_time_with_distinct_locks(): void
    {
        $service = app(BookingService::class);
        $date = Carbon::tomorrow()->toDateString();

        $this->assertNotSame(
            BookingService::lockKey($this->restA->id, $date),
            BookingService::lockKey($this->restB->id, $date),
        );

        $data = [
            'date' => $date,
            'time' => '19:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700111222',
        ];

        $bA = $service->create($data, 'online', $this->restA);
        $bB = $service->create($data, 'online', $this->restB);

        $this->assertSame($this->restA->id, $bA->restaurant_id);
        $this->assertSame($this->restB->id, $bB->restaurant_id);
        $this->assertSame('Table 1', $bA->tables->first()->name);
        $this->assertSame('Table 1', $bB->tables->first()->name);
    }

    public function test_sitemap_lists_only_published_restaurants(): void
    {
        Restaurant::create([
            'name' => 'Hidden Spot',
            'slug' => 'hidden-spot',
            'cuisine' => 'Cafe',
            'area' => 'Karen',
            'price_range' => 1,
            'is_published' => false,
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee($this->restA->slug)
            ->assertSee($this->restB->slug)
            ->assertDontSee('hidden-spot');
    }

    public function test_platform_admin_reserved_slugs_and_cover_image_upload(): void
    {
        Storage::fake('public');

        // Owner cannot access admin area
        $this->actingAs($this->ownerA)
            ->get(route('admin.restaurants.index'))
            ->assertForbidden();

        // Reserved slug refused
        $this->actingAs($this->admin)
            ->post(route('admin.restaurants.store'), [
                'name' => 'Reserved',
                'slug' => 'admin',
                'cuisine' => 'Cafe',
                'area' => 'CBD',
                'price_range' => 2,
                'owner_name' => 'Test Owner',
                'owner_email' => 'owner-new@example.com',
                'owner_password' => 'TempPass123!',
            ])
            ->assertSessionHasErrors('slug');

        // Valid upload stores random name on public disk
        $this->actingAs($this->admin)
            ->post(route('admin.restaurants.store'), [
                'name' => 'Fresh Place',
                'slug' => 'fresh-place',
                'cuisine' => 'Italian',
                'area' => 'Gigiri',
                'price_range' => 3,
                'cover_image' => UploadedFile::fake()->image('cover.jpg'),
                'owner_name' => 'Fresh Owner',
                'owner_email' => 'fresh@example.com',
                'owner_password' => 'TempPass123!',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.restaurants.index'));

        $created = Restaurant::where('slug', 'fresh-place')->firstOrFail();
        $this->assertNotNull($created->cover_image);
        Storage::disk('public')->assertExists($created->cover_image);
    }

    public function test_whatsapp_owner_alert_includes_restaurant_name(): void
    {
        Log::spy();
        config(['services.whatsapp.mode' => 'log']);

        $booking = Booking::withoutGlobalScopes()->create([
            'restaurant_id' => $this->restB->id,
            'starts_at' => Carbon::tomorrow()->setTime(19, 0),
            'ends_at' => Carbon::tomorrow()->setTime(20, 30),
            'party_size' => 2,
            'name' => 'WA Diner',
            'phone' => '0712345678',
            'status' => 'confirmed',
            'source' => 'online',
            'deposit_required' => false,
            'cancel_token' => Str::random(32),
        ]);

        (new SendOwnerWhatsAppAlert($booking->id))->handle();

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
            return $message === 'WhatsApp owner alert (log mode)'
                && str_contains($context['message'], 'Harbor Bistro');
        })->once();
    }

    public function test_must_change_password_redirects_to_password_page(): void
    {
        $tempUser = User::factory()->create([
            'role' => 'owner',
            'restaurant_id' => $this->restA->id,
            'must_change_password' => true,
        ]);

        $this->actingAs($tempUser)
            ->get(route('owner.today'))
            ->assertRedirect(route('password.edit'));
    }
}
