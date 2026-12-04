<?php

namespace Tests\Unit\Goal;

use App\Models\Goal;
use App\Models\GoalEntry;
use App\Services\Goal\GoalProgressCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class GoalRangeStatsTest extends TestCase
{
    private function goal(string $frequency, int $min, ?int $max, array $entries, string $createdAt): Goal
    {
        $goal = new Goal(['frequency' => $frequency, 'min_target' => $min, 'max_target' => $max]);
        $goal->created_at = CarbonImmutable::parse($createdAt);

        return $goal->setRelation('entries', collect($entries)->map(
            fn ($value, $start) => new GoalEntry(['period_start' => $start, 'value' => $value]),
        )->values());
    }

    private function stats(Goal $goal, string $start, string $end, string $today): array
    {
        return GoalProgressCalculator::rangeStats($goal, CarbonImmutable::parse($start), CarbonImmutable::parse($end), CarbonImmutable::parse($today));
    }

    public function test_current_period_counts_once_accomplished(): void
    {
        $goal = $this->goal('daily', 1, null, ['2026-12-03' => 1, '2026-12-04' => 1], '2026-12-03');

        $stats = $this->stats($goal, '2026-11-29', '2026-12-05', '2026-12-04');

        $this->assertSame(2, $stats['evaluated']);
        $this->assertSame(2, $stats['accomplished']);
        $this->assertSame(2, $stats['streak']);
        $this->assertTrue($stats['current_accomplished']);
    }

    public function test_periods_before_creation_and_in_the_future_are_ignored(): void
    {
        $goal = $this->goal('daily', 1, null, [], '2026-12-02');

        $stats = $this->stats($goal, '2026-11-29', '2026-12-05', '2026-12-04');

        $this->assertSame(2, $stats['evaluated']); // Dec 2 + Dec 3 (Dec 4 still open)
        $this->assertSame(0, $stats['accomplished']);
        $this->assertSame(0.0, $stats['hit_rate']);
        $this->assertSame(0, $stats['streak']);
    }

    public function test_nothing_to_evaluate_gives_null_rate(): void
    {
        $goal = $this->goal('monthly', 5, null, ['2026-12-01' => 2], '2026-12-01');

        $stats = $this->stats($goal, '2026-11-29', '2026-12-05', '2026-12-04');

        $this->assertSame(0, $stats['evaluated']);
        $this->assertNull($stats['hit_rate']);
        $this->assertSame(2, $stats['current_value']);
    }

    public function test_monthly_goal_over_a_30_day_window_spanning_two_months(): void
    {
        $goal = $this->goal('monthly', 3, 5, ['2026-11-01' => 9, '2026-12-01' => 3], '2026-10-15');

        $stats = $this->stats($goal, '2026-11-05', '2026-12-04', '2026-12-04');

        $this->assertSame(2, $stats['evaluated']);  // November (finished) + December (already met)
        $this->assertSame(2, $stats['accomplished']);
        $this->assertSame(2, $stats['streak']);     // October had no entry
    }

    public function test_values_are_capped_at_the_maximum(): void
    {
        $goal = $this->goal('daily', 2, 4, ['2026-12-04' => 9], '2026-12-01');

        $this->assertSame(4, GoalProgressCalculator::valueFor($goal, CarbonImmutable::parse('2026-12-04')));
    }
}
