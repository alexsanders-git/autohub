<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_admin_can_log_in(): void
    {
        $this->seed(AdminSeeder::class);
        // Running twice must not fail or create duplicates.
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', AdminSeeder::EMAIL)->count());

        $this->postJson('/api/v1/auth/login', [
            'email' => AdminSeeder::EMAIL,
            'password' => AdminSeeder::PASSWORD,
        ])
            ->assertOk()
            ->assertJsonPath('user.is_admin', true)
            ->assertJsonPath('user.is_verified', true);
    }

    public function test_registration_cannot_grant_admin_rights(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Ivan',
            'last_name' => 'Petrenko',
            'email' => 'ivan@example.com',
            'phone' => '+380501234567',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_admin' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('user.is_admin', false);

        $this->assertFalse(User::firstWhere('email', 'ivan@example.com')->is_admin);
    }

    public function test_admin_middleware_allows_only_admins(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'admin'])
            ->get('/api/v1/test-admin-only', fn () => ['ok' => true]);

        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->withToken($user->createToken('t')->plainTextToken)
            ->getJson('/api/v1/test-admin-only')
            ->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->withToken($admin->createToken('t')->plainTextToken)
            ->getJson('/api/v1/test-admin-only')
            ->assertOk();
    }
}
