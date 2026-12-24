<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Restaurant;
use App\Sms\SmsMessage;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SmsMessageTest extends TestCase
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

        return $booking->load('restaurant');
    }

    private function link(string $token = 'tokentesttokentesttokentesttokentest1234'): string
    {
        return route('restaurants.booking.show', ['slug' => 'savannah-grill', 'token' => $token]);
    }

    public function test_booking_message_has_restaurant_date_time_party_and_cancel_link(): void
    {
        $booking = $this->makeBooking(['status' => 'pending']);
        $link = $this->link();

        $message = SmsMessage::booking($booking, $link);

        $this->assertStringContainsString('Savannah Grill', $message);
        $this->assertStringContainsString('6 Jan 2027', $message);
        $this->assertStringContainsString('15:00', $message);
        $this->assertStringContainsString('2 guests', $message);
        $this->assertStringContainsString('Pending', $message);
        $this->assertStringContainsString($link, $message);
        $this->assertStringContainsString('Test Guest', $message);
        $this->assertLessThanOrEqual(160, strlen($message));
    }

    public function test_status_and_reminder_messages_have_the_booking_details(): void
    {
        $booking = $this->makeBooking();
        $link = $this->link();

        foreach (['confirmed', 'declined', 'cancelled'] as $status) {
            $message = SmsMessage::status($booking, $status);
            $this->assertStringContainsString('Savannah Grill', $message);
            $this->assertStringContainsString('6 Jan 2027', $message);
            $this->assertStringContainsString('15:00', $message);
            $this->assertStringContainsString('2 guests', $message);
            $this->assertStringContainsString($status, $message);
            $this->assertLessThanOrEqual(160, strlen($message));
        }

        $reminder = SmsMessage::reminder($booking, $link);
        $this->assertStringContainsString('Savannah Grill', $reminder);
        $this->assertStringContainsString('6 Jan 2027', $reminder);
        $this->assertStringContainsString('15:00', $reminder);
        $this->assertStringContainsString('2 guests', $reminder);
        $this->assertStringContainsString($link, $reminder);
        $this->assertStringContainsString('Reminder', $reminder);
        $this->assertLessThanOrEqual(160, strlen($reminder));
    }

    public function test_long_name_and_long_restaurant_name_are_shortened_to_160_gsm_characters(): void
    {
        Restaurant::query()->update([
            'name' => str_repeat('Grill House ', 8).'Café — “Best” 🍖',
        ]);

        $booking = $this->makeBooking([
            'name' => str_repeat('A', 90).' O’Brien – 😀',
        ]);
        $booking->load('restaurant');

        $link = $this->link();
        $messages = [
            SmsMessage::booking($booking, $link),
            SmsMessage::status($booking, 'confirmed'),
            SmsMessage::status($booking, 'declined'),
            SmsMessage::status($booking, 'cancelled'),
            SmsMessage::reminder($booking, $link),
        ];

        foreach ($messages as $message) {
            $this->assertLessThanOrEqual(160, strlen($message), $message);
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9 \r\n@£¥¤_!"#%&\'()*+,\-.\/:;<=>?]+$/', $message);
            $this->assertStringContainsString('6 Jan 2027', $message);
            $this->assertStringContainsString('15:00', $message);
            $this->assertStringContainsString('2 guests', $message);
            $this->assertStringContainsString('Grill', $message);
            $this->assertStringNotContainsString('🍖', $message);
            $this->assertStringNotContainsString('😀', $message);
        }
    }

    public function test_clean_replaces_curly_quotes_and_special_dashes(): void
    {
        $this->assertSame(
            'Cafe "Grill" - Best',
            SmsMessage::clean('Café “Grill” — Best 🍖')
        );
        $this->assertSame("O'Brien's place", SmsMessage::clean('O’Brien’s place'));
    }
}
