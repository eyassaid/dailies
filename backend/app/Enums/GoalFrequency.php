<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

enum GoalFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    /**
     * First day of the period that contains $date (weeks run Sunday–Saturday).
     */
    public function periodStart(CarbonInterface $date): CarbonImmutable
    {
        $day = CarbonImmutable::instance($date)->startOfDay();

        return match ($this) {
            self::Daily => $day,
            self::Weekly => $day->startOfWeek(CarbonInterface::SUNDAY),
            self::Monthly => $day->startOfMonth(),
        };
    }

    /**
     * Last day of the period that contains $date.
     */
    public function periodEnd(CarbonInterface $date): CarbonImmutable
    {
        $start = $this->periodStart($date);

        return match ($this) {
            self::Daily => $start,
            self::Weekly => $start->addDays(6),
            self::Monthly => $start->endOfMonth()->startOfDay(),
        };
    }

    /**
     * Move a period start by $periods whole periods (negative = into the past).
     */
    public function shift(CarbonInterface $periodStart, int $periods): CarbonImmutable
    {
        $start = CarbonImmutable::instance($periodStart);

        return match ($this) {
            self::Daily => $start->addDays($periods),
            self::Weekly => $start->addWeeks($periods),
            self::Monthly => $start->addMonthsNoOverflow($periods),
        };
    }
}
