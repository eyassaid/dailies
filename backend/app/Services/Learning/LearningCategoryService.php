<?php

namespace App\Services\Learning;

use App\Models\LearningCategory;
use App\Models\User;
use App\Repositories\Contracts\LearningCategoryRepositoryInterface;
use Illuminate\Support\Collection;

class LearningCategoryService
{
    public function __construct(private readonly LearningCategoryRepositoryInterface $repository) {}

    /** @return Collection<int, LearningCategory> */
    public function list(User $user): Collection
    {
        return $this->repository->allForUser($user);
    }

    public function create(User $user, array $data): LearningCategory
    {
        $category = $this->repository->create($user, ['name' => LearningCategory::normalizeName($data['name'])]);

        return $category->setAttribute('learnings_count', 0);
    }

    public function update(LearningCategory $category, array $data): LearningCategory
    {
        return $this->repository->update($category, ['name' => LearningCategory::normalizeName($data['name'])]);
    }

    /** Its learnings stay, without a category (the foreign key nulls on delete). */
    public function delete(LearningCategory $category): void
    {
        $this->repository->delete($category);
    }
}
