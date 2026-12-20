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
        return $this->post('/r/savannah-grill/book', array_merge([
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
            'services.whatsapp.templates.owner_alert' => 'booking_alert_owner',
            'services.whatsapp.templates.booking_reminder' => 'booking_reminder_guest',
            'services.whatsapp.template_language' => 'en_US',
        ]);
    }

    public function test_alert_is_sent_to_the_owner_as_a_template_on_a_new_booking(): void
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
                && $body['type'] === 'template'
                && $body['template']['name'] === 'booking_alert_owner'
                && $body['template']['language'] === ['code' => 'en_US']
                && $body['template']['components'][0]['type'] === 'body'
                && $body['template']['components'][0]['parameters'] === [
                    ['type' => 'text', 'text' => $booking->starts_at->format('D j M Y')],
                    ['type' => 'text', 'text' => $booking->starts_at->format('g:i A')],
                    ['type' => 'text', 'text' => '8'],
                    ['type' => 'text', 'text' => 'Test Diner'],
                    ['type' => 'text', 'text' => '0700000000'],
                    ['type' => 'text', 'text' => 'needs approval'],
                    ['type' => 'text', 'text' => 'None'],
                    ['type' => 'text', 'text' => 'KES 5,000 needed'],
                ];
        });
    }

    public function test_owner_phone_and_template_name_follow_config(): void
    {
        $this->useCloud();
        config([
            'services.whatsapp.owner_number' => '0712345678',
            'services.whatsapp.templates.owner_alert' => 'custom_alert',
        ]);
        Http::fake();

        $this->book()->assertRedirect();

        Http::assertSent(function (ClientRequest $request) {
            $body = $request->data();

            return $body['to'] === '254712345678'
                && $body['template']['name'] === 'custom_alert';
        });
    }

    public function test_alert_includes_special_requests_in_the_template(): void
    {
        $this->useCloud();
        Http::fake();

        $this->book(['special_requests' => 'Allergy to nuts'])->assertRedirect();

        Http::assertSent(function (ClientRequest $request) {
            $parameters = $request->data()['template']['components'][0]['parameters'] ?? [];

            return ($parameters[6] ?? null) === ['type' => 'text', 'text' => 'Allergy to nuts'];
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
        $this->get('/r/savannah-grill/booking/'.$raw)->assertOk();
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
            ->withArgs(function (string $message, array $context = []) use ($booking) {
                $text = $message.' '.json_encode($context);

                return $message === 'WhatsApp owner alert failed'
                    && $context === ['booking_id' => $booking->id, 'error' => RuntimeException::class]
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
