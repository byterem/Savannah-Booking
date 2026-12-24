<?php

namespace Tests\Feature;

use App\Jobs\SendBookingReminder;
use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ReminderTest extends TestCase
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

    private function makeBooking(array $override = [], ?Carbon $createdAt = null): Booking
    {
        $start = Carbon::parse('2027-01-06 15:00:00'); // Wednesday, 30 hours ahead of setUp time
        $rawToken = Str::random(40);

        $booking = Booking::create(array_merge([
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(90),
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
            'status' => 'confirmed',
            'source' => 'online',
            'reminder_channel' => 'whatsapp',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => $rawToken,
        ], $override));
        $booking->plainCancelToken = $rawToken;

        if ($createdAt !== null) {
            DB::table('bookings')->where('id', $booking->id)->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        return $booking;
    }

    private function useCloud(): void
    {
        config([
            'services.whatsapp.mode' => 'cloud',
            'services.whatsapp.token' => 'test-whatsapp-token',
            'services.whatsapp.phone_id' => 'test-phone-id',
            'services.whatsapp.owner_number' => '254700000001',
            'services.whatsapp.templates.owner_alert' => 'booking_alert_owner',
            'services.whatsapp.templates.booking_reminder' => 'booking_reminder_guest',
            'services.whatsapp.template_language' => 'en_US',
        ]);
    }

    /** Move to 16:00 on the day before, so the 15:00 booking is inside the 24-hour window. */
    private function runCommandInWindow(): void
    {
        Carbon::setTestNow('2027-01-05 16:00:00');
        $this->artisan('bookings:send-reminders')->assertSuccessful();
    }

    public function test_reminder_is_sent_once_for_a_confirmed_booking_with_consent(): void
    {
        $this->useCloud();
        Http::fake();

        $booking = $this->makeBooking();
        $this->runCommandInWindow();

        $booking->refresh();
        $this->assertNotNull($booking->reminded_at);
        $this->assertNotNull($booking->reminder_token);

        Http::assertSentCount(1);

        $rawToken = null;

        Http::assertSent(function (ClientRequest $request) use (&$rawToken) {
            $body = $request->data();
            $parameters = $body['template']['components'][0]['parameters'] ?? [];
            $link = $parameters[4]['text'] ?? '';

            if (preg_match('#/booking/([A-Za-z0-9]{40})$#', $link, $m)) {
                $rawToken = $m[1];
            }

            return $request->url() === 'https://graph.facebook.com/v21.0/test-phone-id/messages'
                && $request->hasHeader('Authorization', 'Bearer test-whatsapp-token')
                && $body['messaging_product'] === 'whatsapp'
                && $body['to'] === '254700000000'
                && $body['type'] === 'template'
                && $body['template']['name'] === 'booking_reminder_guest'
                && $body['template']['language'] === ['code' => 'en_US']
                && $body['template']['components'][0]['type'] === 'body'
                && $parameters === [
                    ['type' => 'text', 'text' => 'Test Diner'],
                    ['type' => 'text', 'text' => 'Wed 6 Jan 2027'],
                    ['type' => 'text', 'text' => '3:00 PM'],
                    ['type' => 'text', 'text' => '2'],
                    ['type' => 'text', 'text' => route('restaurants.booking.show', ['slug' => 'savannah-grill', 'token' => $rawToken ?? ''])],
                ];
        });

        $this->assertNotNull($rawToken);
        $this->assertSame(Booking::hashCancelToken($rawToken), $booking->reminder_token);

        // A second run does not send a second reminder.
        Carbon::setTestNow('2027-01-05 16:15:00');
        $this->artisan('bookings:send-reminders')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_no_reminder_without_a_channel_choice(): void
    {
        $this->useCloud();
        Http::fake();

        $booking = $this->makeBooking(['reminder_channel' => 'none']);
        $this->runCommandInWindow();

        Http::assertNothingSent();
        $this->assertNull($booking->fresh()->reminded_at);
    }

    public function test_wrong_statuses_are_skipped(): void
    {
        $this->useCloud();
        Http::fake();

        $bookings = [];
        foreach (['pending', 'cancelled', 'seated', 'completed', 'no_show'] as $status) {
            $bookings[] = $this->makeBooking(['status' => $status]);
        }

        $this->runCommandInWindow();

        Http::assertNothingSent();
        foreach ($bookings as $booking) {
            $this->assertNull($booking->fresh()->reminded_at);
        }
    }

    public function test_booking_made_less_than_24_hours_ahead_is_skipped(): void
    {
        $this->useCloud();
        Http::fake();

        $soon = $this->makeBooking([
            'starts_at' => Carbon::parse('2027-01-05 19:00:00'),
            'ends_at' => Carbon::parse('2027-01-05 20:30:00'),
        ]);

        // Created at 09:00 for 19:00 the same day: 10 hours ahead.
        $this->runCommandInWindow();

        Http::assertNothingSent();
        $this->assertNull($soon->fresh()->reminded_at);
    }

    public function test_booking_more_than_24_hours_ahead_waits_for_the_window(): void
    {
        $this->useCloud();
        Http::fake();

        $booking = $this->makeBooking();

        $this->artisan('bookings:send-reminders')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertNull($booking->fresh()->reminded_at);
    }

    public function test_template_name_comes_from_config(): void
    {
        $this->useCloud();
        config(['services.whatsapp.templates.booking_reminder' => 'custom_reminder']);
        Http::fake();

        $this->makeBooking();
        $this->runCommandInWindow();

        Http::assertSent(fn (ClientRequest $request) => ($request->data()['template']['name'] ?? null) === 'custom_reminder');
    }

    public function test_reminder_link_works_and_both_tokens_work(): void
    {
        $this->useCloud();
        Http::fake();

        $booking = $this->makeBooking();
        $originalToken = $booking->plainCancelToken;

        $this->runCommandInWindow();

        $link = Http::recorded()[0][0]->data()['template']['components'][0]['parameters'][4]['text'];
        $reminderToken = basename(parse_url($link, PHP_URL_PATH));

        $this->assertSame(40, strlen($reminderToken));
        $this->assertSame(Booking::hashCancelToken($reminderToken), $booking->fresh()->reminder_token);
        $this->assertStringNotContainsString($reminderToken, (string) DB::table('bookings')->where('id', $booking->id)->value('reminder_token'));

        // Both links open the booking page.
        $this->get('/r/savannah-grill/booking/'.$originalToken)->assertOk()->assertSee('Test Diner');
        $this->get('/r/savannah-grill/booking/'.$reminderToken)->assertOk()->assertSee('Test Diner');

        // The reminder link can cancel the booking.
        $this->post('/r/savannah-grill/booking/'.$reminderToken.'/cancel')
            ->assertRedirect('/r/savannah-grill/booking/'.$reminderToken)
            ->assertSessionHas('status');
        $this->assertSame('cancelled', $booking->fresh()->status);

        // The original link still works for another booking.
        $other = $this->makeBooking();
        $this->post('/r/savannah-grill/booking/'.$other->plainCancelToken.'/cancel')
            ->assertRedirect('/r/savannah-grill/booking/'.$other->plainCancelToken)
            ->assertSessionHas('status');
        $this->assertSame('cancelled', $other->fresh()->status);
    }

    public function test_log_mode_is_default_and_writes_the_message_text_to_the_log(): void
    {
        $this->assertSame('log', config('services.whatsapp.mode'));
        Http::fake();
        Log::spy();

        $booking = $this->makeBooking();
        $this->runCommandInWindow();

        Http::assertNothingSent();
        $this->assertNotNull($booking->fresh()->reminded_at);

        Log::shouldHaveReceived('info')
            ->withArgs(function (string $message, array $context = []) {
                return $message === 'WhatsApp booking reminder (log mode)'
                    && str_contains($context['message'] ?? '', 'Test Diner')
                    && str_contains($context['message'] ?? '', '/r/savannah-grill/booking/')
                    && str_contains($context['message'] ?? '', 'See you soon.');
            });
    }

    public function test_failed_reminder_does_not_affect_the_booking_and_logs_id_and_error_type_only(): void
    {
        $this->useCloud();
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => 'server error'], 500)]);
        Log::spy();

        $booking = $this->makeBooking();
        $this->runCommandInWindow();

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertNotNull($booking->reminded_at);

        Log::shouldHaveReceived('error')
            ->withArgs(function (string $message, array $context = []) {
                $text = $message.' '.json_encode($context);

                return $message === 'WhatsApp booking reminder failed'
                    && $context === [
                        'booking_id' => Booking::firstOrFail()->id,
                        'error' => RequestException::class,
                    ]
                    && ! str_contains($text, 'Test Diner')
                    && ! str_contains($text, '0700000000');
            });
    }

    public function test_job_retries_and_failed_logs_only_id_and_error_type(): void
    {
        $booking = $this->makeBooking();
        $job = new SendBookingReminder($booking->id, 'raw-token');

        $this->assertSame(3, $job->tries);
        $this->assertGreaterThan(0, $job->backoff);

        Log::spy();
        $job->failed(new RuntimeException('WhatsApp is down'));

        Log::shouldHaveReceived('error')
            ->withArgs(function (string $message, array $context = []) use ($booking) {
                $text = $message.' '.json_encode($context);

                return $message === 'WhatsApp booking reminder failed'
                    && $context === ['booking_id' => $booking->id, 'error' => RuntimeException::class]
                    && ! str_contains($text, 'Test Diner')
                    && ! str_contains($text, '0700000000');
            });
    }

    public function test_channel_choice_is_saved_from_the_diner_form_with_none_as_default(): void
    {
        $this->get('/r/savannah-grill/book')
            ->assertOk()
            ->assertSee('Send me reminders by')
            ->assertSee('name="reminder_channel"', false)
            ->assertDontSee('reminder_consent');

        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-05',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'No Choice',
            'phone' => '0700000000',
        ])->assertRedirect();

        $this->assertSame('none', Booking::orderBy('id')->firstOrFail()->reminder_channel);

        $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-05',
            'time' => '13:30',
            'party_size' => 2,
            'name' => 'SMS Choice',
            'phone' => '0700000001',
            'reminder_channel' => 'sms',
        ])->assertRedirect();

        $this->assertSame('sms', Booking::orderByDesc('id')->firstOrFail()->reminder_channel);
    }

    public function test_channel_choice_is_saved_from_the_staff_form(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->get(route('owner.bookings.create'))
            ->assertOk()
            ->assertSee('Guest agreed to receive reminders by')
            ->assertSee('name="reminder_channel"', false)
            ->assertDontSee('reminder_consent');

        $this->actingAs($owner)
            ->post(route('owner.bookings.store'), [
                'date' => '2027-01-05',
                'time' => '13:00',
                'party_size' => 2,
                'name' => 'Staff No Choice',
                'phone' => '0700000000',
            ])->assertRedirect(route('owner.today'));

        $this->assertSame('none', Booking::orderBy('id')->firstOrFail()->reminder_channel);

        $this->actingAs($owner)
            ->post(route('owner.bookings.store'), [
                'date' => '2027-01-05',
                'time' => '14:00',
                'party_size' => 2,
                'name' => 'Staff WhatsApp Choice',
                'phone' => '0700000002',
                'reminder_channel' => 'whatsapp',
            ])->assertRedirect(route('owner.today'));

        $this->assertSame('whatsapp', Booking::orderByDesc('id')->firstOrFail()->reminder_channel);
    }

    public function test_reminder_command_is_scheduled_every_fifteen_minutes(): void
    {
        $events = collect(app(Schedule::class)->events());

        $event = $events->first(fn ($event) => str_contains((string) $event->command, 'bookings:send-reminders'));

        $this->assertNotNull($event);
        $this->assertSame('*/15 * * * *', $event->expression);
    }
}
