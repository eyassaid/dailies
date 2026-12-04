<?php

namespace App\Repositories\Contracts;

use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TaskRepositoryInterface
{
    /**
     * Move every open task due before $today to $today. Returns how many were moved.
     */
    public function rollOverOpen(User $user, CarbonInterface $today): int;

    /** @return Collection<int, Task> open tasks, soonest first */
    public function openForUser(User $user): Collection;

    /** Completed tasks, most recently completed first. */
    public function completedForUser(User $user, int $perPage = 20): LengthAwarePaginator;

    /**
     * Completion timestamps (UTC) of tasks completed within [$from, $to].
     *
     * @return Collection<int, \Carbon\CarbonInterface>
     */
    public function completedBetween(User $user, CarbonInterface $from, CarbonInterface $to): Collection;

    public function create(User $user, array $data): Task;

    public function update(Task $task, array $data): Task;

    public function delete(Task $task): void;
}
