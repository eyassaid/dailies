<?php

namespace App\Repositories\Contracts;

use App\Enums\TagType;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Collection;

interface TagRepositoryInterface
{
    /** @return Collection<int, Tag> the user's tags of one type, with their usage counted */
    public function allForUser(User $user, TagType $type, ?string $search = null): Collection;

    /**
     * @param  array<int, string>  $names  already-normalized tag names
     * @return Collection<int, Tag>
     */
    public function firstOrCreateManyForUser(User $user, TagType $type, array $names): Collection;

    public function create(User $user, array $data): Tag;

    public function update(Tag $tag, array $data): Tag;

    public function delete(Tag $tag): void;
}
