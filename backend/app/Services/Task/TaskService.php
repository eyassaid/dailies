<?php

namespace App\Services\Task;

use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Support\ClientDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class TaskService
{
    public function __construct(private readonly TaskRepositoryInterface $tasks) {}

    /**
     * Open tasks (default) or the completed history.
     *
     * Listing open tasks first carries every unfinished task from earlier days over to the
     * user's today, so nothing left unchecked is ever lost.
     *
     * @param  array{status?: string, date?: string, per_page?: int|string}  $filters
     * @return Collection<int, Task>|LengthAwarePaginator
     */
    public function list(User $user, array $filters): Collection|LengthAwarePaginator
    {
        if (($filters['status'] ?? 'open') === 'completed') {
            return $this->tasks->completedForUser($user, (int) ($filters['per_page'] ?? 20));
        }

        $this->tasks->rollOverOpen($user, ClientDate::parse($filters['date'] ?? null));

        return $this->tasks->openForUser($user);
    }

    public function create(User $user, array $data): Task
    {
        $due = $this->dueDate($data['due'], ClientDate::parse($data['date'] ?? null));

        return $this->tasks->create($user, [
            'title' => $data['title'],
            'due_date' => $due,
            'first_due_date' => $due,
        ]);
    }

    /**
     * Edit, reschedule (today/tomorrow), complete or reopen a task.
     */
    public function update(Task $task, array $data): Task
    {
        $today = ClientDate::parse($data['date'] ?? null);
        $attributes = Arr::only($data, ['title']);

        if (isset($data['due'])) {
            // A deliberate reschedule is a new plan, not a carry-over
            $attributes['due_date'] = $attributes['first_due_date'] = $this->dueDate($data['due'], $today);
        }

        if (array_key_exists('completed', $data)) {
            if ($data['completed']) {
                $attributes['completed_at'] = $task->completed_at ?? now();
            } else {
                $attributes['completed_at'] = null;
                // A reopened task from an earlier day belongs to today
                if ($task->due_date->lt($today)) {
                    $attributes['due_date'] = $today->toDateString();
                }
            }
        }

        return $this->tasks->update($task, $attributes);
    }

    public function delete(Task $task): void
    {
        $this->tasks->delete($task);
    }

    private function dueDate(string $due, CarbonImmutable $today): string
    {
        return ($due === 'tomorrow' ? $today->addDay() : $today)->toDateString();
    }
}
