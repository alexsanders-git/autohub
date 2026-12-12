<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * The only place where a post's status changes: the admin panel, the API and the scheduler
 * all use it, so moderation rules and life cycle dates are the same everywhere.
 * Methods change the model; the caller saves it.
 */
class PostStatusService
{
    /**
     * Sets the requested status.
     *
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

            if (! in_array($requested, PostStatus::authorSelectable(), true)) {
                throw ValidationException::withMessages([
                    'status' => ['This status cannot be set by the author.'],
                ]);
            }

            // With pre-moderation, publishing goes through the admin first.
            if ($requested === PostStatus::Active && $this->moderated($actor)) {
                $requested = PostStatus::Pending;
            }
        }

        $this->setStatus($post, $requested);
    }

    /**
     * After an author edits the content of an active post, it goes back to moderation
     * (only when moderation is enabled; admins' edits never do).
     */
    public function afterContentEdit(Post $post, User $actor): void
    {
        if ($post->status === PostStatus::Active && $this->moderated($actor) && $post->isDirty(Post::CONTENT_ATTRIBUTES)) {
            $this->setStatus($post, PostStatus::Pending);
        }
    }

    /**
     * Renew: an active post gets a new expiry date; an archived one is published again
     * (through moderation when it is enabled).
     *
     * @throws ValidationException
     */
    public function renew(Post $post, User $actor): void
    {
        match ($post->status) {
            PostStatus::Active => $post->expires_at = $this->expiryDate(),
            PostStatus::Archived => $this->apply($post, PostStatus::Active, $actor),
            default => throw ValidationException::withMessages([
                'status' => ['Only active and archived posts can be renewed.'],
            ]),
        };
    }

    /**
     * Scheduler: an active post whose expiry date has passed is archived.
     */
    public function expire(Post $post): void
    {
        $this->setStatus($post, PostStatus::Archived);
    }

    private function setStatus(Post $post, PostStatus $status): void
    {
        $post->status = $status;

        if ($status === PostStatus::Active) {
            $post->published_at ??= now();
            $post->expires_at = $this->expiryDate();
        }

        $post->sold_at = $status === PostStatus::Sold ? now() : null;
    }

    private function moderated(User $actor): bool
    {
        return ! $actor->is_admin && config('posts.moderation');
    }

    private function expiryDate(): Carbon
    {
        return now()->addDays(config('posts.active_days'));
    }
}
