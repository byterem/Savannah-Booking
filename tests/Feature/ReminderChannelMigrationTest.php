<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Restaurant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReminderChannelMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-05 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeBooking(string $channel): Booking
    {
        $start = Carbon::parse('2027-01-06 15:00:00');

        return Booking::create([
            'restaurant_id' => Restaurant::defaultId(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(90),
            'party_size' => 2,
            'name' => 'Test Guest',
            'phone' => '0712345678',
            'status' => 'confirmed',
            'source' => 'online',
            'reminder_channel' => $channel,
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => Str::random(40),
        ]);
    }

    public function test_old_agreed_ticks_become_whatsapp_and_the_migration_is_reversible(): void
    {
        $migration = require database_path('migrations/2027_01_11_000001_add_reminder_channel_to_bookings.php');

        $whatsapp = $this->makeBooking('whatsapp');
        $none = $this->makeBooking('none');
        $sms = $this->makeBooking('sms');

        try {
            // Roll back: sms and whatsapp choices become agreed ticks, none stays false.
            $migration->down();

            $this->assertTrue(Schema::hasColumn('bookings', 'reminder_consent'));
            $this->assertFalse(Schema::hasColumn('bookings', 'reminder_channel'));

            $this->assertTrue((bool) DB::table('bookings')->where('id', $whatsapp->id)->value('reminder_consent'));
            $this->assertFalse((bool) DB::table('bookings')->where('id', $none->id)->value('reminder_consent'));
            $this->assertTrue((bool) DB::table('bookings')->where('id', $sms->id)->value('reminder_consent'));

            // Simulate existing agreed ticks before the upgrade.
            DB::table('bookings')->update(['reminder_consent' => false]);
            DB::table('bookings')->where('id', $whatsapp->id)->update(['reminder_consent' => true]);
            DB::table('bookings')->where('id', $sms->id)->update(['reminder_consent' => true]);

            $migration->up();

            $this->assertFalse(Schema::hasColumn('bookings', 'reminder_consent'));
            $this->assertTrue(Schema::hasColumn('bookings', 'reminder_channel'));
            $this->assertSame('whatsapp', DB::table('bookings')->where('id', $whatsapp->id)->value('reminder_channel'));
            $this->assertSame('none', DB::table('bookings')->where('id', $none->id)->value('reminder_channel'));
            $this->assertSame('whatsapp', DB::table('bookings')->where('id', $sms->id)->value('reminder_channel'));
        } finally {
            if (! Schema::hasColumn('bookings', 'reminder_channel')) {
                $migration->up();
            }
        }
    }
}
