<?php

namespace Tests\Unit\Goal;

use App\Models\Goal;
use App\Models\GoalEntry;
use App\Services\Goal\GoalProgressCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class GoalProgressCalculatorTest extends TestCase
{
    private function goal(string $frequency, int $min, ?int $max, array $entries, string $createdAt = '2026-01-01'): Goal
    {
        $goal = new Goal(['frequency' => $frequency, 'min_target' => $min, 'max_target' => $max]);
        $goal->created_at = CarbonImmutable::parse($createdAt);

        return $goal->setRelation('entries', collect($entries)->map(
            fn ($value, $start) => new GoalEntry(['period_start' => $start, 'value' => $value]),
        )->values());
    }

    public function test_summarizes_current_period_and_seven_period_history(): void
    {
        $goal = $this->goal('daily', 2, 4, ['2026-12-02' => 1, '2026-12-03' => 2, '2026-12-04' => 3]);

        $summary = GoalProgressCalculator::summarize($goal, CarbonImmutable::parse('2026-12-04'));

        $this->assertSame([
            'period_start' => '2026-12-04',
            'period_end' => '2026-12-04',
            'value' => 3,
            'accomplished' => true,
            'max_reached' => false,
        ], $summary['current']);

        $this->assertCount(7, $summary['history']);
        $this->assertSame('2026-11-28', $summary['history'][0]['period_start']);
        $this->assertSame(['2026-12-02', 1, false], [$summary['history'][4]['period_start'], $summary['history'][4]['value'], $summary['history'][4]['accomplished']]);
        $this->assertTrue($summary['history'][5]['accomplished']);
    }

    public function test_values_are_capped_at_max_and_flag_max_reached(): void
    {
        $goal = $this->goal('monthly', 5, 8, ['2026-12-01' => 12]);

        $current = GoalProgressCalculator::summarize($goal, CarbonImmutable::parse('2026-12-20'))['current'];

        $this->assertSame(8, $current['value']);
        $this->assertTrue($current['max_reached']);
        $this->assertSame('2026-12-31', $current['period_end']);
    }

    public function test_periods_before_the_goal_existed_are_not_tracked(): void
    {
        $goal = $this->goal('weekly', 1, 1, [], createdAt: '2026-11-25'); // created in the week of Sun Nov 22

        $history = GoalProgressCalculator::summarize($goal, CarbonImmutable::parse('2026-12-04'))['history'];

        $this->assertSame([false, false, false, false, false, true, true], array_column($history, 'tracked'));
    }

    public function test_without_a_maximum_values_are_not_capped_and_max_is_never_reached(): void
    {
        $goal = $this->goal('daily', 5, null, ['2026-12-04' => 40]);

        $current = GoalProgressCalculator::summarize($goal, CarbonImmutable::parse('2026-12-04'))['current'];

        $this->assertSame(40, $current['value']);
        $this->assertTrue($current['accomplished']);
        $this->assertFalse($current['max_reached']);
    }

    public function test_parse_date_falls_back_to_today(): void
    {
        CarbonImmutable::setTestNow('2026-12-04 15:00:00');

        $this->assertSame('2026-12-05', GoalProgressCalculator::parseDate('2026-12-05')->toDateString());
        $this->assertSame('2026-12-04', GoalProgressCalculator::parseDate('not-a-date')->toDateString());
        $this->assertSame('2026-12-04', GoalProgressCalculator::parseDate(null)->toDateString());
    }
}
