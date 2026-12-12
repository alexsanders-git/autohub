<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ivan',
            'last_name' => 'Petrenko',
            'email' => 'Ivan@Example.com',
            'phone' => '+380 (50) 123-45-67',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }

    public function test_user_can_register_and_receives_verification_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', $this->payload());

        $response->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'first_name', 'last_name', 'email', 'phone', 'is_verified']])
            ->assertJsonPath('user.is_verified', false)
            ->assertJsonPath('user.email', 'ivan@example.com')
            ->assertJsonPath('user.phone', '+380501234567');

        $user = User::firstWhere('email', 'ivan@example.com');
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_validates_required_fields(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'phone', 'password', 'password_confirmation']);
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['password_confirmation' => 'other123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_phone_must_be_in_international_format(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['phone' => '0501234567']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_email_and_phone_must_be_unique(): void
    {
        User::factory()->create(['email' => 'ivan@example.com', 'phone' => '+380501234567']);

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone']);
    }
}
