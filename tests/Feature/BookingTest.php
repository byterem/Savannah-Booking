<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Tests send more than 10 requests from one IP, which hits the route throttle.
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(DiningTableSeeder::class); // 12 tables, 40 seats
    }

    private function tuesday(): string
    {
        return Carbon::now()->next(Carbon::TUESDAY)->toDateString();
    }

    private function book(array $override = [])
    {
        return $this->post('/r/savannah-grill/book', array_merge([
            'date' => $this->tuesday(),
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ], $override));
    }

    public function test_party_of_four_is_confirmed_automatically(): void
    {
        $this->book(['party_size' => 4])->assertRedirect();
        $this->assertSame('confirmed', Booking::first()->status);
    }

    public function test_party_of_six_waits_for_the_owner(): void
    {
        $this->book(['party_size' => 6]);
        $this->assertSame('pending', Booking::first()->status);
    }

    public function test_party_of_eight_needs_a_deposit(): void
    {
        $this->book(['party_size' => 8]);
        $this->assertTrue(Booking::first()->deposit_required);
    }

    public function test_group_of_twelve_joins_tables(): void
    {
        $this->book(['party_size' => 12])->assertRedirect();
        $this->assertGreaterThan(1, Booking::first()->tables()->count());
    }

    public function test_group_of_thirteen_is_refused(): void
    {
        $this->book(['party_size' => 13])->assertSessionHasErrors('party_size');
    }

    public function test_monday_is_refused(): void
    {
        $monday = Carbon::now()->next(Carbon::MONDAY)->toDateString();
        $this->book(['date' => $monday])->assertSessionHasErrors('date');
    }

    public function test_bad_phone_is_refused(): void
    {
        $this->book(['phone' => '12345'])->assertSessionHasErrors('phone');
    }

    public function test_late_slot_that_runs_past_closing_is_refused(): void
    {
        $this->book(['time' => '21:30'])->assertSessionHasErrors('time');
    }

    public function test_two_guests_cannot_take_the_same_table(): void
    {
        // 12 tables: fill them all at 13:00 with parties of 2 to 4.
        foreach (DiningTable::all() as $i => $t) {
            $this->book(['party_size' => $t->seats === 2 ? 2 : 4, 'name' => "G$i"])->assertRedirect();
        }
        $this->book(['name' => 'Late one'])->assertSessionHasErrors('time');
        $this->assertSame(12, Booking::count());
    }

    public function test_overlapping_booking_inside_90_minutes_is_blocked(): void
    {
        foreach (DiningTable::all() as $i => $t) {
            $this->book(['time' => '13:00', 'party_size' => 2, 'name' => "G$i"]);
        }
        $this->book(['time' => '14:00'])->assertSessionHasErrors('time'); // still held until 14:30
        $this->book(['time' => '14:30'])->assertRedirect();               // free again
    }

    public function test_cancelled_booking_frees_the_table(): void
    {
        foreach (DiningTable::all() as $i => $t) {
            $this->book(['party_size' => 2, 'name' => "G$i"]);
        }
        Booking::first()->update(['status' => 'cancelled']);
        $this->book(['name' => 'New guest'])->assertRedirect();
    }
}
