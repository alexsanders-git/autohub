<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Published posts are public; other statuses are visible only to the author and admins.
     */
    public function view(?User $user, Post $post): bool
    {
        return $post->isPublished() || $this->manage($user, $post);
    }

    public function update(User $user, Post $post): bool
    {
        return $this->manage($user, $post);
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->manage($user, $post);
    }

    private function manage(?User $user, Post $post): bool
    {
        return $user !== null && ($user->is_admin || $post->user_id === $user->id);
    }
}
