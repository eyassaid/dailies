<?php

namespace App\Services\Notification;

use App\Enums\GoalFrequency;
use App\Models\Goal;
use App\Models\User;
use App\Notifications\Goal\GoalReminderNotification;
use App\Repositories\Contracts\GoalRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Goal\GoalProgressCalculator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The daily goal reminder: once a day, at or after the time the user picked (in their own
 * timezone), tell them which goals have not reached their minimum for the current period.
 */
class GoalReminderService
{
    /**
     * A reminder that could not go out at its exact time (scheduler down, deploy…) is still sent
     * within this many minutes; later than that it is skipped for the day.
     */
    public const CATCH_UP_MINUTES = 180;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly GoalRepositoryInterface $goals,
    ) {}

    /** Check every user with reminders on and notify those that are due. Returns how many were notified. */
    public function sendDue(CarbonInterface $now): int
    {
        $sent = 0;

        foreach ($this->users->withGoalRemindersEnabled() as $user) {
            $local = CarbonImmutable::instance($now)->setTimezone($user->timezone);
            if (! $this->isDue($user, $local)) {
                continue;
            }

            $open = $this->openGoals($user, $local);

            // Recorded before sending: a failing push service must never repeat the reminder all day
            $this->users->update($user, ['goal_reminder_last_on' => $local->toDateString()]);

            if ($open === []) {
                continue; // everything is done: no need to nag
            }

            $user->notify(new GoalReminderNotification($open, $local->toDateString()));
            $sent++;
        }

        return $sent;
    }

    /** $local is the current moment in the user's timezone. */
    public function isDue(User $user, CarbonImmutable $local): bool
    {
        if ($user->goal_reminder_last_on === $local->toDateString()) {
            return false; // already handled today
        }

        $at = $local->setTimeFromTimeString($user->goal_reminder_time);

        return $local->gte($at) && $local->lt($at->addMinutes(self::CATCH_UP_MINUTES));
    }

    /**
     * Goals whose current period (day, week or month containing $local) is below min_target.
     *
     * @return list<array{id: int, title: string, frequency: string, unit: string|null, value: int, min_target: int}>
     */
    public function openGoals(User $user, CarbonImmutable $local): array
    {
        $today = $local->startOfDay();

        // Only the current period is needed; a week can start in the previous month
        $since = GoalFrequency::Monthly->periodStart($today)->min(GoalFrequency::Weekly->periodStart($today));

        return $this->goals->allForUser($user, [], $since)
            ->map(function (Goal $goal) use ($today) {
                $value = GoalProgressCalculator::valueFor($goal, $goal->frequency->periodStart($today));

                return $value >= $goal->min_target ? null : [
                    'id' => $goal->id,
                    'title' => $goal->title,
                    'frequency' => $goal->frequency->value,
                    'unit' => $goal->unit,
                    'value' => $value,
                    'min_target' => $goal->min_target,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
