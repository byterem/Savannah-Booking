<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AutoReleaseTest extends TestCase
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

    private function makeBooking(array $override = [], ?Carbon $createdAt = null): Booking
    {
        $start = Carbon::today()->setTime(19, 0);

        $booking = Booking::create(array_merge([
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(90),
            'party_size' => 6,
            'name' => 'Test Guest',
            'phone' => '0700000000',
            'status' => 'pending',
            'source' => 'online',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => Str::random(40),
        ], $override));

        if ($createdAt !== null) {
            DB::table('bookings')->where('id', $booking->id)->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        return $booking;
    }

    public function test_default_release_time_is_12_hours(): void
    {
        $this->assertSame(12, config('restaurant.pending_release_hours'));
    }

    public function test_pending_booking_older_than_the_limit_is_cancelled_and_logged_by_id_only(): void
    {
        $old = $this->makeBooking(['name' => 'Old Pending'], Carbon::now()->subHours(13));
        $recent = $this->makeBooking(['name' => 'Recent Pending'], Carbon::now()->subHours(11));
        $confirmed = $this->makeBooking(['status' => 'confirmed'], Carbon::now()->subHours(13));

        Log::spy();

        $this->artisan('bookings:release-pending')->assertSuccessful();

        $this->assertSame('cancelled', $old->fresh()->status);
        $this->assertSame('pending', $recent->fresh()->status);
        $this->assertSame('confirmed', $confirmed->fresh()->status);

        Log::shouldHaveReceived('info')
            ->withArgs(function (string $message, array $context = []) use ($old) {
                return $message === 'Pending booking auto-released'
                    && $context === ['booking_id' => $old->id];
            });
    }

    public function test_release_time_comes_from_config(): void
    {
        config(['restaurant.pending_release_hours' => 6]);

        $sevenHours = $this->makeBooking([], Carbon::now()->subHours(7));
        $fiveHours = $this->makeBooking([], Carbon::now()->subHours(5));

        Log::spy();

        $this->artisan('bookings:release-pending')->assertSuccessful();

        $this->assertSame('cancelled', $sevenHours->fresh()->status);
        $this->assertSame('pending', $fiveHours->fresh()->status);
    }

    public function test_auto_release_frees_the_table(): void
    {
        // Fill all 12 tables at 13:00 with pending bookings that are past the limit.
        foreach (DiningTable::all() as $i => $table) {
            $start = Carbon::today()->setTime(13, 0);
            $booking = Booking::create([
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes(90),
                'party_size' => 2,
                'name' => "Guest $i",
                'phone' => '0700000000',
                'status' => 'pending',
                'source' => 'online',
                'deposit_required' => false,
                'deposit_paid' => false,
                'cancel_token' => Str::random(40),
            ]);
            $booking->tables()->attach($table->id);
            DB::table('bookings')->where('id', $booking->id)->update([
                'created_at' => Carbon::now()->subHours(13),
                'updated_at' => Carbon::now()->subHours(13),
            ]);
        }

        $service = app(BookingService::class);

        // No table is free before the release.
        try {
            $service->create([
                'date' => '2027-01-05',
                'time' => '13:00',
                'party_size' => 2,
                'name' => 'Blocked Guest',
                'phone' => '0700000000',
            ]);
            $this->fail('A table should be busy before the release.');
        } catch (ValidationException) {
            // Expected.
        }

        Log::spy();
        $this->artisan('bookings:release-pending')->assertSuccessful();

        $this->assertSame(12, Booking::where('status', 'cancelled')->count());

        $newBooking = $service->create([
            'date' => '2027-01-05',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'New Guest',
            'phone' => '0700000000',
        ]);

        $this->assertSame('confirmed', $newBooking->status);
    }

    public function test_release_command_is_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events());

        $this->assertTrue($events->contains(
            fn ($event) => str_contains((string) $event->command, 'bookings:release-pending')
        ));
    }
}
