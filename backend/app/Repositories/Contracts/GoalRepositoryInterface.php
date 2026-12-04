<?php

namespace App\Repositories\Contracts;

use App\Models\Goal;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface GoalRepositoryInterface
{
    /**
     * All of a user's goals (optionally filtered), with entries from $since onwards eager-loaded.
     *
     * @param  array{frequency?: string, search?: string}  $filters
     * @return Collection<int, Goal>
     */
    public function allForUser(User $user, array $filters, CarbonInterface $since): Collection;

    /** Eager-load the goal's entries from $since onwards. */
    public function loadEntries(Goal $goal, CarbonInterface $since): Goal;

    public function create(User $user, array $data): Goal;

    public function update(Goal $goal, array $data): Goal;

    public function delete(Goal $goal): void;

    /** Set the logged value for the period starting on $periodStart (insert or update). */
    public function upsertEntry(Goal $goal, CarbonInterface $periodStart, int $value): void;

    /** Remove the goal's whole history (e.g. when its frequency changes). */
    public function deleteEntries(Goal $goal): void;
}
