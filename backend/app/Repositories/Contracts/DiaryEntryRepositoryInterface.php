<?php

namespace App\Repositories\Contracts;

use App\Models\DiaryEntry;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DiaryEntryRepositoryInterface
{
    /**
     * @param  array{search?: string, tags?: array<int, int>, from?: string, to?: string}  $filters
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function create(User $user, array $data): DiaryEntry;

    /** Updates the entry and returns it fresh with its tags loaded. */
    public function update(DiaryEntry $entry, array $data): DiaryEntry;

    /**
     * @param  array<int, int>  $tagIds
     */
    public function syncTags(DiaryEntry $entry, array $tagIds): DiaryEntry;

    public function delete(DiaryEntry $entry): void;
}
