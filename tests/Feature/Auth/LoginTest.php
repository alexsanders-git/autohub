<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_with_email_and_password(): void
    {
        User::factory()->create(['email' => 'ivan@example.com', 'password' => 'secret123']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'IVAN@example.com',
            'password' => 'secret123',
            'device_name' => 'tests',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user'])
            ->assertJsonPath('user.is_verified', true);
    }

    public function test_unverified_user_can_log_in(): void
    {
        User::factory()->unverified()->create(['email' => 'ivan@example.com', 'password' => 'secret123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ivan@example.com', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('user.is_verified', false);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'ivan@example.com', 'password' => 'secret123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ivan@example.com', 'password' => 'wrong-pass1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'ivan@example.com', 'password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'ivan@example.com', 'password' => 'wrong-pass1']);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'ivan@example.com', 'password' => 'secret123'])
            ->assertTooManyRequests();
    }

    public function test_profile_returns_current_user(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('tests')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_guest_gets_json_401_even_without_accept_header(): void
    {
        $this->get('/api/v1/profile')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('tests')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertCount(0, $user->tokens()->get());
    }

    public function test_unverified_user_is_blocked_on_verified_routes(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'verified'])
            ->get('/api/v1/test-verified-only', fn () => ['ok' => true]);

        $unverified = User::factory()->unverified()->create();
        $verified = User::factory()->create();

        $this->withToken($unverified->createToken('t')->plainTextToken)
            ->getJson('/api/v1/test-verified-only')
            ->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->withToken($verified->createToken('t')->plainTextToken)
            ->getJson('/api/v1/test-verified-only')
            ->assertOk();
    }
}
