<?php

namespace Tests\Unit\Task;

use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Services\Task\TaskService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class TaskServiceTest extends TestCase
{
    public function test_listing_open_tasks_rolls_unfinished_ones_over_first(): void
    {
        $user = new User;
        $repository = Mockery::mock(TaskRepositoryInterface::class);
        $repository->shouldReceive('rollOverOpen')
            ->once()
            ->ordered()
            ->withArgs(fn (User $u, CarbonInterface $today) => $u === $user && $today->toDateString() === '2026-12-04')
            ->andReturn(2);
        $repository->shouldReceive('openForUser')->once()->ordered()->with($user)->andReturn(collect());

        (new TaskService($repository))->list($user, ['date' => '2026-12-04']);
    }

    public function test_listing_completed_tasks_never_rolls_over(): void
    {
        $repository = Mockery::mock(TaskRepositoryInterface::class);
        $repository->shouldNotReceive('rollOverOpen');
        $repository->shouldReceive('completedForUser')->once()->withArgs(fn ($u, int $perPage) => $perPage === 10)
            ->andReturn(Mockery::mock(LengthAwarePaginator::class));

        (new TaskService($repository))->list(new User, ['status' => 'completed', 'per_page' => '10']);
    }

    public function test_create_plans_the_task_for_its_due_date(): void
    {
        $user = new User;
        $repository = Mockery::mock(TaskRepositoryInterface::class);
        $repository->shouldReceive('create')->once()->with($user, [
            'title' => 'Plan trip',
            'due_date' => '2027-01-01',
            'first_due_date' => '2027-01-01',
        ])->andReturn(new Task);

        (new TaskService($repository))->create($user, [
            'title' => 'Plan trip', 'due_date' => '2027-01-01', 'date' => '2026-12-31',
        ]);
    }

    public function test_completing_keeps_the_original_completion_time(): void
    {
        $completedAt = Carbon::parse('2026-12-03 09:00:00');
        $task = new Task(['due_date' => '2026-12-03', 'completed_at' => $completedAt]);

        $repository = Mockery::mock(TaskRepositoryInterface::class);
        $repository->shouldReceive('update')->once()
            ->withArgs(fn (Task $t, array $data) => $data['completed_at']->equalTo($completedAt))
            ->andReturn($task);

        (new TaskService($repository))->update($task, ['completed' => true, 'date' => '2026-12-04']);
    }

    public function test_reopening_a_task_due_today_keeps_its_date(): void
    {
        $task = new Task(['due_date' => '2026-12-04', 'completed_at' => now()]);

        $repository = Mockery::mock(TaskRepositoryInterface::class);
        $repository->shouldReceive('update')->once()->with($task, ['completed_at' => null])->andReturn($task);

        (new TaskService($repository))->update($task, ['completed' => false, 'date' => '2026-12-04']);
    }
}
