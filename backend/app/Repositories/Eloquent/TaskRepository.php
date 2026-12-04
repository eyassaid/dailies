<?php

namespace App\Repositories\Eloquent;

use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TaskRepository implements TaskRepositoryInterface
{
    public function rollOverOpen(User $user, CarbonInterface $today): int
    {
        return Task::query()
            ->whereBelongsTo($user)
            ->whereNull('completed_at')
            ->whereDate('due_date', '<', $today->toDateString())
            ->update(['due_date' => $today->toDateString()]);
    }

    public function openForUser(User $user): Collection
    {
        return Task::query()
            ->whereBelongsTo($user)
            ->whereNull('completed_at')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();
    }

    public function completedForUser(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return Task::query()
            ->whereBelongsTo($user)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function completedBetween(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Task::query()
            ->whereBelongsTo($user)
            ->whereBetween('completed_at', [$from, $to])
            ->orderBy('completed_at')
            ->get(['completed_at'])
            ->pluck('completed_at');
    }

    public function create(User $user, array $data): Task
    {
        return $user->tasks()->create($data);
    }

    public function update(Task $task, array $data): Task
    {
        $task->update($data);

        return $task->refresh();
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }
}
