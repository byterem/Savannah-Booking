<?php

namespace Tests\Feature;

use App\Livewire\DayBookings;
use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class BookingStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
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
            'source' => 'online',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => Str::random(40),
        ], $override));
    }

    public function test_confirmed_booking_can_be_seated_then_completed_without_a_reload(): void
    {
        $booking = $this->makeBooking();
        $this->actingAs($this->receptionist());

        Livewire::test(DayBookings::class, ['date' => today()->toDateString(), 'statusActions' => true])
            ->assertSee('Seated')
            ->assertSee('No-show')
            ->call('seat', $booking->id)
            ->assertDispatched('toast', message: 'Booking marked as seated.', type: 'success')
            ->assertSee('Seated')
            ->assertSee('Completed');

        $this->assertSame('seated', $booking->fresh()->status);

        Livewire::test(DayBookings::class, ['date' => today()->toDateString(), 'statusActions' => true])
            ->call('complete', $booking->id)
            ->assertDispatched('toast', message: 'Booking completed. The table is free again.', type: 'success')
            ->assertSee('Completed');

        $this->assertSame('completed', $booking->fresh()->status);
    }

    public function test_no_show_marks_the_booking_and_frees_the_table(): void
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

        $first = Booking::orderBy('id')->firstOrFail();
        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => '2027-01-05', 'statusActions' => true])
            ->call('noShow', $first->id)
            ->assertDispatched('toast', message: 'Booking marked as no-show. The table is free again.', type: 'success')
            ->assertSee('No-show');

        $this->assertSame('no_show', $first->fresh()->status);

        $newBooking = $service->create([
            'date' => '2027-01-05',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'New Guest',
            'phone' => '0700000000',
        ]);

        $this->assertSame('confirmed', $newBooking->status);
    }

    public function test_completed_booking_frees_the_table(): void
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

        $first = Booking::orderBy('id')->firstOrFail();
        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => '2027-01-05', 'statusActions' => true])
            ->call('seat', $first->id)
            ->call('complete', $first->id);

        $this->assertSame('completed', $first->fresh()->status);

        $newBooking = $service->create([
            'date' => '2027-01-05',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'New Guest',
            'phone' => '0700000000',
        ]);

        $this->assertSame('confirmed', $newBooking->status);
    }

    public function test_status_buttons_only_show_on_today_not_on_calendar(): void
    {
        $this->makeBooking();
        $this->actingAs($this->owner());

        $this->get('/owner')
            ->assertOk()
            ->assertSee('wire:click="seat(', false)
            ->assertSee('wire:click="noShow(', false);

        $this->get('/owner/calendar?date='.today()->toDateString())
            ->assertOk()
            ->assertDontSee('wire:click="seat(', false)
            ->assertDontSee('wire:click="noShow(', false);
    }

    public function test_invalid_status_changes_show_an_error_toast(): void
    {
        $pending = $this->makeBooking(['status' => 'pending']);
        $confirmed = $this->makeBooking(['status' => 'confirmed']);
        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => today()->toDateString(), 'statusActions' => true])
            ->call('seat', $pending->id)
            ->assertDispatched('toast', message: 'Only confirmed bookings can be seated.', type: 'error')
            ->call('complete', $confirmed->id)
            ->assertDispatched('toast', message: 'Only seated bookings can be completed.', type: 'error');

        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertSame('confirmed', $confirmed->fresh()->status);
    }

    public function test_guest_cannot_change_status_through_livewire(): void
    {
        $booking = $this->makeBooking();

        Livewire::test(DayBookings::class, ['date' => today()->toDateString(), 'statusActions' => true])
            ->call('seat', $booking->id)
            ->assertStatus(403);

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_http_fallback_routes_change_status(): void
    {
        $booking = $this->makeBooking();
        $receptionist = $this->receptionist();

        $this->actingAs($receptionist)
            ->post(route('owner.bookings.seated', $booking))
            ->assertRedirect(route('owner.today'));
        $this->assertSame('seated', $booking->fresh()->status);

        $this->actingAs($receptionist)
            ->post(route('owner.bookings.completed', $booking))
            ->assertRedirect(route('owner.today'));
        $this->assertSame('completed', $booking->fresh()->status);
    }
}
