<?php

namespace Tests\Feature\Api;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ConfirmNewEmail;
use App\Notifications\EmailChangeRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'ivan@example.com',
            'phone' => '+380501234567',
            'password' => 'secret123',
        ]);
    }

    private function loginToken(string $password = 'secret123', string $device = 'web'): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => $password,
            'device_name' => $device,
        ])->assertOk()->json('token');
    }

    public function test_profile_endpoints_require_authentication(): void
    {
        $this->patchJson('/api/v1/profile', ['first_name' => 'X'])->assertUnauthorized();
        $this->putJson('/api/v1/profile/password')->assertUnauthorized();
        $this->putJson('/api/v1/profile/email')->assertUnauthorized();
        $this->deleteJson('/api/v1/profile')->assertUnauthorized();
        $this->getJson('/api/v1/profile/posts/counts')->assertUnauthorized();
    }

    public function test_user_updates_name_and_phone(): void
    {
        Sanctum::actingAs($this->user);

        $this->patchJson('/api/v1/profile', ['first_name' => 'Petro', 'phone' => '+380 (67) 111-22-33', 'email' => 'other@example.com'])
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Petro')
            ->assertJsonPath('data.last_name', $this->user->last_name)
            ->assertJsonPath('data.phone', '+380671112233')
            // The email is changed only through PUT /profile/email.
            ->assertJsonPath('data.email', 'ivan@example.com');

        // Keeping the own phone is fine, another user's phone is not.
        $this->patchJson('/api/v1/profile', ['phone' => '+380671112233'])->assertOk();
        User::factory()->create(['phone' => '+380991112233']);
        $this->patchJson('/api/v1/profile', ['phone' => '+380991112233', 'first_name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'first_name']);
    }

    public function test_password_change_signs_out_other_devices(): void
    {
        $current = $this->loginToken(device: 'web');
        $other = $this->loginToken(device: 'phone');

        $this->withToken($current)->putJson('/api/v1/profile/password', [
            'current_password' => 'wrong',
            'password' => 'newSecret123',
            'password_confirmation' => 'newSecret123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['current_password']);

        $this->withToken($current)->putJson('/api/v1/profile/password', [
            'current_password' => 'secret123',
            'password' => 'newSecret123',
            'password_confirmation' => 'newSecret123',
        ])->assertOk();

        $this->assertSame(1, $this->user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/v1/profile')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/v1/profile')->assertUnauthorized();

        $this->loginToken('newSecret123');
    }

    public function test_email_change_applies_after_confirmation(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->user);

        $this->putJson('/api/v1/profile/email', ['email' => 'Ivan.New@Example.com', 'password' => 'secret123'])
            ->assertAccepted()
            ->assertJsonPath('user.email', 'ivan@example.com')
            ->assertJsonPath('user.pending_email', 'ivan.new@example.com');

        Notification::assertSentTo($this->user, EmailChangeRequested::class);

        $link = null;
        Notification::assertSentTo(new AnonymousNotifiable, ConfirmNewEmail::class, function (ConfirmNewEmail $notification, array $channels, AnonymousNotifiable $notifiable) use (&$link) {
            $link = $notification->toMail($notifiable)->actionUrl;

            return $notifiable->routes['mail'] === 'ivan.new@example.com';
        });

        // Without FRONTEND_URL the link points straight to the API.
        $this->getJson($link)
            ->assertOk()
            ->assertJsonPath('user.email', 'ivan.new@example.com')
            ->assertJsonPath('user.pending_email', null);

        // The link cannot be used twice.
        $this->getJson($link)->assertForbidden();
    }

    public function test_email_change_validation(): void
    {
        Sanctum::actingAs($this->user);
        User::factory()->create(['email' => 'taken@example.com']);

        $this->putJson('/api/v1/profile/email', ['email' => 'taken@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->putJson('/api/v1/profile/email', ['email' => 'ivan@example.com', 'password' => 'secret123'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'This is already your email address.');
    }

    public function test_outdated_or_forged_confirmation_link_is_rejected(): void
    {
        $this->user->forceFill(['pending_email' => 'new@example.com'])->save();
        $link = fn (string $email) => URL::temporarySignedRoute('api.v1.auth.email-change.confirm', now()->addHour(), [
            'id' => $this->user->id,
            'hash' => sha1($email),
        ], absolute: false);

        $old = $link('first@example.com');
        $this->getJson($old)->assertForbidden();

        $this->getJson($link('new@example.com').'x')->assertForbidden();

        // Someone registered with this address in the meantime.
        User::factory()->create(['email' => 'new@example.com']);
        $this->getJson($link('new@example.com'))->assertUnprocessable();
        $this->assertSame('ivan@example.com', $this->user->refresh()->email);
    }

    public function test_user_deletes_account(): void
    {
        $token = $this->loginToken();
        $post = Post::factory()->for($this->user)->published()->create();

        $this->withToken($token)->deleteJson('/api/v1/profile', ['password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->withToken($token)->deleteJson('/api/v1/profile', ['password' => 'secret123'])->assertNoContent();

        $this->assertSoftDeleted($this->user);
        $this->assertSoftDeleted($post);
        $this->assertSame(0, $this->user->tokens()->count());

        $deleted = User::withTrashed()->find($this->user->id);
        $this->assertSame('Deleted', $deleted->first_name);
        $this->assertNull($deleted->phone);
        $this->assertSame("deleted-{$this->user->id}@deleted.invalid", $deleted->email);

        // The email and phone are free again.
        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Ivan',
            'last_name' => 'Petrenko',
            'email' => 'ivan@example.com',
            'phone' => '+380501234567',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated();
    }

    public function test_post_counts_by_status(): void
    {
        Post::factory()->for($this->user)->count(2)->published()->create();
        Post::factory()->for($this->user)->status(PostStatus::Draft)->create();
        Post::factory()->for($this->user)->published()->create()->delete();
        Post::factory()->published()->create();
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/profile/posts/counts')
            ->assertOk()
            ->assertExactJson(['data' => [
                'draft' => 1, 'pending' => 0, 'active' => 2, 'rejected' => 0, 'sold' => 0, 'archived' => 0, 'total' => 3,
            ]]);
    }
}
