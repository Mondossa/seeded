<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Clear rate limiter before each test
        RateLimiter::clear(request()->ip());
    }

    public function test_guest_can_view_login_page(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Welcome Back');
    }

    public function test_guest_can_view_register_page(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Create Account');
        $response->assertSee('Strict Password Requirements');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'test@example.com',
            'password' => bcrypt('SecurePassword123!'),
        ]);

        $response = $this->post('/login', [
            'email'    => 'test@example.com',
            'password' => 'SecurePassword123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(Auth::check());
        $this->assertEquals($user->id, Auth::id());
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email'    => 'test@example.com',
            'password' => bcrypt('SecurePassword123!'),
        ]);

        $response = $this->post('/login', [
            'email'    => 'test@example.com',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertFalse(Auth::check());
    }

    public function test_login_rate_limiting_locks_out_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'limit@example.com',
        ]);

        // Submit 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'email'    => 'limit@example.com',
                'password' => 'WrongPassword123!',
            ]);
            $response->assertSessionHasErrors('email');
        }

        // The 6th attempt should be blocked by the rate limiter
        $response = $this->post('/login', [
            'email'    => 'limit@example.com',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }

    public function test_registration_requires_strong_password(): void
    {
        config(['honeypot.enabled' => false]);

        // Weak password (no uppercase, no symbol, too short)
        $response = $this->post('/register', [
            'name'                  => 'Weak User',
            'email'                 => 'weak@example.com',
            'password'              => '12345',
            'password_confirmation' => '12345',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
    }

    public function test_successful_registration_with_strong_password(): void
    {
        // Disable honeypot for standard feature test to bypass bot checks
        config(['honeypot.enabled' => false]);

        $response = $this->post('/register', [
            'name'                  => 'Secure User',
            'email'                 => 'secure@example.com',
            'password'              => 'StrongPass99#',
            'password_confirmation' => 'StrongPass99#',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(Auth::check());
        $this->assertDatabaseHas('users', ['email' => 'secure@example.com']);
    }

    public function test_registration_blocked_by_honeypot_when_spam_field_filled(): void
    {
        config(['honeypot.enabled' => true]);

        // Spatie Honeypot will reject the request if the honeypot field is filled
        $response = $this->post('/register', [
            'name'                  => 'Bot User',
            'email'                 => 'bot@example.com',
            'password'              => 'StrongPass99#',
            'password_confirmation' => 'StrongPass99#',
            'my_name'               => 'I am a bot', // Filled honeypot field
        ]);

        $response->assertStatus(200); // Honeypot responder returns 200 blank page by default, ignoring the actual controller
        $this->assertFalse(Auth::check());
        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    public function test_logout_invalidates_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $this->assertFalse(Auth::check());
    }
}
