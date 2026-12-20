<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\StaffUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class StaffSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const ENV_KEYS = ['OWNER_EMAIL', 'OWNER_PASSWORD', 'RECEPTION_EMAIL', 'RECEPTION_PASSWORD'];

    protected function tearDown(): void
    {
        foreach (self::ENV_KEYS as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        parent::tearDown();
    }

    private function setEnv(string $key, string $value): void
    {
        putenv("$key=$value");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    public function test_staff_passwords_are_hashed_and_never_stored_plain(): void
    {
        $this->setEnv('OWNER_EMAIL', 'owner@example.test');
        $this->setEnv('OWNER_PASSWORD', 'a-strong-test-pass');

        $this->seed(StaffUserSeeder::class);

        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $stored = DB::table('users')->where('id', $user->id)->value('password');

        $this->assertNotSame('a-strong-test-pass', $stored);
        $this->assertTrue(Hash::check('a-strong-test-pass', $stored));
        $this->assertTrue(str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2'));
    }

    public function test_seeder_refuses_sample_passwords_in_production(): void
    {
        $this->setEnv('OWNER_EMAIL', 'owner@example.test');
        $this->setEnv('OWNER_PASSWORD', 'savannah-owner');
        $this->app->detectEnvironment(fn () => 'production');

        try {
            (new StaffUserSeeder)->run();
            $this->fail('The seeder should refuse a sample password in production.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sample password', $e->getMessage());
            $this->assertStringNotContainsString('savannah-owner', $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    public function test_seeder_still_runs_in_production_with_a_strong_password(): void
    {
        $this->setEnv('OWNER_EMAIL', 'owner@example.test');
        $this->setEnv('OWNER_PASSWORD', 'a-strong-test-pass');
        $this->app->detectEnvironment(fn () => 'production');

        (new StaffUserSeeder)->run();

        $this->assertSame(1, User::count());
    }

    private function staffUser(string $email = 'staff@example.test', string $password = 'right-password'): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => 'owner',
            'password' => $password,
        ]);
    }

    private function failLogin(string $email, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->from('/login')->post('/login', [
                'email' => $email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }
    }

    public function test_email_and_ip_are_locked_after_five_failed_tries(): void
    {
        $user = $this->staffUser();

        $this->failLogin($user->email, 5);
        $this->assertGuest();

        // The right password is refused during the lock, with a plain message.
        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'right-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertStringContainsString('Too many failed tries', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_the_lock_is_per_email_and_ip(): void
    {
        $locked = $this->staffUser('locked@example.test');
        $other = $this->staffUser('other@example.test');

        $this->failLogin($locked->email, 5);

        // Same IP, another email: still allowed.
        $this->post('/login', [
            'email' => $other->email,
            'password' => 'right-password',
        ])->assertRedirect('/owner');
        $this->assertAuthenticatedAs($other);
        $this->post('/logout');

        // Same email, another IP: still allowed.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->post('/login', [
            'email' => $locked->email,
            'password' => 'right-password',
        ])->assertRedirect('/owner');
        $this->assertAuthenticatedAs($locked);
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $user = $this->staffUser();

        $this->get('/login')->assertOk();
        $before = session()->getId();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'right-password',
        ])->assertRedirect('/owner');

        $this->assertNotSame($before, session()->getId());
    }

    public function test_logout_clears_the_session(): void
    {
        $user = $this->staffUser();

        $this->actingAs($user)
            ->withSession(['staff_last_activity' => now()->getTimestamp()])
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertNull(session('staff_last_activity'));
    }

    public function test_staff_session_expires_after_two_hours_without_activity(): void
    {
        $user = $this->staffUser();

        $this->actingAs($user)
            ->withSession(['staff_last_activity' => now()->subHours(2)->subMinute()->getTimestamp()])
            ->get('/owner')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_staff_session_stays_open_inside_two_hours(): void
    {
        $user = $this->staffUser();

        $this->actingAs($user)
            ->withSession(['staff_last_activity' => now()->subMinutes(119)->getTimestamp()])
            ->get('/owner')
            ->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertGreaterThan(now()->subMinutes(1)->getTimestamp(), session('staff_last_activity'));
    }
}
