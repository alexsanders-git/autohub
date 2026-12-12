<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/**
 * Shared by the admin panel and the API: admins manage all posts, authors manage their own.
 */
class PostPolicy
{
    /**
     * The full list of posts (all statuses, all authors) is for admins only.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    /**
     * Published and recently sold posts are public; other statuses are visible only to the author and admins.
     */
    public function view(?User $user, Post $post): bool
    {
        return $post->isPubliclyVisible() || $this->manage($user, $post);
    }

    /**
     * Only users with a confirmed email may create posts; admins always may.
     */
    public function create(User $user): bool
    {
        return $user->is_admin || $user->hasVerifiedEmail();
    }

    public function update(User $user, Post $post): bool
    {
        return $this->manage($user, $post);
    }

    /**
     * Seller's phone and VIN: only while the post is published (the author and admins always).
     */
    public function viewContacts(?User $user, Post $post): bool
    {
        return $post->isPublished() || $this->manage($user, $post);
    }

    /**
     * Soft delete: the post disappears for everyone but can be restored by an admin.
     */
    public function delete(User $user, Post $post): bool
    {
        return $this->manage($user, $post);
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function restore(User $user, Post $post): bool
    {
        return $user->is_admin;
    }

    public function restoreAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function forceDelete(User $user, Post $post): bool
    {
        return $user->is_admin;
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->is_admin;
    }

    private function manage(?User $user, Post $post): bool
    {
        return $user !== null && ($user->is_admin || $post->user_id === $user->id);
    }
}
