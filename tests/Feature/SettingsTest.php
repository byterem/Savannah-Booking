<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\OpeningHour;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SettingsTest extends TestCase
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

    /** Valid hours payload for the settings form: every day 11:00-22:00 except Monday closed. */
    private function hoursPayload(array $override = []): array
    {
        $hours = [];
        foreach ([0, 1, 2, 3, 4, 5, 6] as $day) {
            $hours[$day] = $day === 1
                ? ['closed' => '1', 'opens' => '', 'closes' => '']
                : ['closed' => '0', 'opens' => '11:00', 'closes' => '22:00'];
        }

        foreach ($override as $day => $values) {
            $hours[$day] = array_merge($hours[$day], $values);
        }

        return ['hours' => $hours];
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

    public function test_migration_seeds_current_opening_hours(): void
    {
        $this->assertSame(7, OpeningHour::count());

        $monday = OpeningHour::where('day_of_week', 1)->firstOrFail();
        $this->assertTrue($monday->is_closed);

        $tuesday = OpeningHour::where('day_of_week', 2)->firstOrFail();
        $this->assertFalse($tuesday->is_closed);
        $this->assertSame('11:00', $tuesday->opens);
        $this->assertSame('22:00', $tuesday->closes);

        $this->assertSame('Open Tuesday to Sunday, 11:00 to 22:00', OpeningHour::summary());
    }

    public function test_owner_can_open_settings_page(): void
    {
        $this->actingAs($this->owner())
            ->get('/owner/settings')
            ->assertOk()
            ->assertSee('Opening hours')
            ->assertSee('Tables');
    }

    public function test_changing_hours_changes_the_available_times(): void
    {
        // Tuesday 12 January 2027: change to 12:00-15:00.
        $this->actingAs($this->owner())
            ->put(route('owner.settings.hours.update'), $this->hoursPayload([
                2 => ['closed' => '0', 'opens' => '12:00', 'closes' => '15:00'],
            ]))
            ->assertRedirect(route('owner.settings'))
            ->assertSessionHas('success');

        $service = app(BookingService::class);
        $tuesday = Carbon::parse('2027-01-12');

        // Last slot ends by closing: 13:30 + 90 min = 15:00.
        $this->assertSame(['12:00', '12:30', '13:00', '13:30'], $service->slotsFor($tuesday));

        $booking = $service->create([
            'date' => '2027-01-12',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ]);
        $this->assertSame('confirmed', $booking->status);

        // 19:00 is no longer offered.
        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-12',
            'time' => '19:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ])->assertSessionHasErrors('time');

        // The booking form shows the new times for that date.
        $this->get('/r/savannah-grill/book?date=2027-01-12')
            ->assertOk()
            ->assertSee('13:00')
            ->assertDontSee('19:00');
    }

    public function test_closed_day_is_refused_when_booking(): void
    {
        // Close Tuesday 12 January 2027.
        $this->actingAs($this->owner())
            ->put(route('owner.settings.hours.update'), $this->hoursPayload([
                2 => ['closed' => '1', 'opens' => '', 'closes' => ''],
            ]))
            ->assertSessionHas('success');

        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-12',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ])->assertSessionHasErrors('date');

        $this->assertSame(0, Booking::count());

        $this->get('/r/savannah-grill/book?date=2027-01-12')
            ->assertOk()
            ->assertSee('We are closed on this day.');

        $this->expectException(ValidationException::class);
        app(BookingService::class)->create([
            'date' => '2027-01-12',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ]);
    }

    public function test_hours_form_refuses_closing_before_opening(): void
    {
        $this->actingAs($this->owner())
            ->put(route('owner.settings.hours.update'), $this->hoursPayload([
                2 => ['closed' => '0', 'opens' => '12:00', 'closes' => '11:00'],
            ]))
            ->assertSessionHasErrors('hours.2.closes');
    }

    public function test_owner_can_add_rename_change_seats_and_remove_a_table(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->post(route('owner.settings.tables.store'), ['name' => 'Test Table 13', 'seats' => 6])
            ->assertRedirect(route('owner.settings'))
            ->assertSessionHas('success');

        $table = DiningTable::where('name', 'Test Table 13')->firstOrFail();
        $this->assertSame(6, $table->seats);

        $this->actingAs($owner)
            ->put(route('owner.settings.tables.update', $table), ['name' => 'Test Table 14', 'seats' => 8])
            ->assertRedirect(route('owner.settings'))
            ->assertSessionHas('success');

        $table->refresh();
        $this->assertSame('Test Table 14', $table->name);
        $this->assertSame(8, $table->seats);

        $this->actingAs($owner)
            ->delete(route('owner.settings.tables.destroy', $table))
            ->assertRedirect(route('owner.settings'))
            ->assertSessionHas('success');

        $this->assertNull(DiningTable::find($table->id));
    }

    public function test_table_with_future_bookings_cannot_be_deleted(): void
    {
        $table = DiningTable::firstOrFail();
        $booking = $this->makeBooking(Carbon::tomorrow()->toDateString());
        $booking->tables()->attach($table->id);

        $this->actingAs($this->owner())
            ->delete(route('owner.settings.tables.destroy', $table))
            ->assertRedirect(route('owner.settings'))
            ->assertSessionHas('error');

        $this->assertNotNull(DiningTable::find($table->id));
    }

    public function test_table_with_only_cancelled_bookings_can_be_deleted(): void
    {
        $table = DiningTable::firstOrFail();
        $booking = $this->makeBooking(Carbon::tomorrow()->toDateString(), ['status' => 'cancelled']);
        $booking->tables()->attach($table->id);

        $this->actingAs($this->owner())
            ->delete(route('owner.settings.tables.destroy', $table))
            ->assertRedirect(route('owner.settings'))
            ->assertSessionHas('success');

        $this->assertNull(DiningTable::find($table->id));
    }

    public function test_receptionist_cannot_open_settings_or_change_anything(): void
    {
        $receptionist = $this->receptionist();
        $table = DiningTable::firstOrFail();

        $this->actingAs($receptionist)->get('/owner/settings')->assertForbidden();

        $this->actingAs($receptionist)
            ->put(route('owner.settings.hours.update'), $this->hoursPayload())
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->post(route('owner.settings.tables.store'), ['name' => 'Test Table 99', 'seats' => 4])
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->put(route('owner.settings.tables.update', $table), ['name' => 'Test Name', 'seats' => 9])
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->delete(route('owner.settings.tables.destroy', $table))
            ->assertForbidden();

        $this->assertSame(6, OpeningHour::where('opens', '11:00')->count());
        $this->assertSame('11:00', OpeningHour::where('day_of_week', 2)->firstOrFail()->opens);
        $this->assertNull(DiningTable::where('name', 'Test Table 99')->first());
        $this->assertNotSame('Test Name', $table->fresh()->name);

        // Settings link is not shown in the owner navigation.
        $this->actingAs($receptionist)
            ->get('/owner')
            ->assertOk()
            ->assertDontSee('Settings');
    }

    public function test_guest_is_redirected_to_login_from_settings(): void
    {
        $this->get('/owner/settings')->assertRedirect('/login');
    }
}
