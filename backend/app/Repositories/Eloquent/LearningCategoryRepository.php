<?php

namespace App\Repositories\Eloquent;

use App\Models\LearningCategory;
use App\Models\User;
use App\Repositories\Contracts\LearningCategoryRepositoryInterface;
use Illuminate\Support\Collection;

class LearningCategoryRepository implements LearningCategoryRepositoryInterface
{
    public function allForUser(User $user): Collection
    {
        return LearningCategory::query()
            ->whereBelongsTo($user)
            ->withCount('learnings')
            ->orderBy('name')
            ->get();
    }

    public function create(User $user, array $data): LearningCategory
    {
        return $user->learningCategories()->create($data);
    }

    public function update(LearningCategory $category, array $data): LearningCategory
    {
        $category->update($data);

        return $category->refresh()->loadCount('learnings');
    }

    public function delete(LearningCategory $category): void
    {
        $category->delete();
    }
}
