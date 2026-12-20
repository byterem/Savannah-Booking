<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $reception;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->reception = User::factory()->create(['role' => 'receptionist']);
    }

    public function test_guests_are_redirected_to_login_for_all_report_routes(): void
    {
        $this->get(route('owner.reports'))->assertRedirect(route('login'));
        $this->get(route('owner.reports.export'))->assertRedirect(route('login'));
        $this->get(route('owner.reports.print'))->assertRedirect(route('login'));
    }

    public function test_receptionists_get_403_for_all_report_routes(): void
    {
        $this->actingAs($this->reception)->get(route('owner.reports'))->assertForbidden();
        $this->actingAs($this->reception)->get(route('owner.reports.export'))->assertForbidden();
        $this->actingAs($this->reception)->get(route('owner.reports.print'))->assertForbidden();
    }

    public function test_empty_range_shows_empty_state_and_zero_metrics(): void
    {
        $response = $this->actingAs($this->owner)
            ->get(route('owner.reports', ['from' => '2027-01-01', 'to' => '2027-01-07']));

        $response->assertOk()
            ->assertSee('No bookings in this date range');

        $report = app(ReportService::class)->build(
            Carbon::parse('2027-01-01', 'Africa/Nairobi'),
            Carbon::parse('2027-01-07', 'Africa/Nairobi')
        );

        $this->assertSame(0, $report['current']['total_bookings']);
        $this->assertSame(0, $report['current']['total_guests']);
        $this->assertSame(0.0, $report['current']['avg_party_size']);
        $this->assertSame(0.0, $report['current']['no_show_rate']);
        $this->assertSame(0.0, $report['current']['cancellation_rate']);
        $this->assertSame(0.0, $report['changes']['total_bookings']);
    }

    public function test_report_numbers_and_previous_period_comparison(): void
    {
        // Previous period: 2027-01-01 to 2027-01-07 (2 bookings, 6 guests)
        $this->makeBooking('2027-01-02 13:00:00', 2, 'completed', 'online', false, false, '2027-01-01 13:00:00');
        $this->makeBooking('2027-01-05 19:00:00', 4, 'confirmed', 'staff', false, false, '2027-01-03 19:00:00');

        // Current period: 2027-01-08 to 2027-01-14 (4 bookings, 18 guests)
        $this->makeBooking('2027-01-08 12:00:00', 2, 'completed', 'online', false, false, '2027-01-06 12:00:00');
        $this->makeBooking('2027-01-10 19:00:00', 4, 'cancelled', 'online', false, false, '2027-01-06 19:00:00');
        $this->makeBooking('2027-01-12 20:00:00', 4, 'no_show', 'staff', false, false, '2027-01-10 20:00:00');
        $this->makeBooking('2027-01-14 18:00:00', 8, 'confirmed', 'online', true, true, '2027-01-10 18:00:00');

        $report = app(ReportService::class)->build(
            Carbon::parse('2027-01-08', 'Africa/Nairobi'),
            Carbon::parse('2027-01-14', 'Africa/Nairobi')
        );

        $curr = $report['current'];
        $this->assertSame(4, $curr['total_bookings']);
        $this->assertSame(18, $curr['total_guests']);
        $this->assertSame(4.5, $curr['avg_party_size']);
        $this->assertSame(25.0, $curr['no_show_rate']);
        $this->assertSame(25.0, $curr['cancellation_rate']);
        $this->assertSame(75.0, $curr['online_share']);
        $this->assertSame(25.0, $curr['staff_share']);
        $this->assertSame(1, $curr['deposits_due']);
        $this->assertSame(1, $curr['deposits_paid']);
        $this->assertSame(3.0, $curr['avg_days_ahead']);

        // Previous period comparison: 4 vs 2 = +100%, 18 vs 6 = +200%
        $this->assertSame(100.0, $report['changes']['total_bookings']);
        $this->assertSame(200.0, $report['changes']['total_guests']);

        // Page renders all numbers
        $this->actingAs($this->owner)
            ->get(route('owner.reports', ['from' => '2027-01-08', 'to' => '2027-01-14']))
            ->assertOk()
            ->assertSee('Total bookings')
            ->assertSee('+100.0% vs prior')
            ->assertSee('Busy times');
    }

    public function test_single_day_and_near_midnight_nairobi_boundaries(): void
    {
        $this->makeBooking('2027-02-10 00:05:00', 2, 'confirmed', 'online', false, false, '2027-02-09 10:00:00');
        $this->makeBooking('2027-02-10 23:55:00', 3, 'confirmed', 'online', false, false, '2027-02-09 10:00:00');
        $this->makeBooking('2027-02-09 23:59:59', 4, 'confirmed', 'online', false, false, '2027-02-08 10:00:00');
        $this->makeBooking('2027-02-11 00:00:01', 5, 'confirmed', 'online', false, false, '2027-02-09 10:00:00');

        $report = app(ReportService::class)->build(
            Carbon::parse('2027-02-10', 'Africa/Nairobi'),
            Carbon::parse('2027-02-10', 'Africa/Nairobi')
        );

        $this->assertSame(1, $report['days']);
        $this->assertSame(2, $report['current']['total_bookings']);
        $this->assertSame(5, $report['current']['total_guests']);
    }

    public function test_csv_export_without_personal_data_has_no_store_and_expected_columns(): void
    {
        Log::spy();

        $table = DiningTable::create(['name' => 'Table 1', 'seats' => 4]);
        $booking = $this->makeBooking('2027-03-01 18:00:00', 4, 'confirmed', 'online', false, false, '2027-02-28 12:00:00', 'Alice Secret', '0712345678');
        $booking->tables()->attach($table->id);

        $response = $this->actingAs($this->owner)
            ->get(route('owner.reports.export', ['from' => '2027-03-01', 'to' => '2027-03-01']));

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Date,Time,"Party size",Status,Source,"Deposit status",Tables,"Created date"', $csv);
        $this->assertStringNotContainsString('Guest name', $csv);
        $this->assertStringNotContainsString('Alice Secret', $csv);
        $this->assertStringNotContainsString('0712345678', $csv);
        $this->assertStringContainsString('Table 1', $csv);

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
            return $message === 'Bookings CSV exported'
                && $context['user_id'] === $this->owner->id
                && $context['include_personal'] === false
                && ! str_contains(json_encode($context), 'Alice Secret')
                && ! str_contains(json_encode($context), '0712345678');
        })->once();
    }

    public function test_csv_export_with_personal_data_and_formula_injection_guard(): void
    {
        Log::spy();

        $this->makeBooking('2027-03-02 19:00:00', 2, 'confirmed', 'staff', false, false, '2027-03-01 10:00:00', '=SUM(A1:A2)', '+254712345678');

        $response = $this->actingAs($this->owner)
            ->get(route('owner.reports.export', [
                'from' => '2027-03-02',
                'to' => '2027-03-02',
                'include_personal' => '1',
            ]));

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('"Guest name",Phone', $csv);
        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
        $this->assertStringContainsString("'+254712345678", $csv);

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
            return $message === 'Bookings CSV exported'
                && $context['user_id'] === $this->owner->id
                && $context['include_personal'] === true
                && ! str_contains(json_encode($context), 'SUM')
                && ! str_contains(json_encode($context), '254712345678');
        })->once();
    }

    public function test_formula_injection_guard_prefixes_all_dangerous_leading_characters(): void
    {
        foreach (['=cmd', '+123', '-456', '@foo', "\tbar", "\rbaz"] as $input) {
            $this->assertSame("'".$input, ReportService::sanitizeCsvCell($input));
        }

        $this->assertSame('Safe Name', ReportService::sanitizeCsvCell('Safe Name'));
    }

    public function test_print_view_returns_no_store_header(): void
    {
        $response = $this->actingAs($this->owner)
            ->get(route('owner.reports.print', ['from' => '2027-01-01', 'to' => '2027-01-07']));

        $response->assertOk()
            ->assertSee('Savannah Grill — Summary Report')
            ->assertHeader('Cache-Control');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    private function makeBooking(
        string $startsAt,
        int $partySize,
        string $status,
        string $source,
        bool $depositRequired,
        bool $depositPaid,
        string $createdAt,
        string $name = 'Fake Guest',
        string $phone = '0700000000'
    ): Booking {
        $start = Carbon::parse($startsAt, 'Africa/Nairobi');

        $booking = Booking::create([
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(90),
            'party_size' => $partySize,
            'name' => $name,
            'phone' => $phone,
            'status' => $status,
            'source' => $source,
            'deposit_required' => $depositRequired,
            'deposit_paid' => $depositPaid,
            'cancel_token' => Str::random(32),
        ]);

        // Set created_at explicitly without touching encrypted columns.
        Booking::whereKey($booking->id)->update(['created_at' => Carbon::parse($createdAt, 'Africa/Nairobi')]);

        return $booking->fresh();
    }
}
