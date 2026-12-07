<?php

namespace App\Services\Learning;

use App\Enums\TagType;
use App\Models\Learning;
use App\Models\User;
use App\Repositories\Contracts\LearningRepositoryInterface;
use App\Services\Tag\TagService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class LearningService
{
    public function __construct(
        private readonly LearningRepositoryInterface $learnings,
        private readonly TagService $tags,
    ) {}

    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = (int) Arr::pull($filters, 'per_page', 15);

        return $this->learnings->paginateForUser($user, $filters, $perPage);
    }

    public function create(User $user, array $data): Learning
    {
        return DB::transaction(function () use ($user, $data) {
            $tagNames = Arr::pull($data, 'tags') ?? [];

            $learning = $this->learnings->create($user, $this->mapCategory($data));

            return $this->learnings->syncTags($learning, $this->tags->resolveIds($user, TagType::Learning, $tagNames));
        });
    }

    public function update(Learning $learning, array $data): Learning
    {
        return DB::transaction(function () use ($learning, $data) {
            $syncTags = array_key_exists('tags', $data);
            $tagNames = Arr::pull($data, 'tags') ?? [];

            $learning = $this->learnings->update($learning, $this->mapCategory($data));

            if ($syncTags) {
                $learning = $this->learnings->syncTags($learning, $this->tags->resolveIds($learning->user, TagType::Learning, $tagNames));
            }

            return $learning;
        });
    }

    public function delete(Learning $learning): void
    {
        $this->learnings->delete($learning);
    }

    /** The API calls it `category_id`; the column is `learning_category_id`. */
    private function mapCategory(array $data): array
    {
        if (array_key_exists('category_id', $data)) {
            $data['learning_category_id'] = Arr::pull($data, 'category_id');
        }

        return $data;
    }
}
