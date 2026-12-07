<?php

namespace Tests\Unit\Expense;

use App\Models\User;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Services\Expense\ExpenseService;
use Carbon\CarbonInterface;
use Mockery;
use Tests\TestCase;

class ExpenseServiceTest extends TestCase
{
    public function test_month_summary_formats_totals_and_adds_them_up(): void
    {
        $user = new User;

        $repository = Mockery::mock(ExpenseRepositoryInterface::class);
        $repository->shouldReceive('totalsByCategory')
            ->once()
            ->with($user, Mockery::on(fn (CarbonInterface $month) => $month->format('Y-m-d') === '2026-12-01'))
            ->andReturn(collect([
                (object) ['category' => 'housing', 'total' => '900', 'count' => '1'],
                (object) ['category' => 'food', 'total' => 42.75, 'count' => 2],
            ]));

        $summary = (new ExpenseService($repository))->monthSummary($user, '2026-12');

        $this->assertSame([
            'month' => '2026-12',
            'total' => '942.75',
            'by_category' => [
                ['category' => 'housing', 'total' => '900.00', 'count' => 1],
                ['category' => 'food', 'total' => '42.75', 'count' => 2],
            ],
        ], $summary);
    }

    public function test_month_summary_of_an_empty_month(): void
    {
        $repository = Mockery::mock(ExpenseRepositoryInterface::class);
        $repository->shouldReceive('totalsByCategory')->once()->andReturn(collect());

        $summary = (new ExpenseService($repository))->monthSummary(new User, '2026-02');

        $this->assertSame(['month' => '2026-02', 'total' => '0.00', 'by_category' => []], $summary);
    }

    public function test_for_month_asks_the_repository_for_that_month(): void
    {
        $user = new User;

        $repository = Mockery::mock(ExpenseRepositoryInterface::class);
        $repository->shouldReceive('forUserInMonth')
            ->once()
            ->with($user, Mockery::on(fn (CarbonInterface $month) => $month->format('Y-m') === '2027-01'))
            ->andReturn(collect());

        $this->assertCount(0, (new ExpenseService($repository))->forMonth($user, '2027-01'));
    }
}
