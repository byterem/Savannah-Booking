<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class DinerCancelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(DiningTableSeeder::class); // 12 tables, 40 seats
    }

    // Tuesday 5 January 2027, 15:00 booking. Free cancel deadline: 12:00.
    private function bookAt15(): Booking
    {
        return app(BookingService::class)->create([
            'date' => '2027-01-05',
            'time' => '15:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ]);
    }

    public function test_cancel_button_shows_more_than_three_hours_before(): void
    {
        Carbon::setTestNow('2027-01-05 11:00:00');
        $booking = $this->bookAt15();

        $this->get('/booking/'.$booking->cancel_token)
            ->assertOk()
            ->assertSee('Cancel booking')
            ->assertDontSee('Please call us to change this booking.');
    }

    public function test_diner_can_cancel_four_hours_before_and_tables_are_freed(): void
    {
        Carbon::setTestNow('2027-01-05 11:00:00');
        $service = app(BookingService::class);

        // Fill all 12 tables at 15:00.
        foreach (DiningTable::all() as $i => $table) {
            $service->create([
                'date' => '2027-01-05',
                'time' => '15:00',
                'party_size' => $table->seats,
                'name' => "Test Guest $i",
                'phone' => '0700000000',
            ]);
        }

        $first = Booking::orderBy('id')->firstOrFail();

        $this->post('/booking/'.$first->cancel_token.'/cancel')
            ->assertRedirect('/booking/'.$first->cancel_token)
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $first->fresh()->status);

        // A new booking at the same time now gets a table.
        $newBooking = $service->create([
            'date' => '2027-01-05',
            'time' => '15:00',
            'party_size' => 2,
            'name' => 'New Guest',
            'phone' => '0700000000',
        ]);

        $this->assertSame('confirmed', $newBooking->status);
    }

    public function test_cancel_is_refused_two_hours_before(): void
    {
        Carbon::setTestNow('2027-01-05 11:00:00');
        $booking = $this->bookAt15();

        Carbon::setTestNow('2027-01-05 13:00:00');

        $this->get('/booking/'.$booking->cancel_token)
            ->assertOk()
            ->assertDontSee('Cancel booking')
            ->assertSee('Please call us to change this booking.');

        $this->post('/booking/'.$booking->cancel_token.'/cancel')
            ->assertRedirect('/booking/'.$booking->cancel_token)
            ->assertSessionHas('error', 'Please call us to change this booking.');

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_free_cancel_window_comes_from_config(): void
    {
        Carbon::setTestNow('2027-01-05 11:00:00');
        $booking = $this->bookAt15();

        config(['restaurant.free_cancel_hours' => 5]);
        Carbon::setTestNow('2027-01-05 11:30:00'); // 3.5 hours before

        $this->post('/booking/'.$booking->cancel_token.'/cancel')
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_cancelling_twice_does_not_break(): void
    {
        Carbon::setTestNow('2027-01-05 11:00:00');
        $booking = $this->bookAt15();

        $this->post('/booking/'.$booking->cancel_token.'/cancel')->assertRedirect();
        $this->post('/booking/'.$booking->cancel_token.'/cancel')
            ->assertRedirect('/booking/'.$booking->cancel_token)
            ->assertSessionHas('status', 'This booking is already cancelled.');

        $this->assertSame('cancelled', $booking->fresh()->status);

        $this->get('/booking/'.$booking->cancel_token)
            ->assertOk()
            ->assertSee('This booking is cancelled.')
            ->assertDontSee('Cancel booking');
    }

    public function test_wrong_token_is_not_found(): void
    {
        Carbon::setTestNow('2027-01-05 11:00:00');
        $this->bookAt15();

        $this->get('/booking/wrong-token')->assertNotFound();
        $this->post('/booking/wrong-token/cancel')->assertNotFound();

        $this->assertSame('confirmed', Booking::firstOrFail()->status);
    }
}
