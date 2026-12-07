<?php

namespace App\Policies\Learning;

use App\Models\Learning;
use App\Models\User;

class LearningPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Learning $learning): bool
    {
        return $user->id === $learning->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Learning $learning): bool
    {
        return $user->id === $learning->user_id;
    }

    public function delete(User $user, Learning $learning): bool
    {
        return $user->id === $learning->user_id;
    }
}
