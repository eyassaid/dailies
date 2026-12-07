<?php

namespace App\Repositories\Contracts;

use App\Models\LearningCategory;
use App\Models\User;
use Illuminate\Support\Collection;

interface LearningCategoryRepositoryInterface
{
    /** @return Collection<int, LearningCategory> with learnings counted */
    public function allForUser(User $user): Collection;

    public function create(User $user, array $data): LearningCategory;

    public function update(LearningCategory $category, array $data): LearningCategory;

    public function delete(LearningCategory $category): void;
}
