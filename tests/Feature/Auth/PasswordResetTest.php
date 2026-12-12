<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_to_existing_user(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://autohub.test']);
        $user = User::factory()->create(['email' => 'ivan@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ivan@example.com'])
            ->assertAccepted();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, 'https://autohub.test/reset-password?token=')
                && str_contains($url, 'email=ivan%40example.com');
        });
    }

    public function test_response_is_the_same_for_unknown_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])
            ->assertAccepted()
            ->assertJsonStructure(['message']);

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_token_and_old_tokens_are_revoked(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ivan@example.com']);
        $user->createToken('old-device');

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ivan@example.com']);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'ivan@example.com',
            'password' => 'newSecret123',
            'password_confirmation' => 'newSecret123',
        ])->assertOk();

        $this->assertTrue(Hash::check('newSecret123', $user->fresh()->password));
        $this->assertCount(0, $user->tokens()->get());
    }

    public function test_reset_token_expires_after_15_minutes(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ivan@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ivan@example.com']);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->travel(16)->minutes();

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'ivan@example.com',
            'password' => 'newSecret123',
            'password_confirmation' => 'newSecret123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_invalid_token_is_rejected(): void
    {
        User::factory()->create(['email' => 'ivan@example.com']);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'invalid',
            'email' => 'ivan@example.com',
            'password' => 'newSecret123',
            'password_confirmation' => 'newSecret123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
