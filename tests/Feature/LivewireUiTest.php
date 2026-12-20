<?php

namespace Tests\Feature;

use App\Livewire\BookingForm;
use App\Livewire\DayBookings;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireUiTest extends TestCase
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

    public function test_confirm_updates_the_row_without_a_page_reload(): void
    {
        $booking = $this->makeBooking(['status' => 'pending']);
        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => today()->toDateString()])
            ->assertSee('Needs approval')
            ->call('confirm', $booking->id)
            ->assertDispatched('toast', message: 'Booking confirmed.', type: 'success')
            ->assertSee('Confirmed')
            ->assertDontSee('Needs approval');

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_cancel_updates_the_row_without_a_page_reload(): void
    {
        $booking = $this->makeBooking();
        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => today()->toDateString()])
            ->assertSee('Cancel')
            ->call('cancel', $booking->id)
            ->assertDispatched('toast', message: 'Booking cancelled. The tables are free again.', type: 'success')
            ->assertSee('Cancelled');

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_mark_deposit_paid_updates_the_row_without_a_page_reload(): void
    {
        $booking = $this->makeBooking([
            'party_size' => 8,
            'deposit_required' => true,
            'deposit_paid' => false,
        ]);
        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => today()->toDateString()])
            ->assertSee('deposit due')
            ->call('deposit', $booking->id)
            ->assertDispatched('toast', message: 'Deposit marked as paid.', type: 'success')
            ->assertSee('deposit paid')
            ->assertDontSee('Mark deposit paid');

        $this->assertTrue($booking->fresh()->deposit_paid);
    }

    public function test_receptionist_cannot_mark_a_deposit_paid_through_livewire(): void
    {
        $booking = $this->makeBooking([
            'party_size' => 8,
            'deposit_required' => true,
            'deposit_paid' => false,
        ]);
        $this->actingAs($this->receptionist());

        Livewire::test(DayBookings::class, ['date' => today()->toDateString()])
            ->call('deposit', $booking->id)
            ->assertStatus(403);

        $this->assertFalse($booking->fresh()->deposit_paid);
    }

    public function test_guest_cannot_confirm_or_cancel_through_livewire(): void
    {
        $booking = $this->makeBooking(['status' => 'pending']);

        Livewire::test(DayBookings::class, ['date' => today()->toDateString()])
            ->call('confirm', $booking->id)
            ->assertStatus(403);

        Livewire::test(DayBookings::class, ['date' => today()->toDateString()])
            ->call('cancel', $booking->id)
            ->assertStatus(403);

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_cancelled_booking_cannot_be_confirmed_and_shows_an_error_toast(): void
    {
        $booking = $this->makeBooking(['status' => 'cancelled']);
        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => today()->toDateString()])
            ->call('confirm', $booking->id)
            ->assertDispatched('toast', message: 'Only pending bookings can be confirmed.', type: 'error');

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_today_shows_a_clear_empty_state(): void
    {
        $this->actingAs($this->owner());

        $this->get('/owner')
            ->assertOk()
            ->assertSee('No bookings yet today');

        Livewire::test(DayBookings::class, [
            'date' => today()->toDateString(),
            'emptyMessage' => 'No bookings yet today',
        ])->assertSee('No bookings yet today');
    }

    public function test_time_list_updates_when_the_date_changes(): void
    {
        Livewire::test(BookingForm::class, ['date' => '2027-01-05'])
            ->assertSee('13:00')
            ->assertDontSee('We are closed on this day.')
            ->set('date', '2027-01-04')
            ->assertSee('We are closed on this day.')
            ->assertDontSee('13:00');
    }

    public function test_time_list_follows_the_opening_hours_of_the_new_date_and_resets_a_gone_time(): void
    {
        // Wednesday 6 January 2027 opens 12:00 to 15:00, so only 12:00 to 13:30 are offered.
        OpeningHour::where('day_of_week', 3)->update(['is_closed' => false, 'opens' => '12:00', 'closes' => '15:00']);

        Livewire::test(BookingForm::class, ['date' => '2027-01-05', 'time' => '19:00'])
            ->assertSee('19:00')
            ->set('date', '2027-01-06')
            ->assertSee('12:00')
            ->assertDontSee('19:00')
            ->assertSet('time', '12:00');
    }

    public function test_time_list_updates_when_the_party_size_changes(): void
    {
        OpeningHour::where('day_of_week', 3)->update(['is_closed' => false, 'opens' => '12:00', 'closes' => '15:00']);

        Livewire::test(BookingForm::class, ['date' => '2027-01-06', 'time' => '13:00'])
            ->set('partySize', 8)
            ->assertSet('partySize', 8)
            ->assertSet('time', '13:00')
            ->assertSee('12:00')
            ->assertSee('13:30');
    }

    public function test_time_list_stays_inside_a_normal_post_form_without_javascript(): void
    {
        $this->get('/r/savannah-grill/book')
            ->assertOk()
            ->assertDontSee('Show times')
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.route('restaurants.booking.store', 'savannah-grill').'"', false)
            ->assertSee('name="date"', false)
            ->assertSee('name="party_size"', false)
            ->assertSee('name="time"', false)
            ->assertSee('wire:model.live="date"', false);
    }
}
