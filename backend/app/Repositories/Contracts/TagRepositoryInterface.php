<?php

namespace App\Repositories\Contracts;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Collection;

interface TagRepositoryInterface
{
    /** @return Collection<int, Tag> */
    public function allForUser(User $user, ?string $search = null): Collection;

    /**
     * @param  array<int, string>  $names  already-normalized tag names
     * @return Collection<int, Tag>
     */
    public function firstOrCreateManyForUser(User $user, array $names): Collection;

    public function create(User $user, array $data): Tag;

    public function update(Tag $tag, array $data): Tag;

    public function delete(Tag $tag): void;
}
