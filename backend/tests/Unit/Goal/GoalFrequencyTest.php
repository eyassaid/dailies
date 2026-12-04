<?php

namespace Tests\Unit\Goal;

use App\Enums\GoalFrequency;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GoalFrequencyTest extends TestCase
{
    public static function periods(): array
    {
        // frequency, date, expected start, expected end
        return [
            'daily' => [GoalFrequency::Daily, '2026-12-04 18:30', '2026-12-04', '2026-12-04'],
            'weekly mid-week' => [GoalFrequency::Weekly, '2026-12-04', '2026-11-29', '2026-12-05'],
            'weekly on sunday' => [GoalFrequency::Weekly, '2026-11-29', '2026-11-29', '2026-12-05'],
            'weekly on saturday' => [GoalFrequency::Weekly, '2026-12-05', '2026-11-29', '2026-12-05'],
            'weekly across months' => [GoalFrequency::Weekly, '2026-12-01', '2026-11-29', '2026-12-05'],
            'monthly' => [GoalFrequency::Monthly, '2026-12-04', '2026-12-01', '2026-12-31'],
            'monthly february' => [GoalFrequency::Monthly, '2028-02-15', '2028-02-01', '2028-02-29'],
        ];
    }

    #[DataProvider('periods')]
    public function test_period_bounds(GoalFrequency $frequency, string $date, string $start, string $end): void
    {
        $day = CarbonImmutable::parse($date);

        $this->assertSame($start, $frequency->periodStart($day)->toDateString());
        $this->assertSame($end, $frequency->periodEnd($day)->toDateString());
    }

    public function test_shift_moves_whole_periods(): void
    {
        $this->assertSame('2026-11-28', GoalFrequency::Daily->shift(CarbonImmutable::parse('2026-12-04'), -6)->toDateString());
        $this->assertSame('2026-10-18', GoalFrequency::Weekly->shift(CarbonImmutable::parse('2026-11-29'), -6)->toDateString());
        $this->assertSame('2026-06-01', GoalFrequency::Monthly->shift(CarbonImmutable::parse('2026-12-01'), -6)->toDateString());
    }
}
