<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    private function formData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ivan',
            'last_name' => 'Petrenko',
            'email' => 'Ivan@Example.com',
            'phone' => '+380 (50) 123-45-67',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_admin' => false,
            'is_verified' => true,
        ], $overrides);
    }

    public function test_pages_render(): void
    {
        $user = User::factory()->create();

        $this->get('/admin/users')->assertOk();
        $this->get('/admin/users/create')->assertOk();
        $this->get("/admin/users/{$user->id}")->assertOk();
        $this->get("/admin/users/{$user->id}/edit")->assertOk();
    }

    public function test_list_shows_users_and_can_search(): void
    {
        $ivan = User::factory()->create(['first_name' => 'Ivan']);
        $olga = User::factory()->create(['first_name' => 'Olga']);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$ivan, $olga])
            ->searchTable('Ivan')
            ->assertCanSeeTableRecords([$ivan])
            ->assertCanNotSeeTableRecords([$olga]);
    }

    public function test_admin_can_create_user(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm($this->formData(['is_admin' => true]))
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::firstWhere('email', 'ivan@example.com');
        $this->assertNotNull($user);
        $this->assertSame('+380501234567', $user->phone);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertTrue($user->is_admin);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_create_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(CreateUser::class)
            ->fillForm($this->formData([
                'email' => 'taken@example.com',
                'phone' => '0501234567',
                'password' => 'short',
                'password_confirmation' => 'other',
            ]))
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique', 'phone' => 'regex', 'password']);
    }

    public function test_edit_without_password_keeps_the_old_one(): void
    {
        $user = User::factory()->create(['password' => 'oldSecret1']);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['first_name' => 'Renamed', 'password' => '', 'password_confirmation' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('Renamed', $user->first_name);
        $this->assertTrue(Hash::check('oldSecret1', $user->password));
    }

    public function test_admin_can_grant_rights_and_unverify_email(): void
    {
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['is_admin' => true, 'is_verified' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertTrue($user->is_admin);
        $this->assertNull($user->email_verified_at);
    }

    public function test_admin_cannot_remove_own_rights_or_delete_self(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertFormFieldIsDisabled('is_admin')
            ->assertActionHidden(DeleteAction::class)
            ->fillForm(['is_admin' => false])
            ->call('save');

        $this->assertTrue($this->admin->fresh()->is_admin);
    }

    public function test_admin_can_delete_other_user(): void
    {
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($user);
    }

    public function test_admin_can_delete_user_from_the_table(): void
    {
        $user = User::factory()->create();
        $user->createToken('api');

        Livewire::test(ListUsers::class)
            ->assertTableActionVisible(DeleteAction::class, $user)
            ->assertTableActionHidden(DeleteAction::class, $this->admin)
            ->callTableAction(DeleteAction::class, $user);

        $this->assertModelMissing($user);
        // API tokens are removed together with the user.
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_admin_can_bulk_delete_users(): void
    {
        $users = User::factory()->count(2)->create();

        Livewire::test(ListUsers::class)
            ->callTableBulkAction(DeleteBulkAction::class, $users);

        $users->each(fn (User $user) => $this->assertModelMissing($user));
    }

    public function test_view_page_shows_user(): void
    {
        $user = User::factory()->create(['first_name' => 'Ivan']);

        Livewire::test(ViewUser::class, ['record' => $user->getRouteKey()])
            ->assertSee('Ivan');
    }
}
