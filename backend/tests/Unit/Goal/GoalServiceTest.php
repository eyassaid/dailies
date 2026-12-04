<?php

namespace Tests\Unit\Goal;

use App\Enums\GoalFrequency;
use App\Models\Goal;
use App\Models\User;
use App\Repositories\Contracts\GoalRepositoryInterface;
use App\Services\Goal\GoalService;
use Carbon\CarbonInterface;
use Mockery;
use Tests\TestCase;

class GoalServiceTest extends TestCase
{
    private function goal(array $attributes = []): Goal
    {
        return new Goal(array_merge(['frequency' => 'daily', 'min_target' => 2, 'max_target' => 5], $attributes));
    }

    public function test_record_progress_clamps_value_to_max_and_uses_period_start(): void
    {
        $goal = $this->goal(['frequency' => 'weekly']);

        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('upsertEntry')
            ->once()
            ->withArgs(fn (Goal $g, CarbonInterface $start, int $value) => $g === $goal
                && $start->toDateString() === '2026-11-29' // Sunday of that week
                && $value === 5)
            ->andReturnNull();
        $repository->shouldReceive('loadEntries')->once()->andReturn($goal);

        (new GoalService($repository))->recordProgress($goal, 99, '2026-12-04');
    }

    public function test_without_a_maximum_the_count_is_only_bounded_by_the_global_limit(): void
    {
        $goal = $this->goal(['max_target' => null]);

        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('upsertEntry')->once()->withArgs(fn ($g, $start, int $value) => $value === 250);
        $repository->shouldReceive('loadEntries')->once()->andReturn($goal);

        (new GoalService($repository))->recordProgress($goal, 250, '2026-12-04');
    }

    public function test_record_progress_never_goes_below_zero(): void
    {
        $goal = $this->goal();

        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('upsertEntry')->once()->withArgs(fn ($g, $start, int $value) => $value === 0);
        $repository->shouldReceive('loadEntries')->once()->andReturn($goal);

        (new GoalService($repository))->recordProgress($goal, -3, '2026-12-04');
    }

    public function test_changing_frequency_deletes_history(): void
    {
        $goal = $this->goal(['frequency' => 'daily']);
        $updated = $this->goal(['frequency' => 'weekly']);

        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('update')->once()->with($goal, ['frequency' => 'weekly'])->andReturn($updated);
        $repository->shouldReceive('deleteEntries')->once()->with($updated);
        $repository->shouldReceive('loadEntries')->once()->andReturn($updated);

        (new GoalService($repository))->update($goal, ['frequency' => 'weekly', 'date' => '2026-12-04']);
    }

    public function test_other_updates_keep_history(): void
    {
        $goal = $this->goal(['frequency' => 'daily']);

        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('update')->once()->with($goal, ['title' => 'New', 'frequency' => 'daily'])->andReturn($goal);
        $repository->shouldNotReceive('deleteEntries');
        $repository->shouldReceive('loadEntries')->once()->andReturn($goal);

        (new GoalService($repository))->update($goal, ['title' => 'New', 'frequency' => 'daily']);
    }

    public function test_list_loads_history_window_for_the_requested_frequency(): void
    {
        $user = new User;

        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('allForUser')
            ->once()
            ->withArgs(fn (User $u, array $filters, CarbonInterface $since) => $u === $user
                && $filters === ['frequency' => 'weekly']             // date stripped
                && $since->toDateString() === '2026-10-18')           // 6 weeks before Sunday 2026-11-29
            ->andReturn(collect());

        (new GoalService($repository))->list($user, ['frequency' => 'weekly', 'date' => '2026-12-04']);
    }

    public function test_list_without_frequency_loads_the_monthly_window(): void
    {
        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('allForUser')
            ->once()
            ->withArgs(fn ($u, array $filters, CarbonInterface $since) => $filters === [] && $since->toDateString() === '2026-06-01')
            ->andReturn(collect());

        (new GoalService($repository))->list(new User, ['date' => '2026-12-04']);
    }

    public function test_create_strips_date_from_goal_data(): void
    {
        $user = new User;
        $goal = $this->goal();

        $repository = Mockery::mock(GoalRepositoryInterface::class);
        $repository->shouldReceive('create')->once()->with($user, ['title' => 'Read', 'frequency' => GoalFrequency::Daily->value])->andReturn($goal);
        $repository->shouldReceive('loadEntries')->once()->andReturn($goal);

        $this->assertSame($goal, (new GoalService($repository))->create($user, ['title' => 'Read', 'frequency' => 'daily', 'date' => '2026-12-04']));
    }
}
