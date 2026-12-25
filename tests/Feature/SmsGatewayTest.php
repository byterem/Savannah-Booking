<?php

namespace Tests\Feature;

use App\Jobs\SendBookingReminderSms;
use App\Jobs\SendBookingSms;
use App\Jobs\SendBookingStatusSms;
use App\Models\Booking;
use App\Models\Restaurant;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SmsService;
use App\Sms\SmsMessage;
use App\Sms\SmsSendFailedException;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SmsGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(DiningTableSeeder::class);
        Carbon::setTestNow('2027-01-05 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function useLive(array $overrides = []): void
    {
        config(array_merge([
            'sms.mode' => 'live',
            'sms.username' => 'my-app',
            'sms.api_key' => 'test-api-key',
            'sms.sender_id' => 'SAVANNAH',
            'services.whatsapp.mode' => 'none',
        ], $overrides));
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

    private function makeBooking(array $override = []): Booking
    {
        $start = Carbon::parse('2027-01-06 15:00:00');
        $raw = Str::random(40);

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

    public function test_default_config_is_log_mode(): void
    {
        $this->assertSame('log', config('sms.mode'));
        $this->assertSame(300, config('sms.daily_cap'));
        $this->assertSame(3, config('sms.max_per_booking'));
    }

    public function test_log_mode_sends_nothing_and_writes_the_message_text_to_the_log(): void
    {
        Http::fake();
        Log::spy();

        $booking = $this->makeBooking();

        (new SendBookingSms($booking->id, 'raw-token-123'))->handle();

        Http::assertNothingSent();

        Log::shouldHaveReceived('info')
            ->withArgs(function (string $message, array $context = []) use ($booking) {
                $text = $message.' '.json_encode($context);

                return $message === 'SMS message (log mode)'
                    && $context['booking_id'] === $booking->id
                    && $context['type'] === 'booking'
                    && str_contains($context['message'] ?? '', 'Savannah Grill')
                    && str_contains($context['message'] ?? '', '/r/savannah-grill/booking/raw-token-123')
                    && ! str_contains($text, '0712345678')
                    && ! str_contains($text, 'test-api-key');
            });

        $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('skipped', $log->status);
        $this->assertSame('log_mode', $log->error_code);
        $this->assertNull($log->provider_message_id);
    }

    public function test_each_missing_key_gives_its_own_error_code(): void
    {
        Http::fake();

        $cases = [
            ['live', '', 'test-api-key', 'SAVANNAH', 'missing_username'],
            ['live', '   ', 'test-api-key', 'SAVANNAH', 'missing_username'],
            ['live', 'my-app', '', 'SAVANNAH', 'missing_api_key'],
            ['live', 'my-app', '   ', 'SAVANNAH', 'missing_api_key'],
            ['sandbox', '', '   ', '', 'missing_username'],
            ['sandbox', 'sandbox', '   ', '', 'missing_api_key'],
        ];

        foreach ($cases as [$mode, $username, $key, $sender, $expectedCode]) {
            config([
                'sms.mode' => $mode,
                'sms.username' => $username,
                'sms.api_key' => $key,
                'sms.sender_id' => $sender,
            ]);

            $booking = $this->makeBooking();
            (new SendBookingSms($booking->id, 'raw-token-123'))->handle();

            $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
            $this->assertSame('skipped', $log->status);
            $this->assertSame($expectedCode, $log->error_code);
        }

        Http::assertNothingSent();
    }

    public function test_empty_sender_id_sends_without_a_from_value_in_sandbox_and_live(): void
    {
        $this->fakeSuccess();

        foreach (['sandbox', 'live'] as $mode) {
            config([
                'sms.mode' => $mode,
                'sms.username' => $mode === 'sandbox' ? 'sandbox' : 'my-app',
                'sms.api_key' => 'test-api-key',
                'sms.sender_id' => '',
            ]);

            $booking = $this->makeBooking();
            (new SendBookingSms($booking->id, 'raw-token-123'))->handle();

            $expectedUrl = $mode === 'sandbox'
                ? 'https://api.sandbox.africastalking.com/version1/messaging'
                : 'https://api.africastalking.com/version1/messaging';

            Http::assertSent(function (ClientRequest $request) use ($expectedUrl, $mode) {
                $data = $request->data();

                return $request->url() === $expectedUrl
                    && $data['username'] === ($mode === 'sandbox' ? 'sandbox' : 'my-app')
                    && $data['to'] === '+254712345678'
                    && ! array_key_exists('from', $data);
            });

            $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
            $this->assertSame('sent', $log->status);
            $this->assertNull($log->error_code);
        }

        Http::assertSentCount(2);
    }

    public function test_sms_check_command_prints_settings_without_key_or_phone(): void
    {
        config([
            'sms.mode' => 'sandbox',
            'sms.username' => 'sandbox',
            'sms.api_key' => 'secret-key-value-123',
            'sms.sender_id' => 'SAVANNAH',
        ]);

        $this->assertSame(0, Artisan::call('sms:check'));
        $output = Artisan::output();

        $this->assertStringContainsString('SMS mode: sandbox', $output);
        $this->assertStringContainsString('Username: sandbox', $output);
        $this->assertStringContainsString('Endpoint host: api.sandbox.africastalking.com', $output);
        $this->assertStringContainsString('Endpoint path: /version1/messaging', $output);
        $this->assertStringContainsString('API key set: yes (length 20)', $output);
        $this->assertStringContainsString('Sender ID set: yes', $output);
        $this->assertStringContainsString('Config cached: '.($this->app->configurationIsCached() ? 'yes' : 'no'), $output);

        $this->assertStringNotContainsString('secret-key-value-123', $output);
        $this->assertStringNotContainsString('+254', $output);
        $this->assertStringNotContainsString('0712345678', $output);

        config([
            'sms.mode' => 'live',
            'sms.username' => '   ',
            'sms.api_key' => '',
            'sms.sender_id' => '   ',
        ]);

        $this->assertSame(0, Artisan::call('sms:check'));
        $output = Artisan::output();

        $this->assertStringContainsString('SMS mode: live', $output);
        $this->assertStringContainsString('Username: (not set)', $output);
        $this->assertStringContainsString('Endpoint host: api.africastalking.com', $output);
        $this->assertStringContainsString('Endpoint path: /version1/messaging', $output);
        $this->assertStringContainsString('API key set: no (length 0)', $output);
        $this->assertStringContainsString('Sender ID set: no', $output);
    }

    public function test_sandbox_always_uses_the_sandbox_username_and_endpoint(): void
    {
        $this->fakeSuccess();

        config([
            'sms.mode' => 'sandbox',
            'sms.username' => 'my-live-app',
            'sms.api_key' => 'test-api-key',
            'sms.sender_id' => 'SAVANNAH',
        ]);

        $booking = $this->makeBooking();
        (new SendBookingSms($booking->id, 'raw-token-123'))->handle();

        Http::assertSent(function (ClientRequest $request) {
            $data = $request->data();

            return $request->url() === 'https://api.sandbox.africastalking.com/version1/messaging'
                && $data['username'] === 'sandbox';
        });

        $this->assertSame('sent', SmsLog::where('booking_id', $booking->id)->firstOrFail()->status);

        $this->assertSame(0, Artisan::call('sms:check'));
        $output = Artisan::output();
        $this->assertStringContainsString('Username: sandbox', $output);
        $this->assertStringContainsString('Endpoint host: api.sandbox.africastalking.com', $output);
        $this->assertStringContainsString('Endpoint path: /version1/messaging', $output);
        $this->assertStringNotContainsString('my-live-app', $output);
        $this->assertStringNotContainsString('test-api-key', $output);
    }

    public function test_africas_talking_payload_shape_for_sandbox_and_live(): void
    {
        $this->fakeSuccess();

        foreach (['sandbox', 'live'] as $mode) {
            $this->useLive([
                'sms.mode' => $mode,
                'sms.username' => $mode === 'sandbox' ? 'sandbox' : 'my-app',
                'sms.api_key' => 'test-api-key',
                'sms.sender_id' => 'SAVANNAH',
            ]);

            $booking = $this->makeBooking();
            $token = 'raw-token-123';
            (new SendBookingSms($booking->id, $token))->handle();

            $expectedUrl = $mode === 'sandbox'
                ? 'https://api.sandbox.africastalking.com/version1/messaging'
                : 'https://api.africastalking.com/version1/messaging';

            Http::assertSent(function (ClientRequest $request) use ($expectedUrl, $mode, $token) {
                $data = $request->data();
                $contentType = implode(',', $request->header('Content-Type'));

                return $request->url() === $expectedUrl
                    && $request->method() === 'POST'
                    && $request->hasHeader('apiKey', 'test-api-key')
                    && $request->hasHeader('Accept', 'application/json')
                    && str_contains($contentType, 'application/x-www-form-urlencoded')
                    && $data['username'] === ($mode === 'sandbox' ? 'sandbox' : 'my-app')
                    && $data['to'] === '+254712345678'
                    && $data['from'] === 'SAVANNAH'
                    && ! isset($data['enqueue'])
                    && str_contains($data['message'], 'Savannah Grill')
                    && str_contains($data['message'], '6 Jan 2027')
                    && str_contains($data['message'], '15:00')
                    && str_contains($data['message'], '2 guests')
                    && str_contains($data['message'], '/r/savannah-grill/booking/'.$token);
            });

            $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
            $this->assertSame('sent', $log->status);
            $this->assertSame('booking', $log->type);
            $this->assertSame('ATXid_test_123', $log->provider_message_id);
            $this->assertNull($log->error_code);
        }

        Http::assertSentCount(2);
    }

    public function test_sms_logs_table_has_no_phone_or_message_text_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('sms_logs', [
            'booking_id', 'type', 'status', 'provider_message_id', 'error_code', 'error_detail', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('sms_logs', 'phone'));
        $this->assertFalse(Schema::hasColumn('sms_logs', 'message'));
        $this->assertFalse(Schema::hasColumn('sms_logs', 'message_text'));
    }

    public function test_failed_sms_does_not_stop_a_booking_and_error_logs_have_no_private_data(): void
    {
        $this->useLive();
        Http::fake(['*' => Http::response(['error' => 'server error'], 500)]);
        Log::spy();

        $response = $this->post('/r/savannah-grill/book', [
            'date' => '2027-01-06',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Private Guest',
            'phone' => '0712345678',
            'reminder_channel' => 'sms',
        ]);

        $response->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertSame('confirmed', $booking->status);

        $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('booking', $log->type);
        $this->assertSame('failed', $log->status);
        $this->assertSame('http_500', $log->error_code);
        $this->assertNull($log->provider_message_id);

        Log::shouldHaveReceived('warning')
            ->withArgs(function (string $message, array $context = []) use ($booking) {
                $text = $message.' '.json_encode($context);

                return $context === [
                    'booking_id' => $booking->id,
                    'error' => SmsSendFailedException::class,
                ]
                    && ! str_contains($text, 'test-api-key')
                    && ! str_contains($text, '0712345678')
                    && ! str_contains($text, 'Private Guest')
                    && ! str_contains($text, 'Savannah Grill:');
            });

        Log::shouldHaveReceived('error')
            ->withArgs(function (string $message, array $context = []) use ($booking) {
                $text = $message.' '.json_encode($context);

                return str_contains($message, 'SMS')
                    && $context === [
                        'booking_id' => $booking->id,
                        'error' => SmsSendFailedException::class,
                    ]
                    && ! str_contains($text, 'test-api-key')
                    && ! str_contains($text, '0712345678')
                    && ! str_contains($text, 'Private Guest');
            });

        Http::assertSentCount(1);
    }

    public function test_http_error_saves_masked_provider_reason_with_the_http_code(): void
    {
        $this->useLive();

        $cases = [
            [401, 'Invalid API key'],
            [403, 'Number *** is blocked'],
            [500, 'Internal error for ***'],
        ];

        Http::fake([
            '*' => Http::sequence()
                ->push(['errorMessage' => 'Invalid API key'], 401)
                ->push(['error' => 'Number 0712345678 is blocked'], 403)
                ->push(['SMSMessageData' => ['Message' => 'Internal error for +254712345678']], 500),
        ]);

        foreach ($cases as [$status, $expectedDetail]) {
            $booking = $this->makeBooking();

            try {
                (new SendBookingSms($booking->id, 'raw-token-123'))->handle();
                $this->fail('Expected the SMS job to fail so the queue can retry.');
            } catch (SmsSendFailedException) {
                // Expected.
            }

            $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
            $this->assertSame('failed', $log->status);
            $this->assertSame('http_'.$status, $log->error_code);
            $this->assertSame($expectedDetail, $log->error_detail);

            $text = $log->error_detail.' '.$log->error_code;
            $this->assertStringNotContainsString('0712345678', $text);
            $this->assertStringNotContainsString('+254', $text);
            $this->assertStringNotContainsString('test-api-key', $text);
            $this->assertStringNotContainsString('Savannah Grill', $text);
            $this->assertStringNotContainsString('raw-token-123', $text);
        }
    }

    public function test_http_error_detail_is_cut_to_120_characters_without_key_or_message_text(): void
    {
        $this->useLive();
        Http::fake(['*' => Http::response(['errorMessage' => 'test-api-key '.str_repeat('a', 200)], 500)]);

        $booking = $this->makeBooking();

        try {
            (new SendBookingSms($booking->id, 'raw-token-123'))->handle();
            $this->fail('Expected the SMS job to fail so the queue can retry.');
        } catch (SmsSendFailedException) {
            // Expected.
        }

        $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('http_500', $log->error_code);
        $this->assertSame(120, mb_strlen($log->error_detail));
        $this->assertStringStartsWith('*** ', $log->error_detail);
        $this->assertStringNotContainsString('test-api-key', $log->error_detail);
        $this->assertStringNotContainsString('Savannah Grill', $log->error_detail);
    }

    public function test_plain_text_403_body_is_saved_safely_in_error_detail_and_logs_have_no_key(): void
    {
        $this->useLive();
        $booking = $this->makeBooking();
        $message = SmsMessage::booking($booking, route('restaurants.booking.show', [
            'slug' => 'savannah-grill',
            'token' => 'raw-token-123',
        ]));
        $body = '403 Forbidden for key test-api-key phone 0712345678: '.$message;

        Http::fake(['*' => Http::response($body, 403, ['Content-Type' => 'text/plain'])]);
        Log::spy();

        $job = new SendBookingSms($booking->id, 'raw-token-123');

        try {
            $job->handle();
            $this->fail('Expected the SMS job to fail so the queue can retry.');
        } catch (SmsSendFailedException) {
            // Expected.
        }

        $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertSame('http_403', $log->error_code);
        $this->assertStringContainsString('403 Forbidden', $log->error_detail);
        $this->assertLessThanOrEqual(120, mb_strlen($log->error_detail));

        foreach (['test-api-key', '0712345678', '+254712345678', 'Savannah Grill', 'raw-token-123'] as $private) {
            $this->assertStringNotContainsString($private, $log->error_detail);
        }

        $job->failed(new SmsSendFailedException('http_403'));

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context = []) use ($booking) {
                $text = $message.' '.json_encode($context);

                return $message === 'SMS booking message failed'
                    && $context === [
                        'booking_id' => $booking->id,
                        'error' => SmsSendFailedException::class,
                    ]
                    && ! str_contains($text, 'test-api-key');
            });
    }

    public function test_html_403_body_is_saved_as_plain_words_in_error_detail(): void
    {
        $this->useLive();
        $html = '<html><head><title>403 Forbidden</title></head><body>'
            .'<h1>403 Forbidden</h1><p>Request blocked for test-api-key</p></body></html>';

        Http::fake(['*' => Http::response($html, 403, ['Content-Type' => 'text/html'])]);

        $booking = $this->makeBooking();

        try {
            (new SendBookingSms($booking->id, 'raw-token-123'))->handle();
            $this->fail('Expected the SMS job to fail so the queue can retry.');
        } catch (SmsSendFailedException) {
            // Expected.
        }

        $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('http_403', $log->error_code);
        $this->assertStringContainsString('Request blocked', $log->error_detail);
        $this->assertStringNotContainsString('<', $log->error_detail);
        $this->assertStringNotContainsString('test-api-key', $log->error_detail);
        $this->assertLessThanOrEqual(120, mb_strlen($log->error_detail));
    }

    public function test_connection_failure_is_recorded_as_failed_and_throws_for_retry(): void
    {
        $this->useLive();
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $booking = $this->makeBooking();

        try {
            (new SendBookingSms($booking->id, 'raw-token-123'))->handle();
            $this->fail('Expected the SMS job to fail so the queue can retry.');
        } catch (SmsSendFailedException) {
            // Expected.
        }

        $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertSame('connection_error', $log->error_code);
    }

    public function test_jobs_retry_three_times_and_failed_logs_only_booking_id_and_error_type(): void
    {
        $booking = $this->makeBooking();
        $jobs = [
            [new SendBookingSms($booking->id, 'token'), 'SMS booking message failed'],
            [new SendBookingStatusSms($booking->id, 'confirmed'), 'SMS booking status message failed'],
            [new SendBookingReminderSms($booking->id, 'token'), 'SMS booking reminder failed'],
        ];

        Log::spy();

        foreach ($jobs as [$job, $expectedMessage]) {
            $this->assertSame(3, $job->tries);
            $this->assertGreaterThan(0, $job->backoff);

            $job->failed(new RuntimeException('test-api-key 0712345678 Private Guest message text'));

            Log::shouldHaveReceived('error')
                ->withArgs(function (string $message, array $context = []) use ($booking, $expectedMessage) {
                    $text = $message.' '.json_encode($context);

                    return $message === $expectedMessage
                        && $context === [
                            'booking_id' => $booking->id,
                            'error' => RuntimeException::class,
                        ]
                        && ! str_contains($text, 'test-api-key')
                        && ! str_contains($text, '0712345678')
                        && ! str_contains($text, 'Private Guest')
                        && ! str_contains($text, 'message text');
                });
        }
    }

    public function test_daily_cap_skips_messages_and_logs_one_warning(): void
    {
        $this->useLive(['sms.daily_cap' => 2]);
        $this->fakeSuccess();
        Log::spy();

        $bookings = [];
        for ($i = 0; $i < 4; $i++) {
            $bookings[] = $this->makeBooking();
        }

        foreach ($bookings as $booking) {
            (new SendBookingSms($booking->id, 'raw-token-123'))->handle();
        }

        Http::assertSentCount(2);
        $this->assertSame(2, SmsLog::where('status', 'sent')->count());
        $this->assertSame(2, SmsLog::where('status', 'skipped')->where('error_code', 'daily_cap')->count());

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context = []) {
                return $message === 'Daily SMS cap reached. SMS messages are skipped.'
                    && $context === ['cap' => 2, 'date' => '2027-01-05'];
            });
    }

    public function test_no_more_than_three_sms_per_booking(): void
    {
        $this->useLive();
        $this->fakeSuccess();

        $booking = $this->makeBooking();
        $service = app(SmsService::class);
        $results = [];

        foreach (['booking', 'confirmed', 'cancelled', 'reminder'] as $i => $type) {
            $results[] = $service->sendForBooking($booking, $type, 'Savannah Grill: 6 Jan 2027 15:00, 2 guests. Test '.$i);
        }

        $this->assertSame(['sent', 'sent', 'sent', 'skipped'], array_map(fn ($r) => $r->status, $results));
        $this->assertSame('booking_cap', $results[3]->errorCode);
        Http::assertSentCount(3);
        $this->assertSame(3, SmsLog::where('booking_id', $booking->id)->where('status', 'sent')->count());
        $this->assertSame(1, SmsLog::where('booking_id', $booking->id)->where('status', 'skipped')->where('error_code', 'booking_cap')->count());
    }

    public function test_invalid_phone_is_skipped_and_nothing_is_sent(): void
    {
        $this->useLive();
        Http::fake();

        $booking = $this->makeBooking(['phone' => '+447911123456']);

        (new SendBookingSms($booking->id, 'raw-token-123'))->handle();

        Http::assertNothingSent();
        $log = SmsLog::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('skipped', $log->status);
        $this->assertSame('invalid_phone', $log->error_code);
    }

    public function test_no_sms_is_sent_without_an_sms_choice(): void
    {
        $this->useLive();
        Http::fake();

        foreach (['none', 'whatsapp'] as $channel) {
            $booking = $this->makeBooking(['reminder_channel' => $channel]);

            (new SendBookingSms($booking->id, 'raw-token-123'))->handle();
            (new SendBookingStatusSms($booking->id, 'confirmed'))->handle();
            (new SendBookingReminderSms($booking->id, 'raw-token-123'))->handle();
        }

        Http::assertNothingSent();
        $this->assertSame(0, SmsLog::count());
    }

    public function test_reports_page_shows_sms_sent_per_day_scoped_to_the_restaurant(): void
    {
        $restA = Restaurant::defaultId();
        $restB = Restaurant::create([
            'name' => 'Harbor Bistro',
            'slug' => 'harbor-bistro',
            'cuisine' => 'Seafood',
            'area' => 'Karen',
            'price_range' => 4,
            'is_published' => true,
        ])->id;

        $bookingA = $this->makeBooking(['restaurant_id' => $restA]);
        $bookingB = $this->makeBooking(['restaurant_id' => $restB]);

        $created = '2027-01-05 10:00:00';
        $rows = [
            ['booking_id' => $bookingA->id, 'type' => 'booking', 'status' => 'sent', 'provider_message_id' => 'ATXid_1', 'error_code' => null, 'created_at' => $created],
            ['booking_id' => $bookingA->id, 'type' => 'reminder', 'status' => 'skipped', 'provider_message_id' => null, 'error_code' => 'daily_cap', 'created_at' => $created],
            ['booking_id' => $bookingA->id, 'type' => 'confirmed', 'status' => 'failed', 'provider_message_id' => null, 'error_code' => 'http_500', 'created_at' => $created],
            ['booking_id' => $bookingB->id, 'type' => 'booking', 'status' => 'sent', 'provider_message_id' => 'ATXid_2', 'error_code' => null, 'created_at' => $created],
        ];
        DB::table('sms_logs')->insert($rows);

        $report = app(ReportService::class)->build(
            Carbon::parse('2027-01-05', 'Africa/Nairobi'),
            Carbon::parse('2027-01-05', 'Africa/Nairobi'),
            $restA,
        );

        $this->assertSame(1, $report['sms_total']);
        $this->assertSame(1, $report['sms_per_day'][0]['count']);

        $owner = User::factory()->create(['role' => 'owner', 'restaurant_id' => $restA]);

        $this->actingAs($owner)
            ->get(route('owner.reports', ['from' => '2027-01-05', 'to' => '2027-01-05']))
            ->assertOk()
            ->assertSee('SMS sent per day')
            ->assertSee('1 sent')
            ->assertSee('2027-01-05');
    }
}
