<?php

namespace App\Repositories\Eloquent;

use App\Models\Learning;
use App\Models\User;
use App\Repositories\Contracts\LearningRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class LearningRepository implements LearningRepositoryInterface
{
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $category = $filters['category'] ?? null;

        return Learning::query()
            ->whereBelongsTo($user)
            ->with(['category', 'tags'])
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(fn (Builder $q) => $q
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%'));
            })
            // "none" lists the learnings without a category
            ->when($category === 'none', fn (Builder $q) => $q->whereNull('learning_category_id'))
            ->when($category !== null && $category !== 'none', fn (Builder $q) => $q->where('learning_category_id', (int) $category))
            // A learning must carry ALL selected tags
            ->when($filters['tags'] ?? null, function (Builder $q, array $tagIds) {
                foreach ($tagIds as $tagId) {
                    $q->whereHas('tags', fn (Builder $t) => $t->whereKey($tagId));
                }
            })
            ->orderByDesc('learned_on')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(User $user, array $data): Learning
    {
        return $user->learnings()->create($data);
    }

    public function update(Learning $learning, array $data): Learning
    {
        $learning->update($data);

        return $learning->refresh()->load(['category', 'tags']);
    }

    public function syncTags(Learning $learning, array $tagIds): Learning
    {
        $learning->tags()->sync($tagIds);

        return $learning->load(['category', 'tags']);
    }

    public function delete(Learning $learning): void
    {
        $learning->delete();
    }
}
