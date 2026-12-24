<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmsRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_submissions_are_rate_limited_per_phone_number(): void
    {
        config([
            'restaurant.booking_phone_limit' => 5,
            'restaurant.booking_phone_window_minutes' => 10,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
                ->post('/r/savannah-grill/book', ['phone' => '0712345678'])
                ->assertStatus(302);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.6'])
            ->post('/r/savannah-grill/book', ['phone' => '0712345678'])
            ->assertStatus(429);
    }

    public function test_booking_submissions_are_rate_limited_per_ip_address(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $phone = '07123456'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
                ->post('/r/savannah-grill/book', ['phone' => $phone])
                ->assertStatus(302);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->post('/r/savannah-grill/book', ['phone' => '0712345699'])
            ->assertStatus(429);
    }
}
