<?php

namespace Tests\Feature;

use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class StaffBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(DiningTableSeeder::class);
        Carbon::setTestNow('2027-01-05 09:00:00'); // Tuesday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    private function receptionist(): User
    {
        return User::factory()->create(['role' => 'receptionist']);
    }

    private function staffBooking(array $override = [])
    {
        return $this->post(route('owner.bookings.store'), array_merge([
            'date' => '2027-01-05',
            'time' => '13:00',
            'party_size' => 4,
            'name' => 'Phone Guest',
            'phone' => '0700000000',
        ], $override));
    }

    public function test_owner_adds_a_booking_and_it_is_confirmed_straight_away(): void
    {
        $this->actingAs($this->owner())
            ->post(route('owner.bookings.store'), [
                'date' => '2027-01-05',
                'time' => '13:00',
                'party_size' => 8,
                'name' => 'Phone Guest',
                'phone' => '0700000000',
            ])
            ->assertRedirect(route('owner.today'))
            ->assertSessionHas('success');

        $booking = Booking::firstOrFail();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('staff', $booking->source);
        $this->assertTrue($booking->deposit_required);
        $this->assertGreaterThan(0, $booking->tables()->count());
        $this->assertTrue($booking->ends_at->equalTo($booking->starts_at->copy()->addMinutes(90)));
    }

    public function test_receptionist_adds_a_large_party_and_it_is_confirmed(): void
    {
        $this->actingAs($this->receptionist())
            ->post(route('owner.bookings.store'), [
                'date' => '2027-01-05',
                'time' => '19:00',
                'party_size' => 10,
                'name' => 'WhatsApp Guest',
                'phone' => '0711111111',
            ])
            ->assertRedirect(route('owner.today'));

        $booking = Booking::firstOrFail();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('staff', $booking->source);
    }

    public function test_online_booking_is_marked_online_and_still_waits_for_approval(): void
    {
        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-05',
            'time' => '13:00',
            'party_size' => 6,
            'name' => 'Online Guest',
            'phone' => '0700000000',
        ])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertSame('online', $booking->source);
        $this->assertSame('pending', $booking->status);
    }

    public function test_staff_can_open_the_add_booking_form_and_guests_cannot(): void
    {
        $this->actingAs($this->receptionist())
            ->get(route('owner.bookings.create'))
            ->assertOk()
            ->assertSee('Add booking')
            ->assertSee('name="special_requests"', false);

        auth()->logout();

        $this->get(route('owner.bookings.create'))->assertRedirect(route('login'));
        $this->post(route('owner.bookings.store'), [])->assertRedirect(route('login'));
    }

    public function test_staff_booking_refuses_a_blocked_day(): void
    {
        BlockedDay::create(['date' => '2027-01-05', 'reason' => 'Private event']);

        $this->actingAs($this->owner())
            ->from(route('owner.bookings.create'))
            ->staffBooking()
            ->assertSessionHasErrors('date');

        $this->assertSame(0, Booking::count());
    }

    public function test_staff_booking_refuses_a_closed_day(): void
    {
        $this->actingAs($this->owner())
            ->stormBooking('2027-01-04')
            ->assertSessionHasErrors('date');

        $this->assertSame(0, Booking::count());
    }

    private function stormBooking(string $date)
    {
        return $this->from(route('owner.bookings.create'))
            ->staffBooking(['date' => $date]);
    }

    public function test_staff_booking_refuses_a_time_past_closing_and_a_bad_party_size(): void
    {
        $this->actingAs($this->owner());

        $this->from(route('owner.bookings.create'))
            ->staffBooking(['time' => '21:30'])
            ->assertSessionHasErrors('time');

        $this->from(route('owner.bookings.create'))
            ->staffBooking(['party_size' => 13])
            ->assertSessionHasErrors('party_size');

        $this->assertSame(0, Booking::count());
    }

    public function test_staff_booking_follows_the_table_and_90_minute_rules(): void
    {
        $service = app(BookingService::class);
        foreach (DiningTable::all() as $i => $table) {
            $service->create([
                'date' => '2027-01-05',
                'time' => '13:00',
                'party_size' => 2,
                'name' => "Guest $i",
                'phone' => '0700000000',
            ]);
        }

        $this->actingAs($this->owner());

        // All 12 tables are held until 14:30.
        $this->from(route('owner.bookings.create'))
            ->staffBooking(['time' => '14:00'])
            ->assertSessionHasErrors('time');

        // Free again at 14:30.
        $this->staffBooking(['time' => '14:30'])->assertRedirect(route('owner.today'));
        $this->assertSame(13, Booking::count());
    }

    public function test_today_shows_the_source_label(): void
    {
        $this->actingAs($this->owner());

        $this->staffBooking(['name' => 'Staff Guest'])->assertRedirect(route('owner.today'));

        $this->get('/owner')
            ->assertOk()
            ->assertSee('Source: Staff')
            ->assertSee('Add booking');
    }

    public function test_validation_errors_show_clear_messages_on_the_staff_form(): void
    {
        $this->actingAs($this->owner())
            ->from(route('owner.bookings.create'))
            ->staffBooking(['phone' => '12345'])
            ->assertSessionHasErrors('phone');
    }
}
