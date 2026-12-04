<?php

namespace App\Repositories\Eloquent;

use App\Models\Note;
use App\Models\User;
use App\Repositories\Contracts\NoteRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class NoteRepository implements NoteRepositoryInterface
{
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Note::query()
            ->whereBelongsTo($user)
            ->with('tags')
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(fn (Builder $q) => $q
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%'));
            })
            // A note must carry ALL selected tags
            ->when($filters['tags'] ?? null, function (Builder $q, array $tagIds) {
                foreach ($tagIds as $tagId) {
                    $q->whereHas('tags', fn (Builder $t) => $t->whereKey($tagId));
                }
            })
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('note_date', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('note_date', '<=', $to))
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(User $user, array $data): Note
    {
        return $user->notes()->create($data);
    }

    public function update(Note $note, array $data): Note
    {
        $note->update($data);

        return $note->refresh()->load('tags');
    }

    public function syncTags(Note $note, array $tagIds): Note
    {
        $note->tags()->sync($tagIds);

        return $note->load('tags');
    }

    public function delete(Note $note): void
    {
        $note->delete();
    }
}
