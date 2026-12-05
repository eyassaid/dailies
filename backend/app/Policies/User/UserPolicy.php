<?php

namespace App\Policies\User;

use App\Models\User;

/** Managing other accounts (approval, storage limits) is for admins only. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, User $target): bool
    {
        return $user->is_admin;
    }
}
