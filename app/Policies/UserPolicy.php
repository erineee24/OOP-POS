<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    /** Admins can activate/deactivate anyone except themselves (no locking yourself out). */
    public function toggleActive(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->id !== $target->id;
    }
}
