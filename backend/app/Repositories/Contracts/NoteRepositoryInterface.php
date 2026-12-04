<?php

namespace App\Repositories\Contracts;

use App\Models\Note;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NoteRepositoryInterface
{
    /**
     * @param  array{search?: string, tags?: array<int, int>, from?: string, to?: string}  $filters
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function create(User $user, array $data): Note;

    /** Updates the note and returns it fresh with its tags loaded. */
    public function update(Note $note, array $data): Note;

    /**
     * @param  array<int, int>  $tagIds
     */
    public function syncTags(Note $note, array $tagIds): Note;

    public function delete(Note $note): void;
}
