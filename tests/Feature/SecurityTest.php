<?php

namespace Tests\Feature;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(array $override = []): Booking
    {
        $start = Carbon::parse('2027-01-05 13:00');
        $token = $override['cancel_token'] ?? Str::random(40);

        $booking = Booking::create(array_merge([
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(90),
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
            'status' => 'confirmed',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => $token,
        ], $override));
        $booking->plainCancelToken = $token;

        return $booking;
    }

    public function test_guest_name_and_phone_are_encrypted_in_database_but_readable_on_model(): void
    {
        $booking = $this->makeBooking();

        $row = DB::table('bookings')->where('id', $booking->id)->first();

        $this->assertNotSame('Test Diner', $row->name);
        $this->assertStringNotContainsString('Test Diner', $row->name);
        $this->assertNotSame('0700000000', $row->phone);
        $this->assertStringNotContainsString('0700000000', $row->phone);

        $fresh = Booking::findOrFail($booking->id);
        $this->assertSame('Test Diner', $fresh->name);
        $this->assertSame('0700000000', $fresh->phone);
    }

    public function test_the_same_name_encrypts_differently_each_time(): void
    {
        $first = $this->makeBooking();
        $second = $this->makeBooking();

        $values = DB::table('bookings')->orderBy('id')->pluck('name')->all();

        $this->assertCount(2, $values);
        $this->assertNotSame($values[0], $values[1]);
    }

    public function test_security_headers_are_present_on_pages(): void
    {
        foreach (['/', '/login'] as $path) {
            $response = $this->get($path);
            $response->assertOk();

            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

            $csp = $response->headers->get('Content-Security-Policy');
            $this->assertNotNull($csp);
            $this->assertStringContainsString("default-src 'self'", $csp);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("script-src 'self'", $csp);

            // HSTS is for HTTPS production only.
            $response->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_security_headers_are_present_on_error_responses(): void
    {
        $response = $this->get('/no-such-page');

        $response->assertNotFound();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Content-Security-Policy');
    }

    public function test_hsts_header_is_sent_in_production_only(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $response = $this->get('/login');
        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_encryption_migration_encrypts_existing_rows_and_can_be_undone(): void
    {
        $migration = require database_path('migrations/2027_01_07_000001_encrypt_booking_guest_details.php');
        $booking = $this->makeBooking();

        // Undo: rows become plain text again.
        $migration->down();
        $row = DB::table('bookings')->where('id', $booking->id)->first();
        $this->assertSame('Test Diner', $row->name);
        $this->assertSame('0700000000', $row->phone);

        // Redo: existing rows get encrypted again and the model still reads them.
        $migration->up();
        $row = DB::table('bookings')->where('id', $booking->id)->first();
        $this->assertNotSame('Test Diner', $row->name);
        $this->assertNotSame('0700000000', $row->phone);
        $this->assertSame('Test Diner', Booking::findOrFail($booking->id)->name);
        $this->assertSame('0700000000', Booking::findOrFail($booking->id)->phone);
    }

    public function test_login_page_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get('/login')->assertOk();
        }

        $this->get('/login')->assertStatus(429);
    }

    public function test_cancel_action_is_rate_limited(): void
    {
        $booking = $this->makeBooking();
        $url = '/r/savannah-grill/booking/'.$booking->plainCancelToken.'/cancel';

        for ($i = 0; $i < 10; $i++) {
            $this->post($url)->assertRedirect();
        }

        $this->post($url)->assertStatus(429);
    }

    public function test_session_cookie_is_http_only_lax_and_secure_in_production(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        $previous = getenv('APP_ENV');
        putenv('APP_ENV=production');
        $_ENV['APP_ENV'] = 'production';
        $_SERVER['APP_ENV'] = 'production';

        try {
            $config = require config_path('session.php');
            $this->assertTrue($config['secure']);
            $this->assertTrue($config['http_only']);
            $this->assertSame('lax', $config['same_site']);
        } finally {
            putenv($previous === false ? 'APP_ENV' : 'APP_ENV='.$previous);
            unset($_ENV['APP_ENV'], $_SERVER['APP_ENV']);
        }
    }
}
