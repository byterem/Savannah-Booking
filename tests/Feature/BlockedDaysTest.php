<?php

namespace Tests\Feature;

use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BlockedDaysTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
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

    private function makeBooking(string $date, array $override = []): Booking
    {
        $start = Carbon::parse($date.' 13:00');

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

    public function test_owner_can_block_a_day_with_a_reason(): void
    {
        $this->actingAs($this->owner())
            ->post(route('owner.blocked-days.store'), [
                'date' => '2027-01-12',
                'reason' => 'Private event',
            ])
            ->assertRedirect(route('owner.calendar', ['date' => '2027-01-12']))
            ->assertSessionHas('success');

        $block = BlockedDay::firstOrFail();
        $this->assertSame('2027-01-12', $block->date->toDateString());
        $this->assertSame('Private event', $block->reason);

        $this->actingAs($this->owner())
            ->get('/owner/calendar?date=2027-01-12')
            ->assertOk()
            ->assertSee('This day is blocked: Private event.');
    }

    public function test_owner_can_remove_a_block(): void
    {
        $block = BlockedDay::create(['date' => '2027-01-12', 'reason' => 'Private event']);

        $this->actingAs($this->owner())
            ->delete(route('owner.blocked-days.destroy', $block))
            ->assertRedirect(route('owner.calendar', ['date' => '2027-01-12']))
            ->assertSessionHas('success');

        $this->assertSame(0, BlockedDay::count());
    }

    public function test_receptionist_cannot_block_or_remove_a_day(): void
    {
        $receptionist = $this->receptionist();
        $block = BlockedDay::create(['date' => '2027-01-12', 'reason' => 'Private event']);

        $this->actingAs($receptionist)
            ->post(route('owner.blocked-days.store'), [
                'date' => '2027-01-19',
                'reason' => 'Test reason',
            ])
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->delete(route('owner.blocked-days.destroy', $block))
            ->assertForbidden();

        $this->assertSame(1, BlockedDay::count());
        $this->assertSame('2027-01-12', BlockedDay::firstOrFail()->date->toDateString());

        $this->actingAs($receptionist)
            ->get('/owner/calendar')
            ->assertOk()
            ->assertDontSee('Block this day')
            ->assertDontSee('Block a day');
    }

    public function test_guest_cannot_block_a_day(): void
    {
        $this->post(route('owner.blocked-days.store'), ['date' => '2027-01-12'])
            ->assertRedirect('/login');

        $this->assertSame(0, BlockedDay::count());
    }

    public function test_booking_on_a_blocked_day_is_refused(): void
    {
        BlockedDay::create(['date' => '2027-01-12', 'reason' => 'Private event']);

        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-12',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ])->assertSessionHasErrors('date');

        $this->assertSame(0, Booking::count());
    }

    public function test_booking_service_refuses_a_blocked_day(): void
    {
        BlockedDay::create(['date' => '2027-01-12']);

        $this->expectException(ValidationException::class);

        app(BookingService::class)->create([
            'date' => '2027-01-12',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ]);
    }

    public function test_other_days_can_still_be_booked_when_one_day_is_blocked(): void
    {
        BlockedDay::create(['date' => '2027-01-12']);

        $booking = app(BookingService::class)->create([
            'date' => '2027-01-13',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ]);

        $this->assertSame('confirmed', $booking->status);
    }

    public function test_blocking_a_day_with_bookings_shows_a_warning_and_keeps_them(): void
    {
        $booking = $this->makeBooking('2027-01-12');

        $this->actingAs($this->owner())
            ->post(route('owner.blocked-days.store'), [
                'date' => '2027-01-12',
                'reason' => 'Private event',
            ])
            ->assertRedirect(route('owner.calendar', ['date' => '2027-01-12']));

        $this->actingAs($this->owner())
            ->get('/owner/calendar?date=2027-01-12')
            ->assertOk()
            ->assertSee('These bookings are still on this day. They are not cancelled.')
            ->assertSee('Test Guest')
            ->assertSee('0700000000');

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_blocking_a_day_twice_shows_a_message(): void
    {
        BlockedDay::create(['date' => '2027-01-12']);

        $this->actingAs($this->owner())
            ->post(route('owner.blocked-days.store'), ['date' => '2027-01-12'])
            ->assertRedirect(route('owner.calendar', ['date' => '2027-01-12']))
            ->assertSessionHas('error');

        $this->assertSame(1, BlockedDay::count());
    }
}
