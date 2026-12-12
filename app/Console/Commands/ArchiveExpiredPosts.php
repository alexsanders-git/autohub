<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Notifications\PostExpired;
use App\Services\PostStatusService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Archives active posts whose expiry date has passed and emails their authors.
 * Scheduled daily in routes/console.php.
 */
#[Signature('posts:archive-expired')]
#[Description('Archive active posts whose expiry date has passed and notify their authors')]
class ArchiveExpiredPosts extends Command
{
    public function handle(PostStatusService $statuses): int
    {
        $count = 0;

        Post::query()
            ->where('status', PostStatus::Active)
            ->where('expires_at', '<=', now())
            ->with('user')
            ->chunkById(200, function ($posts) use ($statuses, &$count) {
                foreach ($posts as $post) {
                    $statuses->expire($post);
                    $post->save();
                    $post->user->notify(new PostExpired($post));
                    $count++;
                }
            });

        $this->info("Archived posts: {$count}.");

        return self::SUCCESS;
    }
}
