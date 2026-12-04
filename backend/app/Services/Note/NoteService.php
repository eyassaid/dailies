<?php

namespace App\Services\Note;

use App\Models\Note;
use App\Models\User;
use App\Repositories\Contracts\NoteRepositoryInterface;
use App\Services\Tag\TagService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class NoteService
{
    public function __construct(
        private readonly NoteRepositoryInterface $notes,
        private readonly TagService $tags,
    ) {}

    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = (int) Arr::pull($filters, 'per_page', 15);

        return $this->notes->paginateForUser($user, $filters, $perPage);
    }

    public function create(User $user, array $data): Note
    {
        return DB::transaction(function () use ($user, $data) {
            $tagNames = Arr::pull($data, 'tags', []);

            $note = $this->notes->create($user, $data);

            return $this->notes->syncTags($note, $this->tags->resolveIds($user, $tagNames));
        });
    }

    public function update(Note $note, array $data): Note
    {
        return DB::transaction(function () use ($note, $data) {
            $syncTags = array_key_exists('tags', $data);
            $tagNames = Arr::pull($data, 'tags') ?? [];

            $note = $this->notes->update($note, $data);

            if ($syncTags) {
                $note = $this->notes->syncTags($note, $this->tags->resolveIds($note->user, $tagNames));
            }

            return $note;
        });
    }

    public function delete(Note $note): void
    {
        $this->notes->delete($note);
    }
}
