<?php

namespace App\Policies;

use App\Models\User;

/**
 * User management is for administrators only.
 * An administrator cannot delete their own account (to avoid locking themselves out).
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_admin;
    }

    public function view(User $actor, User $user): bool
    {
        return $actor->is_admin;
    }

    public function create(User $actor): bool
    {
        return $actor->is_admin;
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->is_admin;
    }

    public function delete(User $actor, User $user): bool
    {
        return $actor->is_admin && $actor->isNot($user);
    }

    public function deleteAny(User $actor): bool
    {
        return $actor->is_admin;
    }
}
