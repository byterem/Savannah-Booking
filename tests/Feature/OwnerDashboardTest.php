<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DiningTableSeeder::class);
    }

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    private function receptionist(): User
    {
        return User::factory()->create(['role' => 'receptionist']);
    }

    private function makeBooking(array $override = []): Booking
    {
        $start = Carbon::today()->setTime(19, 0);

        return Booking::create(array_merge([
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(90),
            'party_size' => 2,
            'name' => 'Test Guest',
            'phone' => '0700000000',
            'status' => 'confirmed',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => Str::random(40),
        ], $override));
    }

    public function test_today_shows_bookings_in_time_order_with_details(): void
    {
        $this->makeBooking([
            'starts_at' => Carbon::today()->setTime(19, 0),
            'ends_at' => Carbon::today()->setTime(20, 30),
            'party_size' => 4,
            'name' => 'Guest B',
            'phone' => '0700000011',
            'status' => 'confirmed',
        ]);
        $this->makeBooking([
            'starts_at' => Carbon::today()->setTime(13, 0),
            'ends_at' => Carbon::today()->setTime(14, 30),
            'party_size' => 6,
            'name' => 'Guest A',
            'phone' => '0700000022',
            'status' => 'pending',
            'deposit_required' => true,
        ]);

        $this->actingAs($this->owner())
            ->get('/owner')
            ->assertOk()
            ->assertSeeInOrder(['1:00 PM', 'Guest A', '7:00 PM', 'Guest B'])
            ->assertSee('6 people')
            ->assertSee('0700000022')
            ->assertSee('Needs approval')
            ->assertSee('Confirmed')
            ->assertSee('deposit due');
    }

    public function test_today_shows_deposit_paid(): void
    {
        $this->makeBooking([
            'party_size' => 8,
            'deposit_required' => true,
            'deposit_paid' => true,
        ]);

        $this->actingAs($this->owner())
            ->get('/owner')
            ->assertOk()
            ->assertSee('deposit paid');
    }

    public function test_calendar_shows_bookings_for_the_picked_date(): void
    {
        $tomorrow = Carbon::tomorrow();

        $this->makeBooking(['name' => 'Today Guest']);
        $this->makeBooking([
            'name' => 'Next Day Guest',
            'starts_at' => $tomorrow->copy()->setTime(18, 0),
            'ends_at' => $tomorrow->copy()->setTime(19, 30),
        ]);

        $this->actingAs($this->receptionist())
            ->get('/owner/calendar?date='.$tomorrow->toDateString())
            ->assertOk()
            ->assertSee('Next Day Guest')
            ->assertDontSee('Today Guest');
    }

    public function test_calendar_rejects_a_bad_date(): void
    {
        $this->actingAs($this->owner())
            ->get('/owner/calendar?date=not-a-date')
            ->assertSessionHasErrors('date');
    }

    public function test_owner_can_confirm_a_pending_booking(): void
    {
        $booking = $this->makeBooking(['status' => 'pending']);

        $this->actingAs($this->owner())
            ->post(route('owner.bookings.confirm', $booking))
            ->assertRedirect(route('owner.today'));

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_cancelled_booking_cannot_be_confirmed(): void
    {
        $booking = $this->makeBooking(['status' => 'cancelled']);

        $this->actingAs($this->owner())
            ->post(route('owner.bookings.confirm', $booking))
            ->assertRedirect(route('owner.today'))
            ->assertSessionHas('error');

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_receptionist_can_confirm_and_cancel(): void
    {
        $pending = $this->makeBooking(['status' => 'pending']);
        $confirmed = $this->makeBooking([
            'status' => 'confirmed',
            'starts_at' => Carbon::today()->setTime(13, 0),
            'ends_at' => Carbon::today()->setTime(14, 30),
        ]);

        $receptionist = $this->receptionist();

        $this->actingAs($receptionist)
            ->post(route('owner.bookings.confirm', $pending))
            ->assertRedirect(route('owner.today'));
        $this->assertSame('confirmed', $pending->fresh()->status);

        $this->actingAs($receptionist)
            ->post(route('owner.bookings.cancel', $confirmed))
            ->assertRedirect(route('owner.today'));
        $this->assertSame('cancelled', $confirmed->fresh()->status);
    }

    public function test_cancelling_a_booking_frees_the_tables(): void
    {
        $service = app(BookingService::class);
        $date = Carbon::now()->next(Carbon::TUESDAY)->toDateString();

        foreach (DiningTable::all() as $i => $table) {
            $service->create([
                'date' => $date,
                'time' => '13:00',
                'party_size' => $table->seats,
                'name' => "Test Guest $i",
                'phone' => '0700000000',
            ]);
        }

        $first = Booking::orderBy('id')->firstOrFail();

        $this->actingAs($this->owner())
            ->post(route('owner.bookings.cancel', $first))
            ->assertRedirect(route('owner.today'));

        $this->assertSame('cancelled', $first->fresh()->status);

        $newBooking = $service->create([
            'date' => $date,
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'New Guest',
            'phone' => '0700000000',
        ]);

        $this->assertSame('confirmed', $newBooking->status);
    }

    public function test_owner_can_mark_a_deposit_as_paid(): void
    {
        $booking = $this->makeBooking([
            'party_size' => 8,
            'deposit_required' => true,
            'deposit_paid' => false,
        ]);

        $this->actingAs($this->owner())
            ->post(route('owner.bookings.deposit', $booking))
            ->assertRedirect(route('owner.today'));

        $this->assertTrue($booking->fresh()->deposit_paid);
    }

    public function test_only_owner_sees_and_uses_the_deposit_paid_button(): void
    {
        $booking = $this->makeBooking([
            'party_size' => 8,
            'deposit_required' => true,
            'deposit_paid' => false,
        ]);

        $this->actingAs($this->owner())
            ->get('/owner')
            ->assertSee('Mark deposit paid');

        $this->actingAs($this->receptionist())
            ->get('/owner')
            ->assertOk()
            ->assertDontSee('Mark deposit paid');

        $this->actingAs($this->receptionist())
            ->post(route('owner.bookings.deposit', $booking))
            ->assertForbidden();

        $this->assertFalse($booking->fresh()->deposit_paid);
    }
}
