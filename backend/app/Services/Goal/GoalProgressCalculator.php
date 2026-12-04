<?php

namespace App\Services\Goal;

use App\Enums\GoalFrequency;
use App\Models\Goal;
use App\Support\ClientDate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Turns a goal and its loaded entries into "where am I this period" + a short history.
 * Pure: no queries, so it can be used from resources and unit-tested in isolation.
 */
class GoalProgressCalculator
{
    /** Number of periods returned in the history (including the current one). */
    public const HISTORY_LENGTH = 7;

    /**
     * Earliest period start the history needs, so repositories load only what is shown.
     */
    public static function historySince(GoalFrequency $frequency, CarbonInterface $date): CarbonImmutable
    {
        return $frequency->shift($frequency->periodStart($date), -(self::HISTORY_LENGTH - 1));
    }

    /**
     * The client sends its local calendar date so "today" rolls over at the user's midnight.
     * Anything missing or malformed falls back to the server's today.
     */
    public static function parseDate(mixed $value): CarbonImmutable
    {
        return ClientDate::parse($value);
    }

    /**
     * How a goal did over [$start, $end] as of $today.
     *
     * - Every period that overlaps the range, has started, and existed for the goal is looked at.
     * - Finished periods always count; the current period counts only once it is accomplished
     *   (it is still in progress otherwise, so it can't be called a miss yet).
     * - Streak = consecutive accomplished periods back from now (the current one only if done),
     *   limited to the entries that were loaded.
     *
     * @return array{accomplished: int, evaluated: int, hit_rate: float|null, streak: int, current_value: int, current_accomplished: bool}
     */
    public static function rangeStats(Goal $goal, CarbonInterface $start, CarbonInterface $end, CarbonInterface $today): array
    {
        $frequency = $goal->frequency;
        $currentStart = $frequency->periodStart($today);
        $firstTracked = $frequency->periodStart($goal->created_at ?? $today);
        $value = fn (CarbonInterface $periodStart) => self::valueFor($goal, $periodStart);

        $accomplished = 0;
        $evaluated = 0;
        for ($period = $frequency->periodStart($start); $period->lte($end); $period = $frequency->shift($period, 1)) {
            if ($period->gt($currentStart) || $period->lt($firstTracked)) {
                continue; // not started yet, or before the goal existed
            }
            $done = $value($period) >= $goal->min_target;
            if ($period->eq($currentStart) && ! $done) {
                continue; // still in progress
            }
            $evaluated++;
            $accomplished += (int) $done;
        }

        $currentValue = $value($currentStart);
        $currentDone = $currentValue >= $goal->min_target;

        $streak = $currentDone ? 1 : 0;
        for ($period = $frequency->shift($currentStart, -1); $period->gte($firstTracked); $period = $frequency->shift($period, -1)) {
            if ($value($period) < $goal->min_target) {
                break;
            }
            $streak++;
        }

        return [
            'accomplished' => $accomplished,
            'evaluated' => $evaluated,
            'hit_rate' => $evaluated > 0 ? round($accomplished / $evaluated, 4) : null,
            'streak' => $streak,
            'current_value' => $currentValue,
            'current_accomplished' => $currentDone,
        ];
    }

    /** Logged value for the period starting on $periodStart, capped at the maximum if any. */
    public static function valueFor(Goal $goal, CarbonInterface $periodStart): int
    {
        $entry = $goal->entries->firstWhere('period_start', $periodStart->toDateString());
        $value = (int) ($entry?->value ?? 0);

        return $goal->max_target !== null ? min($value, $goal->max_target) : $value;
    }

    /**
     * @return array{
     *     current: array{period_start: string, period_end: string, value: int, accomplished: bool, max_reached: bool},
     *     history: list<array{period_start: string, value: int, accomplished: bool, tracked: bool}>
     * }
     */
    public static function summarize(Goal $goal, CarbonInterface $date): array
    {
        $frequency = $goal->frequency;
        $currentStart = $frequency->periodStart($date);
        $firstTracked = $frequency->periodStart($goal->created_at ?? $date);

        $values = $goal->entries->mapWithKeys(fn ($entry) => [$entry->period_start => $entry->value]);

        $history = [];
        for ($i = self::HISTORY_LENGTH - 1; $i >= 0; $i--) {
            $start = $frequency->shift($currentStart, -$i);
            $value = (int) ($values[$start->toDateString()] ?? 0);
            if ($goal->max_target !== null) {
                $value = min($value, $goal->max_target);
            }

            $history[] = [
                'period_start' => $start->toDateString(),
                'value' => $value,
                'accomplished' => $value >= $goal->min_target,
                'tracked' => $start->greaterThanOrEqualTo($firstTracked), // periods before the goal existed
            ];
        }

        $now = end($history);

        return [
            'current' => [
                'period_start' => $now['period_start'],
                'period_end' => $frequency->periodEnd($currentStart)->toDateString(),
                'value' => $now['value'],
                'accomplished' => $now['accomplished'],
                'max_reached' => $goal->max_target !== null && $now['value'] >= $goal->max_target,
            ],
            'history' => $history,
        ];
    }
}
