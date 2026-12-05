<?php

namespace App\Repositories\Eloquent;

use App\Models\DiaryEntry;
use App\Models\User;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class DiaryEntryRepository implements DiaryEntryRepositoryInterface
{
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return DiaryEntry::query()
            ->whereBelongsTo($user)
            ->with('tags')
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(fn (Builder $q) => $q
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%'));
            })
            // An entry must carry ALL selected tags
            ->when($filters['tags'] ?? null, function (Builder $q, array $tagIds) {
                foreach ($tagIds as $tagId) {
                    $q->whereHas('tags', fn (Builder $t) => $t->whereKey($tagId));
                }
            })
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('entry_date', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('entry_date', '<=', $to))
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(User $user, array $data): DiaryEntry
    {
        return $user->diaryEntries()->create($data);
    }

    public function update(DiaryEntry $entry, array $data): DiaryEntry
    {
        $entry->update($data);

        return $entry->refresh()->load('tags');
    }

    public function syncTags(DiaryEntry $entry, array $tagIds): DiaryEntry
    {
        $entry->tags()->sync($tagIds);

        return $entry->load('tags');
    }

    public function delete(DiaryEntry $entry): void
    {
        $entry->delete();
    }
}
