<?php

namespace App\Repositories\Cache;

use App\Models\Goal;
use App\Models\GoalEntry;
use App\Models\User;
use App\Repositories\Contracts\GoalRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Collection;

/**
 * Caching decorator around the Eloquent goal repository.
 *
 * Reads of a user's goal list are cached (Redis in the app, array store in tests) as plain
 * arrays of raw column values, never as PHP objects: the cache is configured to unserialize
 * no classes (config/cache.php "serializable_classes"), which blocks gadget-chain attacks.
 * Every write bumps a per-user version number that is part of the cache key, so all of
 * that user's cached lists become unreachable at once — no cache tags needed, works on
 * any cache driver. Stale versions simply expire through their TTL.
 */
class CachedGoalRepository implements GoalRepositoryInterface
{
    public const TTL_SECONDS = 3600;

    public function __construct(
        private readonly GoalRepositoryInterface $inner,
        private readonly Cache $cache,
    ) {}

    public function allForUser(User $user, array $filters, CarbonInterface $since): Collection
    {
        ksort($filters);
        $key = sprintf(
            'goals:user:%d:v%d:%s',
            $user->id,
            $this->version($user->id),
            md5(json_encode([$filters, $since->toDateString()])),
        );

        $rows = $this->cache->remember($key, self::TTL_SECONDS, fn () => $this->inner
            ->allForUser($user, $filters, $since)
            ->map(fn (Goal $goal) => [
                'attributes' => $goal->getAttributes(),
                'entries' => $goal->entries->map(fn (GoalEntry $entry) => $entry->getAttributes())->all(),
            ])
            ->all());

        return $this->hydrate($rows);
    }

    public function loadEntries(Goal $goal, CarbonInterface $since): Goal
    {
        return $this->inner->loadEntries($goal, $since);
    }

    public function create(User $user, array $data): Goal
    {
        $goal = $this->inner->create($user, $data);
        $this->invalidate($user->id);

        return $goal;
    }

    public function update(Goal $goal, array $data): Goal
    {
        $goal = $this->inner->update($goal, $data);
        $this->invalidate($goal->user_id);

        return $goal;
    }

    public function delete(Goal $goal): void
    {
        $this->inner->delete($goal);
        $this->invalidate($goal->user_id);
    }

    public function upsertEntry(Goal $goal, CarbonInterface $periodStart, int $value): void
    {
        $this->inner->upsertEntry($goal, $periodStart, $value);
        $this->invalidate($goal->user_id);
    }

    public function deleteEntries(Goal $goal): void
    {
        $this->inner->deleteEntries($goal);
        $this->invalidate($goal->user_id);
    }

    public static function versionKey(int $userId): string
    {
        return "goals:user:{$userId}:version";
    }

    /**
     * Rebuild goal models (with their entries relation) from cached raw rows.
     *
     * @param  list<array{attributes: array, entries: list<array>}>  $rows
     * @return Collection<int, Goal>
     */
    private function hydrate(array $rows): Collection
    {
        return Goal::hydrate(array_column($rows, 'attributes'))
            ->each(fn (Goal $goal, int $i) => $goal->setRelation('entries', GoalEntry::hydrate($rows[$i]['entries'])));
    }

    private function version(int $userId): int
    {
        return (int) $this->cache->rememberForever(self::versionKey($userId), fn () => 1);
    }

    private function invalidate(int $userId): void
    {
        $this->version($userId); // make sure the key exists so increment() always moves past the default
        $this->cache->increment(self::versionKey($userId));
    }
}
