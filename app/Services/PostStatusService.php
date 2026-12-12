<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Applies a requested status change according to the moderation rules.
 */
class PostStatusService
{
    /**
     * @throws ValidationException
     */
    public function apply(Post $post, ?PostStatus $requested, User $actor): void
    {
        if ($requested === null || $requested === $post->status) {
            return;
        }

        if (! $actor->is_admin) {
            // A post rejected by an admin can only be changed by an admin.
            if ($post->status === PostStatus::Rejected) {
                throw ValidationException::withMessages([
                    'status' => ['This post was rejected by moderation and its status cannot be changed.'],
                ]);
            }

            // With pre-moderation, publishing goes through the admin first.
            if ($requested === PostStatus::Active && config('posts.moderation')) {
                $requested = PostStatus::Pending;
            }
        }

        $post->status = $requested;

        if ($requested === PostStatus::Active && $post->published_at === null) {
            $post->published_at = now();
        }
    }
}
