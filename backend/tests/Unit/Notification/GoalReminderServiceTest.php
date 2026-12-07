<?php

namespace Tests\Unit\Notification;

use App\Enums\GoalFrequency;
use App\Models\Goal;
use App\Models\GoalEntry;
use App\Models\User;
use App\Notifications\Goal\GoalReminderNotification;
use App\Repositories\Contracts\GoalRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Notification\GoalReminderService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\LazyCollection;
use Mockery;
use Tests\TestCase;

class GoalReminderServiceTest extends TestCase
{
    private function user(array $attributes = []): User
    {
        $user = new User(array_merge(['goal_reminder_time' => '20:00', 'timezone' => 'UTC'], $attributes));
        $user->id = 7;

        return $user;
    }

    private function goal(int $id, GoalFrequency $frequency, int $min, array $entries = [], ?int $max = null): Goal
    {
        $goal = new Goal(['title' => "Goal {$id}", 'frequency' => $frequency, 'min_target' => $min, 'max_target' => $max, 'unit' => null]);
        $goal->id = $id;
        $goal->setRelation('entries', collect($entries)->map(
            fn (int $value, string $start) => new GoalEntry(['period_start' => $start, 'value' => $value]),
        )->values());

        return $goal;
    }

    private function service(?UserRepositoryInterface $users = null, ?GoalRepositoryInterface $goals = null): GoalReminderService
    {
        return new GoalReminderService(
            $users ?? Mockery::mock(UserRepositoryInterface::class),
            $goals ?? Mockery::mock(GoalRepositoryInterface::class),
        );
    }

    public function test_due_from_the_reminder_time_until_the_catch_up_window_ends(): void
    {
        $service = $this->service();
        $user = $this->user();
        $at = fn (string $time) => CarbonImmutable::parse("2026-12-07 {$time}");

        $this->assertFalse($service->isDue($user, $at('19:59')));
        $this->assertTrue($service->isDue($user, $at('20:00')));
        $this->assertTrue($service->isDue($user, $at('22:59')));
        $this->assertFalse($service->isDue($user, $at('23:00')));
    }

    public function test_not_due_twice_on_the_same_local_day(): void
    {
        $user = $this->user(['goal_reminder_last_on' => '2026-12-07']);

        $this->assertFalse($this->service()->isDue($user, CarbonImmutable::parse('2026-12-07 20:30')));
        $this->assertTrue($this->service()->isDue($user, CarbonImmutable::parse('2026-12-08 20:30')));
    }

    public function test_open_goals_compare_the_current_period_with_the_minimum(): void
    {
        $user = $this->user();
        $goals = Mockery::mock(GoalRepositoryInterface::class);
        // Wednesday Dec 2: its week started Sunday Nov 29, before the month did
        $goals->shouldReceive('allForUser')
            ->once()
            ->withArgs(fn (User $u, array $filters, CarbonInterface $since) => $u === $user && $filters === [] && $since->toDateString() === '2026-11-29')
            ->andReturn(collect([
                $this->goal(1, GoalFrequency::Daily, 5, ['2026-12-02' => 2, '2026-12-01' => 9]), // open: 2 of 5 today
                $this->goal(2, GoalFrequency::Daily, 1, ['2026-12-02' => 1]),                     // done
                $this->goal(3, GoalFrequency::Weekly, 3, ['2026-11-29' => 3]),                    // done this week
                $this->goal(4, GoalFrequency::Monthly, 20, ['2026-11-01' => 30]),                 // open: last month doesn't count
            ]));

        $open = $this->service(goals: $goals)->openGoals($user, CarbonImmutable::parse('2026-12-02 20:00'));

        $this->assertSame([1, 4], array_column($open, 'id'));
        $this->assertSame(['id' => 1, 'title' => 'Goal 1', 'frequency' => 'daily', 'unit' => null, 'value' => 2, 'min_target' => 5], $open[0]);
        $this->assertSame(0, $open[1]['value']);
    }

    public function test_send_due_uses_each_users_own_timezone(): void
    {
        Notification::fake();
        $tokyo = $this->user(['timezone' => 'Asia/Tokyo']);          // 20:30 local: due
        $newYork = $this->user(['timezone' => 'America/New_York']); // 06:30 local: not yet
        $newYork->id = 8;

        $users = Mockery::mock(UserRepositoryInterface::class);
        $users->shouldReceive('withGoalRemindersEnabled')->andReturn(LazyCollection::make([$tokyo, $newYork]));
        $users->shouldReceive('update')->once()->with($tokyo, ['goal_reminder_last_on' => '2026-12-07'])->andReturn($tokyo);
        $goals = Mockery::mock(GoalRepositoryInterface::class);
        $goals->shouldReceive('allForUser')->once()->andReturn(collect([$this->goal(1, GoalFrequency::Daily, 1)]));

        $sent = $this->service($users, $goals)->sendDue(CarbonImmutable::parse('2026-12-07 11:30', 'UTC'));

        $this->assertSame(1, $sent);
        Notification::assertSentTo($tokyo, GoalReminderNotification::class,
            fn (GoalReminderNotification $n) => $n->date === '2026-12-07' && array_column($n->goals, 'id') === [1]);
        Notification::assertNotSentTo($newYork, GoalReminderNotification::class);
    }

    public function test_day_is_marked_checked_even_when_nothing_is_open(): void
    {
        Notification::fake();
        $user = $this->user();
        $users = Mockery::mock(UserRepositoryInterface::class);
        $users->shouldReceive('withGoalRemindersEnabled')->andReturn(LazyCollection::make([$user]));
        $users->shouldReceive('update')->once()->with($user, ['goal_reminder_last_on' => '2026-12-07'])->andReturn($user);
        $goals = Mockery::mock(GoalRepositoryInterface::class);
        $goals->shouldReceive('allForUser')->andReturn(collect());

        $this->assertSame(0, $this->service($users, $goals)->sendDue(CarbonImmutable::parse('2026-12-07 20:10')));
        Notification::assertNothingSent();
    }
}
