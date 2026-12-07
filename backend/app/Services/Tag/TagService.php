<?php

namespace App\Services\Tag;

use App\Models\Tag;
use App\Models\User;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Support\Collection;

class TagService
{
    public function __construct(private readonly TagRepositoryInterface $repository) {}

    /** @return Collection<int, Tag> */
    public function list(User $user, ?string $search = null): Collection
    {
        return $this->repository->allForUser($user, $search ? Tag::normalizeName($search) : null);
    }

    public function create(User $user, array $data): Tag
    {
        $tag = $this->repository->create($user, ['name' => Tag::normalizeName($data['name'])]);

        return $tag->setAttribute('diary_entries_count', 0)->setAttribute('learnings_count', 0);
    }

    public function update(Tag $tag, array $data): Tag
    {
        return $this->repository->update($tag, ['name' => Tag::normalizeName($data['name'])]);
    }

    public function delete(Tag $tag): void
    {
        $this->repository->delete($tag);
    }

    /**
     * Turn free-text tag names into tag ids, creating the tags that don't exist yet.
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    public function resolveIds(User $user, array $names): array
    {
        $names = collect($names)
            ->map(fn (string $name) => Tag::normalizeName($name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($names === []) {
            return [];
        }

        return $this->repository->firstOrCreateManyForUser($user, $names)->pluck('id')->all();
    }
}
