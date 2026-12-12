<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function verificationUrl(User $user): string
    {
        return (new VerifyEmail)->toMail($user)->actionUrl;
    }

    public function test_link_from_email_verifies_user_without_frontend(): void
    {
        config(['app.frontend_url' => null]);
        $user = User::factory()->unverified()->create();

        $this->getJson($this->verificationUrl($user))
            ->assertOk()
            ->assertJsonPath('user.is_verified', true);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_points_to_frontend_and_its_params_work_on_the_api(): void
    {
        config(['app.frontend_url' => 'https://autohub.test']);
        $user = User::factory()->unverified()->create();

        $url = $this->verificationUrl($user);
        $this->assertStringStartsWith('https://autohub.test/verify-email/'.$user->id.'/', $url);

        // The frontend forwards path and query to the API unchanged.
        $pathAndQuery = substr($url, strlen('https://autohub.test/verify-email/'));

        $this->getJson('/api/v1/auth/email/verify/'.$pathAndQuery)->assertOk();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_expires_after_15_minutes(): void
    {
        config(['app.frontend_url' => null]);
        $user = User::factory()->unverified()->create();
        $url = $this->verificationUrl($user);

        $this->travel(16)->minutes();

        $this->getJson($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_link_is_rejected(): void
    {
        config(['app.frontend_url' => null]);
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();

        $url = str_replace('/verify/'.$user->id.'/', '/verify/'.$other->id.'/', $this->verificationUrl($user));

        $this->getJson($url)->assertForbidden();
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_user_can_request_a_new_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->withToken($user->createToken('t')->plainTextToken)
            ->postJson('/api/v1/auth/email/resend')
            ->assertAccepted();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_user_does_not_get_a_new_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->withToken($user->createToken('t')->plainTextToken)
            ->postJson('/api/v1/auth/email/resend')
            ->assertOk();

        Notification::assertNothingSent();
    }
}
