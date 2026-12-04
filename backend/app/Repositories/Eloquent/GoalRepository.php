<?php

namespace App\Repositories\Eloquent;

use App\Models\Goal;
use App\Models\User;
use App\Repositories\Contracts\GoalRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class GoalRepository implements GoalRepositoryInterface
{
    public function allForUser(User $user, array $filters, CarbonInterface $since): Collection
    {
        return Goal::query()
            ->whereBelongsTo($user)
            ->when($filters['frequency'] ?? null, fn (Builder $q, string $frequency) => $q->where('frequency', $frequency))
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where('title', 'like', '%'.$search.'%'))
            ->with(['entries' => fn (HasMany $q) => $this->entriesSince($q, $since)])
            ->orderByRaw("case frequency when 'daily' then 1 when 'weekly' then 2 else 3 end")
            ->orderBy('id')
            ->get();
    }

    public function loadEntries(Goal $goal, CarbonInterface $since): Goal
    {
        return $goal->load(['entries' => fn (HasMany $q) => $this->entriesSince($q, $since)]);
    }

    public function create(User $user, array $data): Goal
    {
        return $user->goals()->create($data);
    }

    public function update(Goal $goal, array $data): Goal
    {
        $goal->update($data);

        return $goal->refresh();
    }

    public function delete(Goal $goal): void
    {
        $goal->delete();
    }

    public function upsertEntry(Goal $goal, CarbonInterface $periodStart, int $value): void
    {
        $goal->entries()->updateOrCreate(
            ['period_start' => $periodStart->toDateString()],
            ['value' => $value],
        );
    }

    public function deleteEntries(Goal $goal): void
    {
        $goal->entries()->delete();
    }

    private function entriesSince(HasMany $query, CarbonInterface $since): HasMany
    {
        return $query->where('period_start', '>=', $since->toDateString())->orderBy('period_start');
    }
}
