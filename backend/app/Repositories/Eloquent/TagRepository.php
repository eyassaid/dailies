<?php

namespace App\Repositories\Eloquent;

use App\Models\Tag;
use App\Models\User;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TagRepository implements TagRepositoryInterface
{
    public function allForUser(User $user, ?string $search = null): Collection
    {
        return Tag::query()
            ->whereBelongsTo($user)
            ->when($search, fn (Builder $q, string $search) => $q->where('name', 'like', '%'.$search.'%'))
            ->withCount(['diaryEntries', 'learnings'])
            ->orderBy('name')
            ->get();
    }

    public function firstOrCreateManyForUser(User $user, array $names): Collection
    {
        return collect($names)->map(
            fn (string $name) => $user->tags()->firstOrCreate(['name' => $name])
        );
    }

    public function create(User $user, array $data): Tag
    {
        return $user->tags()->create($data);
    }

    public function update(Tag $tag, array $data): Tag
    {
        $tag->update($data);

        return $tag->refresh()->loadCount(['diaryEntries', 'learnings']);
    }

    public function delete(Tag $tag): void
    {
        $tag->delete();
    }
}
