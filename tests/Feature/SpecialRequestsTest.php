<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DiningTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SpecialRequestsTest extends TestCase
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

    private function book(array $override = [])
    {
        return $this->post('/r/savannah-grill/book', array_merge([
            'date' => '2027-01-05',
            'time' => '13:00',
            'party_size' => 2,
            'name' => 'Test Diner',
            'phone' => '0700000000',
        ], $override));
    }

    public function test_diner_form_shows_the_special_requests_field(): void
    {
        $this->get('/r/savannah-grill/book')
            ->assertOk()
            ->assertSee('Special requests (optional)')
            ->assertSee('name="special_requests"', false)
            ->assertSee('maxlength="300"', false);
    }

    public function test_special_requests_are_saved_encrypted_in_the_database(): void
    {
        $this->book(['special_requests' => 'Window seat, one high chair'])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertSame('Window seat, one high chair', $booking->special_requests);

        $raw = DB::table('bookings')->where('id', $booking->id)->value('special_requests');
        $this->assertNotNull($raw);
        $this->assertStringNotContainsString('Window seat', $raw);
        $this->assertStringNotContainsString('high chair', $raw);
        $this->assertNotSame('Window seat, one high chair', $raw);
    }

    public function test_special_requests_are_optional_and_limited_to_300_characters(): void
    {
        $this->book()->assertRedirect();
        $this->assertNull(Booking::firstOrFail()->special_requests);

        $this->from('/')
            ->book(['special_requests' => str_repeat('a', 301)])
            ->assertSessionHasErrors('special_requests');

        $this->assertSame(1, Booking::count());
    }

    public function test_staff_booking_saves_special_requests_encrypted_and_today_shows_them(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->post(route('owner.bookings.store'), [
                'date' => '2027-01-05',
                'time' => '13:00',
                'party_size' => 4,
                'name' => 'Phone Guest',
                'phone' => '0700000000',
                'special_requests' => 'Birthday cake at the end',
            ])
            ->assertRedirect(route('owner.today'));

        $booking = Booking::firstOrFail();
        $this->assertSame('Birthday cake at the end', $booking->special_requests);

        $raw = DB::table('bookings')->where('id', $booking->id)->value('special_requests');
        $this->assertStringNotContainsString('Birthday', $raw);

        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk()
            ->assertSee('Requests: Birthday cake at the end')
            ->assertSee('Source: Staff');
    }

    public function test_staff_form_refuses_special_requests_over_300_characters(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->from(route('owner.bookings.create'))
            ->post(route('owner.bookings.store'), [
                'date' => '2027-01-05',
                'time' => '13:00',
                'party_size' => 4,
                'name' => 'Phone Guest',
                'phone' => '0700000000',
                'special_requests' => str_repeat('a', 301),
            ])
            ->assertSessionHasErrors('special_requests');

        $this->assertSame(0, Booking::count());
    }

    public function test_whatsapp_alert_includes_the_special_requests(): void
    {
        config([
            'services.whatsapp.mode' => 'cloud',
            'services.whatsapp.token' => 'test-whatsapp-token',
            'services.whatsapp.phone_id' => 'test-phone-id',
            'services.whatsapp.owner_number' => '254700000001',
        ]);
        Http::fake();

        $this->book([
            'party_size' => 6,
            'special_requests' => 'Allergy to nuts',
        ])->assertRedirect();

        Http::assertSent(function (ClientRequest $request) {
            $parameters = $request->data()['template']['components'][0]['parameters'] ?? [];

            return ($parameters[6] ?? null) === ['type' => 'text', 'text' => 'Allergy to nuts'];
        });
    }
}
