<?php

namespace App\Policies\Learning;

use App\Models\LearningCategory;
use App\Models\User;

class LearningCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LearningCategory $category): bool
    {
        return $user->id === $category->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, LearningCategory $category): bool
    {
        return $user->id === $category->user_id;
    }

    public function delete(User $user, LearningCategory $category): bool
    {
        return $user->id === $category->user_id;
    }
}
