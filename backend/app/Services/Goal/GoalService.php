<?php

namespace App\Services\Goal;

use App\Enums\GoalFrequency;
use App\Models\Goal;
use App\Models\User;
use App\Repositories\Contracts\GoalRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GoalService
{
    /** Upper bound for a count when the goal has no maximum. */
    public const COUNT_LIMIT = 100000;

    public function __construct(private readonly GoalRepositoryInterface $repository) {}

    /**
     * @param  array{frequency?: string, search?: string, date?: string}  $filters
     * @return Collection<int, Goal>
     */
    public function list(User $user, array $filters): Collection
    {
        $date = GoalProgressCalculator::parseDate(Arr::pull($filters, 'date'));

        // Without a frequency filter, load enough history for the longest period type
        $frequency = isset($filters['frequency']) ? GoalFrequency::from($filters['frequency']) : GoalFrequency::Monthly;

        return $this->repository->allForUser(
            $user,
            Arr::only($filters, ['frequency', 'search']),
            GoalProgressCalculator::historySince($frequency, $date),
        );
    }

    public function create(User $user, array $data): Goal
    {
        $date = GoalProgressCalculator::parseDate(Arr::pull($data, 'date'));

        $goal = $this->repository->create($user, $data);

        return $this->withHistory($goal, $date);
    }

    /**
     * Changing how often a goal repeats makes its old per-period entries meaningless,
     * so its history is cleared in the same transaction.
     */
    public function update(Goal $goal, array $data): Goal
    {
        $date = GoalProgressCalculator::parseDate(Arr::pull($data, 'date'));

        return DB::transaction(function () use ($goal, $data, $date) {
            $frequencyChanged = isset($data['frequency']) && $data['frequency'] !== $goal->frequency->value;

            $goal = $this->repository->update($goal, $data);

            if ($frequencyChanged) {
                $this->repository->deleteEntries($goal);
            }

            return $this->withHistory($goal, $date);
        });
    }

    /**
     * Load the history needed to report the goal's progress as of $date (client's local date).
     */
    public function withProgress(Goal $goal, ?string $date = null): Goal
    {
        return $this->withHistory($goal, GoalProgressCalculator::parseDate($date));
    }

    public function delete(Goal $goal): void
    {
        $this->repository->delete($goal);
    }

    /**
     * Set the count for the period containing $date. The value is kept within 0…max_target
     * (or the global limit when there is no maximum); reaching min_target accomplishes the goal.
     */
    public function recordProgress(Goal $goal, int $value, ?string $date = null): Goal
    {
        $day = GoalProgressCalculator::parseDate($date);
        $value = max(0, min($value, $goal->max_target ?? self::COUNT_LIMIT));

        $this->repository->upsertEntry($goal, $goal->frequency->periodStart($day), $value);

        return $this->withHistory($goal, $day);
    }

    private function withHistory(Goal $goal, CarbonInterface $date): Goal
    {
        return $this->repository->loadEntries($goal, GoalProgressCalculator::historySince($goal->frequency, $date));
    }
}
