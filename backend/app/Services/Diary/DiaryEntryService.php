<?php

namespace App\Services\Diary;

use App\Enums\TagType;
use App\Models\DiaryEntry;
use App\Models\User;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use App\Services\Tag\TagService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DiaryEntryService
{
    public function __construct(
        private readonly DiaryEntryRepositoryInterface $entries,
        private readonly TagService $tags,
    ) {}

    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = (int) Arr::pull($filters, 'per_page', 15);

        return $this->entries->paginateForUser($user, $filters, $perPage);
    }

    public function create(User $user, array $data): DiaryEntry
    {
        return DB::transaction(function () use ($user, $data) {
            $tagNames = Arr::pull($data, 'tags', []);

            $entry = $this->entries->create($user, $data);

            return $this->entries->syncTags($entry, $this->tags->resolveIds($user, TagType::Diary, $tagNames));
        });
    }

    public function update(DiaryEntry $entry, array $data): DiaryEntry
    {
        return DB::transaction(function () use ($entry, $data) {
            $syncTags = array_key_exists('tags', $data);
            $tagNames = Arr::pull($data, 'tags') ?? [];

            $entry = $this->entries->update($entry, $data);

            if ($syncTags) {
                $entry = $this->entries->syncTags($entry, $this->tags->resolveIds($entry->user, TagType::Diary, $tagNames));
            }

            return $entry;
        });
    }

    public function delete(DiaryEntry $entry): void
    {
        $this->entries->delete($entry);
    }
}
