<?php

namespace App\Services\Tag;

use App\Enums\TagType;
use App\Models\Tag;
use App\Models\User;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Support\Collection;

class TagService
{
    public function __construct(private readonly TagRepositoryInterface $repository) {}

    /** @return Collection<int, Tag> */
    public function list(User $user, TagType $type, ?string $search = null): Collection
    {
        return $this->repository->allForUser($user, $type, $search ? Tag::normalizeName($search) : null);
    }

    public function create(User $user, array $data): Tag
    {
        $type = TagType::from($data['type'] ?? TagType::Diary->value);

        $tag = $this->repository->create($user, ['type' => $type, 'name' => Tag::normalizeName($data['name'])]);

        return $tag->setAttribute($type->countAttribute(), 0);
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
     * Turn free-text tag names into ids of the user's tags of one type, creating the missing ones.
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    public function resolveIds(User $user, TagType $type, array $names): array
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

        return $this->repository->firstOrCreateManyForUser($user, $type, $names)->pluck('id')->all();
    }
}
