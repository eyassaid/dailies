<?php

namespace App\Repositories\Contracts;

use App\Models\Learning;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LearningRepositoryInterface
{
    /**
     * @param  array{search?: string, category?: int|string, tags?: array<int, int>}  $filters
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function create(User $user, array $data): Learning;

    /** Updates the learning and returns it fresh with its category and tags loaded. */
    public function update(Learning $learning, array $data): Learning;

    /**
     * @param  array<int, int>  $tagIds
     */
    public function syncTags(Learning $learning, array $tagIds): Learning;

    public function delete(Learning $learning): void;
}
