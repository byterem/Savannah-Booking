<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OwnerAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(): Booking
    {
        return Booking::create([
            'starts_at' => now()->addDay()->setTime(19, 0),
            'ends_at' => now()->addDay()->setTime(20, 30),
            'party_size' => 2,
            'name' => 'Test Guest',
            'phone' => '0700000000',
            'status' => 'pending',
            'deposit_required' => false,
            'deposit_paid' => false,
            'cancel_token' => Str::random(40),
        ]);
    }

    public function test_guest_is_redirected_to_login_from_owner_pages(): void
    {
        $this->get('/owner')->assertRedirect('/login');
        $this->get('/owner/calendar')->assertRedirect('/login');
    }

    public function test_guest_cannot_confirm_cancel_or_mark_deposit(): void
    {
        $booking = $this->makeBooking();

        $this->post(route('owner.bookings.confirm', $booking))->assertRedirect('/login');
        $this->post(route('owner.bookings.cancel', $booking))->assertRedirect('/login');
        $this->post(route('owner.bookings.deposit', $booking))->assertRedirect('/login');

        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertFalse($booking->fresh()->deposit_paid);
    }

    public function test_owner_can_log_in(): void
    {
        $user = User::factory()->create([
            'role' => 'owner',
            'password' => 'test-owner-pass',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'test-owner-pass',
        ])->assertRedirect('/owner');

        $this->assertAuthenticatedAs($user);
    }

    public function test_receptionist_can_log_in(): void
    {
        $user = User::factory()->create([
            'role' => 'receptionist',
            'password' => 'test-reception-pass',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'test-reception-pass',
        ])->assertRedirect('/owner');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'role' => 'owner',
            'password' => 'test-owner-pass',
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_signs_the_user_out(): void
    {
        $user = User::factory()->create(['role' => 'owner']);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_there_is_no_public_sign_up(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
