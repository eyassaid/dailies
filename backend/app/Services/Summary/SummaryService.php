<?php

namespace App\Services\Summary;

use App\Enums\GoalFrequency;
use App\Models\Goal;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\GoalRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Services\Goal\GoalProgressCalculator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Builds the goals + tasks summary for a date range, in the user's timezone.
 */
class SummaryService
{
    public const RANGES = ['week', 'month', '30d'];

    /** How far back goal entries are loaded, so streaks can extend before the range. */
    private const STREAK_LOOKBACK_MONTHS = 12;

    public function __construct(
        private readonly GoalRepositoryInterface $goals,
        private readonly TaskRepositoryInterface $tasks,
    ) {}

    public function build(User $user, string $range = 'week', ?string $timezone = null): array
    {
        $timezone ??= config('app.timezone');
        $today = CarbonImmutable::createFromFormat('!Y-m-d', CarbonImmutable::now($timezone)->toDateString());
        [$start, $end] = $this->bounds($range, $today);

        $days = [];
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $days[] = $day;
        }

        return [
            'range' => [
                'key' => $range,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'today' => $today->toDateString(),
                'timezone' => $timezone,
            ],
            'tasks' => $this->taskSummary($user, $days, $today, $timezone),
            'goals' => $this->goalSummary($user, $days, $start, $end, $today),
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function bounds(string $range, CarbonImmutable $today): array
    {
        return match ($range) {
            'month' => [$today->startOfMonth(), $today->endOfMonth()->startOfDay()],
            '30d' => [$today->subDays(29), $today],
            default => [GoalFrequency::Weekly->periodStart($today), GoalFrequency::Weekly->periodEnd($today)],
        };
    }

    /**
     * @param  list<CarbonImmutable>  $days
     */
    private function taskSummary(User $user, array $days, CarbonImmutable $today, string $timezone): array
    {
        // Same carry-over as the tasks page, so the open counts match what the user sees there
        $this->tasks->rollOverOpen($user, $today);
        $open = $this->tasks->openForUser($user);

        // Completion times are stored in UTC: query the local-day window, bucket by local date
        $from = CarbonImmutable::parse($days[0]->toDateString(), $timezone)->startOfDay()->utc();
        $to = CarbonImmutable::parse(end($days)->toDateString(), $timezone)->endOfDay()->utc();
        $perDay = $this->tasks->completedBetween($user, $from, $to)
            ->countBy(fn (CarbonInterface $at) => CarbonImmutable::instance($at)->setTimezone($timezone)->toDateString());

        $daily = array_map(fn (CarbonImmutable $day) => [
            'date' => $day->toDateString(),
            'completed' => (int) ($perDay[$day->toDateString()] ?? 0),
            'future' => $day->gt($today),
        ], $days);

        $elapsed = array_values(array_filter($daily, fn ($d) => ! $d['future']));
        $completed = array_sum(array_column($daily, 'completed'));
        $best = collect($elapsed)->sortByDesc('completed')->first();

        return [
            'completed' => $completed,
            'per_day_average' => $elapsed ? round($completed / count($elapsed), 1) : 0.0,
            'best_day' => $best && $best['completed'] > 0 ? ['date' => $best['date'], 'completed' => $best['completed']] : null,
            'open_today' => $open->filter(fn (Task $t) => $t->due_date->lte($today))->count(),
            'open_tomorrow' => $open->filter(fn (Task $t) => $t->due_date->gt($today))->count(),
            'carried_over' => $open->filter(fn (Task $t) => $t->due_date->gt($t->first_due_date))->count(),
            'daily' => $daily,
        ];
    }

    /**
     * @param  list<CarbonImmutable>  $days
     */
    private function goalSummary(User $user, array $days, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $today): array
    {
        $since = $start->min($today->subMonthsNoOverflow(self::STREAK_LOOKBACK_MONTHS)->startOfMonth());
        /** @var Collection<int, Goal> $goals */
        $goals = $this->goals->allForUser($user, [], $since);

        $items = $goals->map(fn (Goal $goal) => [
            'id' => $goal->id,
            'title' => $goal->title,
            'frequency' => $goal->frequency->value,
            'unit' => $goal->unit,
            'min_target' => $goal->min_target,
            'max_target' => $goal->max_target,
            ...GoalProgressCalculator::rangeStats($goal, $start, $end, $today),
        ]);

        $byFrequency = [];
        foreach (GoalFrequency::cases() as $frequency) {
            $group = $items->where('frequency', $frequency->value);
            $byFrequency[$frequency->value] = $this->rate($group->count(), $group->sum('accomplished'), $group->sum('evaluated'));
        }

        // Daily goals met per day (only days that have started; only goals that existed that day)
        $dailyGoals = $goals->filter(fn (Goal $g) => $g->frequency === GoalFrequency::Daily);
        $dailyMet = [];
        foreach ($days as $day) {
            if ($day->gt($today)) {
                $dailyMet[] = ['date' => $day->toDateString(), 'met' => 0, 'total' => 0, 'future' => true];

                continue;
            }
            $tracked = $dailyGoals->filter(fn (Goal $g) => $g->created_at === null || $day->gte($g->created_at->copy()->startOfDay()));
            $dailyMet[] = [
                'date' => $day->toDateString(),
                'met' => $tracked->filter(fn (Goal $g) => GoalProgressCalculator::valueFor($g, $day) >= $g->min_target)->count(),
                'total' => $tracked->count(),
                'future' => false,
            ];
        }

        return [
            ...$this->rate($items->count(), $items->sum('accomplished'), $items->sum('evaluated')),
            'best_streak' => (int) $items->max('streak'),
            'by_frequency' => $byFrequency,
            'daily_met' => $dailyMet,
            // Best performers first; goals with nothing to evaluate yet go last
            'items' => $items->sortBy([
                fn ($a, $b) => ($b['hit_rate'] ?? -1) <=> ($a['hit_rate'] ?? -1),
                fn ($a, $b) => $b['streak'] <=> $a['streak'],
            ])->values()->all(),
        ];
    }

    private function rate(int $goals, int $accomplished, int $evaluated): array
    {
        return [
            'goals' => $goals,
            'accomplished' => $accomplished,
            'evaluated' => $evaluated,
            'hit_rate' => $evaluated > 0 ? round($accomplished / $evaluated, 4) : null,
        ];
    }
}
