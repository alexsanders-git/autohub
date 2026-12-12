<?php

namespace Database\Seeders;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo seller with posts in different statuses, to try the admin panel and the frontend.
 * Runs only in the local environment; re-running tops up to the same number of posts.
 */
class DemoPostSeeder extends Seeder
{
    public const SELLER_EMAIL = 'seller@autohub.local';

    public const SELLER_PASSWORD = 'seller123';

    /**
     * How many demo posts of each status to keep.
     *
     * @var array<string, int>
     */
    private const COUNTS = [
        'active' => 20,
        'pending' => 4,
        'draft' => 3,
        'sold' => 2,
        'rejected' => 1,
    ];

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
            'phone' => $seller->phone ?? '+10000000001',
            'password' => self::SELLER_PASSWORD,
            'email_verified_at' => $seller->email_verified_at ?? now(),
        ])->save();

        foreach (self::COUNTS as $status => $count) {
            $missing = $count - $seller->posts()->withTrashed()->where('status', $status)->count();

            if ($missing > 0) {
                Post::factory()->count($missing)->for($seller)->status(PostStatus::from($status))->create();
            }
        }

        $this->command?->info('Demo seller: '.self::SELLER_EMAIL.' / '.self::SELLER_PASSWORD);
    }
}
