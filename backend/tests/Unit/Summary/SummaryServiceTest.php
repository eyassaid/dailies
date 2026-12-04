<?php

namespace Tests\Unit\Summary;

use App\Models\User;
use App\Repositories\Contracts\GoalRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Services\Summary\SummaryService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class SummaryServiceTest extends TestCase
{
    private function service(?TaskRepositoryInterface $tasks = null, ?GoalRepositoryInterface $goals = null): SummaryService
    {
        $goals ??= tap(Mockery::mock(GoalRepositoryInterface::class), fn ($m) => $m->shouldReceive('allForUser')->andReturn(collect()));

        return new SummaryService($goals, $tasks ?? Mockery::mock(TaskRepositoryInterface::class));
    }

    public function test_range_bounds(): void
    {
        $today = CarbonImmutable::parse('2026-12-04');
        $service = $this->service();

        $this->assertSame(['2026-11-29', '2026-12-05'], array_map(fn ($d) => $d->toDateString(), $service->bounds('week', $today)));
        $this->assertSame(['2026-12-01', '2026-12-31'], array_map(fn ($d) => $d->toDateString(), $service->bounds('month', $today)));
        $this->assertSame(['2026-11-05', '2026-12-04'], array_map(fn ($d) => $d->toDateString(), $service->bounds('30d', $today)));
    }

    public function test_today_and_query_window_follow_the_users_timezone(): void
    {
        Carbon::setTestNow('2026-12-05 02:00:00'); // UTC; still Dec 4 in Los Angeles
        CarbonImmutable::setTestNow('2026-12-05 02:00:00');
        $user = new User;

        $tasks = Mockery::mock(TaskRepositoryInterface::class);
        $tasks->shouldReceive('rollOverOpen')->once()
            ->withArgs(fn ($u, CarbonInterface $today) => $today->toDateString() === '2026-12-04');
        $tasks->shouldReceive('openForUser')->once()->andReturn(collect());
        $tasks->shouldReceive('completedBetween')->once()
            ->withArgs(fn ($u, CarbonInterface $from, CarbonInterface $to) =>
                // Sun Nov 29 00:00 → Sat Dec 5 23:59:59 Los Angeles time, expressed in UTC
                $from->toDateTimeString() === '2026-11-29 08:00:00' && $to->toDateTimeString() === '2026-12-06 07:59:59')
            ->andReturn(collect([CarbonImmutable::parse('2026-12-05 01:00:00')])); // Dec 4, 17:00 local

        $summary = $this->service($tasks)->build($user, 'week', 'America/Los_Angeles');

        $this->assertSame('2026-12-04', $summary['range']['today']);
        $this->assertSame(['date' => '2026-12-04', 'completed' => 1, 'future' => false], $summary['tasks']['daily'][5]);
        $this->assertSame(1, $summary['tasks']['completed']);
    }
}
