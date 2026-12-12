<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates (or resets) the local administrator account for the admin panel.
 * Runs only in local/testing environments: the credentials are public.
 */
class AdminSeeder extends Seeder
{
    public const EMAIL = 'admin@autohub.local';

    public const PASSWORD = 'admin123';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('AdminSeeder skipped: it only runs in local/testing environments.');

            return;
        }

        $admin = User::firstOrNew(['email' => self::EMAIL]);

        // forceFill: is_admin is not mass assignable on purpose.
        $admin->forceFill([
            'first_name' => 'Admin',
            'last_name' => 'Autohub',
            // Placeholder: phone is required and unique.
            'phone' => $admin->phone ?? '+10000000000',
            'password' => self::PASSWORD,
            'is_admin' => true,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();

        $this->command?->info('Admin: '.self::EMAIL.' / '.self::PASSWORD.' (/admin)');
    }
}
