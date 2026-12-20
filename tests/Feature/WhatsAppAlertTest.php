<?php

namespace Tests\Feature;

use App\Jobs\SendOwnerWhatsAppAlert;
use App\Models\Booking;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class WhatsAppAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(DiningTableSeeder::class);
    }

    private function book(array $override = []): TestResponse
    {
        return $this->post('/book', array_merge([
            'date' => Carbon::now()->next(Carbon::TUESDAY)->toDateString(),
            'time' => '13:00',
            'party_size' => 6,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ], $override));
    }

    private function useCloud(): void
    {
        config([
            'services.whatsapp.mode' => 'cloud',
            'services.whatsapp.token' => 'test-whatsapp-token',
            'services.whatsapp.phone_id' => 'test-phone-id',
            'services.whatsapp.owner_number' => '254700000001',
        ]);
    }

    public function test_alert_is_sent_to_the_owner_on_a_new_booking(): void
    {
        $this->useCloud();
        Http::fake();

        $this->book(['party_size' => 8])->assertRedirect();

        $booking = Booking::firstOrFail();

        Http::assertSent(function (ClientRequest $request) use ($booking) {
            $body = $request->data();

            return $request->url() === 'https://graph.facebook.com/v21.0/test-phone-id/messages'
                && $request->hasHeader('Authorization', 'Bearer test-whatsapp-token')
                && $body['messaging_product'] === 'whatsapp'
                && $body['to'] === '254700000001'
                && str_contains($body['text']['body'], $booking->starts_at->format('D j M Y'))
                && str_contains($body['text']['body'], $booking->starts_at->format('g:i A'))
                && str_contains($body['text']['body'], '8 people')
                && str_contains($body['text']['body'], 'Test Diner')
                && str_contains($body['text']['body'], '0700000000')
                && str_contains($body['text']['body'], 'needs approval')
                && str_contains($body['text']['body'], 'Deposit: KES 5,000 needed');
        });
    }

    public function test_booking_still_works_when_whatsapp_fails(): void
    {
        $this->useCloud();
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => 'server error'], 500)]);

        $response = $this->book();

        $this->assertSame(1, Booking::count());
        $booking = Booking::firstOrFail();
        $response->assertRedirect();

        // The link to the diner holds the raw token. The database holds only its hash.
        $raw = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $this->assertSame(40, strlen($raw));
        $this->assertSame(Booking::hashCancelToken($raw), $booking->cancel_token);
        $this->get('/booking/'.$raw)->assertOk();
        $this->assertSame('pending', $booking->status);
    }

    public function test_nothing_is_sent_when_whatsapp_is_not_configured(): void
    {
        config([
            'services.whatsapp.mode' => 'cloud',
            'services.whatsapp.token' => null,
            'services.whatsapp.phone_id' => null,
            'services.whatsapp.owner_number' => null,
        ]);
        Http::fake();

        $this->book()->assertRedirect();

        Http::assertNothingSent();
        $this->assertSame(1, Booking::count());
    }

    public function test_log_mode_writes_the_message_to_the_log_and_sends_nothing(): void
    {
        config(['services.whatsapp.mode' => 'log']);
        Http::fake();
        Log::spy();

        $this->book()->assertRedirect();

        Http::assertNothingSent();

        Log::shouldHaveReceived('info')
            ->withArgs(function (string $message, array $context = []) {
                return $message === 'WhatsApp owner alert (log mode)'
                    && str_contains($context['message'] ?? '', 'Test Diner')
                    && str_contains($context['message'] ?? '', '0700000000');
            });
    }

    public function test_failure_log_does_not_contain_the_diner_name_or_phone(): void
    {
        $booking = Booking::create([
            'starts_at' => Carbon::now()->addDay()->setTime(19, 0),
            'ends_at' => Carbon::now()->addDay()->setTime(20, 30),
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
            'status' => 'confirmed',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => str_repeat('a', 40),
        ]);

        Log::spy();

        $job = new SendOwnerWhatsAppAlert($booking->id);
        $job->failed(new RuntimeException('WhatsApp is down'));

        Log::shouldHaveReceived('error')
            ->withArgs(function (string $message, array $context = []) {
                $text = $message.' '.json_encode($context);

                return $message === 'WhatsApp owner alert failed'
                    && ! str_contains($text, 'Test Diner')
                    && ! str_contains($text, '0700000000');
            });
    }

    public function test_job_retries_a_few_times(): void
    {
        $job = new SendOwnerWhatsAppAlert(1);

        $this->assertSame(3, $job->tries);
        $this->assertGreaterThan(0, $job->backoff);
    }
}
