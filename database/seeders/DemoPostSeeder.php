<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo posts for local development of the frontend. Runs only in the local environment.
 */
class DemoPostSeeder extends Seeder
{
    public const SELLER_EMAIL = 'seller@autohub.local';

    public const SELLER_PASSWORD = 'seller123';

    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DemoPostSeeder skipped: it only runs in the local environment.');

            return;
        }

        $seller = User::firstOrNew(['email' => self::SELLER_EMAIL]);
        $seller->forceFill([
            'first_name' => 'Demo',
            'last_name' => 'Seller',
            'phone' => $seller->phone ?? '+380000000001',
            'password' => self::SELLER_PASSWORD,
            'email_verified_at' => $seller->email_verified_at ?? now(),
        ])->save();

        // Top up to 30 demo posts, so re-running does not keep adding more.
        $missing = 30 - $seller->posts()->withTrashed()->count();

        if ($missing > 0) {
            Post::factory()->count($missing)->for($seller)->published()->create();
        }

        $this->command?->info('Demo seller: '.self::SELLER_EMAIL.' / '.self::SELLER_PASSWORD);
    }
}
