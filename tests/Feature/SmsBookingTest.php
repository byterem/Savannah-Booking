<?php

namespace Tests\Feature;

use App\Livewire\DayBookings;
use App\Models\Booking;
use App\Models\Restaurant;
use App\Models\SmsLog;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SmsBookingTest extends TestCase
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

    private function useLive(): void
    {
        config([
            'sms.mode' => 'live',
            'sms.username' => 'my-app',
            'sms.api_key' => 'test-api-key',
            'sms.sender_id' => 'SAVANNAH',
            'services.whatsapp.mode' => 'none',
        ]);
    }

    private function fakeSuccess(): void
    {
        Http::fake([
            '*africastalking.com/*' => Http::response([
                'SMSMessageData' => [
                    'Message' => 'Sent to 1/1 Total Cost: KES 0.8000',
                    'Recipients' => [[
                        'statusCode' => 101,
                        'number' => '+254712345678',
                        'cost' => 'KES 0.8000',
                        'status' => 'Success',
                        'messageId' => 'ATXid_test_123',
                    ]],
                ],
            ], 201),
        ]);
    }

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    private function makeBooking(array $override = []): Booking
    {
        $start = $override['starts_at'] ?? Carbon::parse('2027-01-05 19:00:00');
        $raw = $override['raw_token'] ?? Str::random(40);
        unset($override['raw_token']);

        $booking = Booking::create(array_merge([
            'restaurant_id' => Restaurant::defaultId(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(90),
            'party_size' => 2,
            'name' => 'Test Guest',
            'phone' => '0712345678',
            'status' => 'confirmed',
            'source' => 'online',
            'reminder_channel' => 'sms',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => $raw,
        ], $override));

        $booking->plainCancelToken = $raw;

        return $booking;
    }

    public function test_sms_choice_sends_a_booking_sms_with_the_cancel_link(): void
    {
        $this->useLive();
        $this->fakeSuccess();

        $response = $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-06',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'SMS Guest',
            'phone' => '0712345678',
            'reminder_channel' => 'sms',
        ]);

        $response->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertSame('sms', $booking->reminder_channel);

        $location = $response->headers->get('Location');
        $this->assertStringContainsString('/r/savannah-grill/booking/', $location);

        Http::assertSent(function (ClientRequest $request) use ($location) {
            $data = $request->data();

            return $data['to'] === '+254712345678'
                && str_contains($data['message'], 'Savannah Grill')
                && str_contains($data['message'], '6 Jan 2027')
                && str_contains($data['message'], '13:00')
                && str_contains($data['message'], '2 guests')
                && str_contains($data['message'], $location);
        });

        $this->assertDatabaseHas('sms_logs', [
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'sent',
            'provider_message_id' => 'ATXid_test_123',
        ]);
    }

    public function test_whatsapp_or_none_choice_sends_no_booking_sms(): void
    {
        $this->useLive();
        Http::fake();

        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-06',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'WhatsApp Guest',
            'phone' => '0712345678',
            'reminder_channel' => 'whatsapp',
        ])->assertRedirect();

        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-06',
            'time' => '13:30',
            'party_size' => 2,
            'name' => 'No Reminder Guest',
            'phone' => '0712345679',
            'reminder_channel' => 'none',
        ])->assertRedirect();

        Http::assertNothingSent();
        $this->assertSame(0, SmsLog::count());
        $this->assertSame(['whatsapp', 'none'], Booking::orderBy('id')->pluck('reminder_channel')->all());
    }

    public function test_staff_confirm_and_cancel_send_status_sms(): void
    {
        $this->useLive();
        $this->fakeSuccess();
        $owner = $this->owner();

        $booking = $this->makeBooking(['status' => 'pending']);
        $other = $this->makeBooking(['status' => 'pending']);

        $this->actingAs($owner)
            ->post(route('owner.bookings.confirm', $booking))
            ->assertRedirect(route('owner.today'));
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs($owner)
            ->post(route('owner.bookings.cancel', $booking))
            ->assertRedirect(route('owner.today'));
        $this->assertSame('cancelled', $booking->fresh()->status);

        $this->actingAs($owner)
            ->post(route('owner.bookings.cancel', $other))
            ->assertRedirect(route('owner.today'));
        $this->assertSame('cancelled', $other->fresh()->status);

        $messages = Http::recorded()->map(fn ($pair) => $pair[0]->data()['message'] ?? '')->all();
        $this->assertCount(3, $messages);

        $this->assertStringContainsString('confirmed', $messages[0]);
        $this->assertStringContainsString('cancelled', $messages[1]);
        $this->assertStringContainsString('declined', $messages[2]);

        foreach ($messages as $message) {
            $this->assertStringContainsString('Savannah Grill', $message);
            $this->assertStringContainsString('5 Jan 2027', $message);
            $this->assertStringContainsString('19:00', $message);
            $this->assertStringContainsString('2 guests', $message);
        }

        $this->assertDatabaseHas('sms_logs', ['booking_id' => $booking->id, 'type' => 'confirmed', 'status' => 'sent']);
        $this->assertDatabaseHas('sms_logs', ['booking_id' => $booking->id, 'type' => 'cancelled', 'status' => 'sent']);
        $this->assertDatabaseHas('sms_logs', ['booking_id' => $other->id, 'type' => 'declined', 'status' => 'sent']);
    }

    public function test_livewire_confirm_sends_a_status_sms(): void
    {
        $this->useLive();
        $this->fakeSuccess();
        $booking = $this->makeBooking(['status' => 'pending']);

        $this->actingAs($this->owner());

        Livewire::test(DayBookings::class, ['date' => '2027-01-05', 'statusActions' => true])
            ->call('confirm', $booking->id);

        $this->assertSame('confirmed', $booking->fresh()->status);
        Http::assertSentCount(1);
        $message = Http::recorded()[0][0]->data()['message'];
        $this->assertStringContainsString('confirmed', $message);
        $this->assertDatabaseHas('sms_logs', ['booking_id' => $booking->id, 'type' => 'confirmed', 'status' => 'sent']);
    }

    public function test_failed_status_sms_does_not_stop_staff_status_change(): void
    {
        $this->useLive();
        Http::fake(['*' => Http::response(['error' => 'server error'], 500)]);
        Log::spy();
        $owner = $this->owner();
        $booking = $this->makeBooking(['status' => 'pending']);

        $this->actingAs($owner)
            ->post(route('owner.bookings.confirm', $booking))
            ->assertRedirect(route('owner.today'));

        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertDatabaseHas('sms_logs', [
            'booking_id' => $booking->id,
            'type' => 'confirmed',
            'status' => 'failed',
            'error_code' => 'http_500',
        ]);
    }

    public function test_reminder_command_sends_sms_once_for_confirmed_sms_bookings_only(): void
    {
        $this->useLive();
        $this->fakeSuccess();

        $good = $this->makeBooking([
            'reminder_channel' => 'sms',
            'status' => 'confirmed',
            'starts_at' => Carbon::parse('2027-01-06 15:00:00'),
        ]);
        $pending = $this->makeBooking([
            'reminder_channel' => 'sms',
            'status' => 'pending',
            'starts_at' => Carbon::parse('2027-01-06 15:00:00'),
        ]);
        $none = $this->makeBooking([
            'reminder_channel' => 'none',
            'status' => 'confirmed',
            'starts_at' => Carbon::parse('2027-01-06 15:00:00'),
        ]);
        $soon = $this->makeBooking([
            'reminder_channel' => 'sms',
            'status' => 'confirmed',
            'starts_at' => Carbon::parse('2027-01-05 19:00:00'),
        ]);

        Carbon::setTestNow('2027-01-05 16:00:00');
        $this->artisan('bookings:send-reminders')->assertSuccessful();

        Http::assertSentCount(1);

        $request = Http::recorded()[0][0];
        $data = $request->data();
        $this->assertSame('+254712345678', $data['to']);
        $this->assertStringContainsString('Reminder', $data['message']);
        $this->assertStringContainsString('Savannah Grill', $data['message']);
        $this->assertStringContainsString('6 Jan 2027', $data['message']);
        $this->assertStringContainsString('15:00', $data['message']);
        $this->assertStringContainsString('2 guests', $data['message']);
        $this->assertStringContainsString('/r/savannah-grill/booking/', $data['message']);

        $good->refresh();
        $this->assertNotNull($good->reminded_at);
        $this->assertNotNull($good->reminder_token);
        $this->assertNull($pending->fresh()->reminded_at);
        $this->assertNull($none->fresh()->reminded_at);
        $this->assertNull($soon->fresh()->reminded_at);

        $this->assertDatabaseHas('sms_logs', [
            'booking_id' => $good->id,
            'type' => 'reminder',
            'status' => 'sent',
        ]);

        // A second run does not send a second reminder.
        Carbon::setTestNow('2027-01-05 16:15:00');
        $this->artisan('bookings:send-reminders')->assertSuccessful();
        Http::assertSentCount(1);
    }
}
