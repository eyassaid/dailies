<?php

namespace Tests\Feature\Summary;

use App\Models\Goal;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Passport\Passport;
use Tests\TestCase;

class SummaryControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00'); // Friday; week = Sun Nov 29 – Sat Dec 5
        $this->user = User::factory()->create();
    }

    private function completedTask(string $at, ?User $owner = null): Task
    {
        return Task::factory()->for($owner ?? $this->user)->dueOn(substr($at, 0, 10))->completed($at)->create();
    }

    public function test_guest_cannot_view_summary(): void
    {
        $this->getJson('/api/summary')->assertUnauthorized();
    }

    public function test_rejects_unknown_range_and_timezone(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/summary?range=year&tz=Mars/Olympus')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['range', 'tz']);
    }

    public function test_week_range_runs_sunday_to_saturday(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/summary?range=week&tz=UTC')
            ->assertOk()
            ->assertJsonPath('data.range.start', '2026-11-29')
            ->assertJsonPath('data.range.end', '2026-12-05')
            ->assertJsonPath('data.range.today', '2026-12-04')
            ->assertJsonCount(7, 'data.tasks.daily')
            ->assertJsonPath('data.tasks.daily.6.future', true)
            ->assertJsonPath('data.tasks.daily.5.future', false);
    }

    public function test_month_and_30_day_ranges(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/summary?range=month&tz=UTC')
            ->assertJsonPath('data.range.start', '2026-12-01')
            ->assertJsonPath('data.range.end', '2026-12-31')
            ->assertJsonCount(31, 'data.tasks.daily');

        $this->getJson('/api/summary?range=30d&tz=UTC')
            ->assertJsonPath('data.range.start', '2026-11-05')
            ->assertJsonPath('data.range.end', '2026-12-04')
            ->assertJsonCount(30, 'data.tasks.daily');
    }

    public function test_task_summary_counts_completions_and_open_tasks(): void
    {
        $this->completedTask('2026-12-02 09:00:00');
        $this->completedTask('2026-12-02 15:00:00');
        $this->completedTask('2026-12-04 08:00:00');
        $this->completedTask('2026-11-20 08:00:00');                       // outside the week
        $this->completedTask('2026-12-02 10:00:00', User::factory()->create()); // someone else's

        Task::factory()->for($this->user)->dueOn('2026-12-01')->create(); // unfinished → carried over
        Task::factory()->for($this->user)->dueOn('2026-12-04')->create();
        Task::factory()->for($this->user)->dueOn('2026-12-05')->create();
        Passport::actingAs($this->user);

        $this->getJson('/api/summary?range=week&tz=UTC')
            ->assertOk()
            ->assertJsonPath('data.tasks.completed', 3)
            ->assertJsonPath('data.tasks.per_day_average', 0.5) // 3 over 6 elapsed days
            ->assertJsonPath('data.tasks.best_day', ['date' => '2026-12-02', 'completed' => 2])
            ->assertJsonPath('data.tasks.daily.3', ['date' => '2026-12-02', 'completed' => 2, 'future' => false])
            ->assertJsonPath('data.tasks.open_today', 2)
            ->assertJsonPath('data.tasks.open_tomorrow', 1)
            ->assertJsonPath('data.tasks.carried_over', 1);
    }

    public function test_completions_are_bucketed_by_the_users_local_day(): void
    {
        // 03:00 UTC on Dec 4 is still Dec 3 (22:00) in New York
        $this->completedTask('2026-12-04 03:00:00');
        Passport::actingAs($this->user);

        $this->getJson('/api/summary?range=week&tz=America/New_York')
            ->assertOk()
            ->assertJsonPath('data.range.today', '2026-12-04')
            ->assertJsonPath('data.tasks.daily.4', ['date' => '2026-12-03', 'completed' => 1, 'future' => false])
            ->assertJsonPath('data.tasks.daily.5.completed', 0);
    }

    public function test_goal_hit_rate_streak_and_daily_met(): void
    {
        $daily = Goal::factory()->for($this->user)->daily()->targets(2, 4)->create(['title' => 'Water']);
        $daily->forceFill(['created_at' => '2026-11-29 08:00:00'])->save();
        foreach (['2026-11-29' => 2, '2026-12-01' => 3, '2026-12-02' => 2, '2026-12-03' => 2, '2026-12-04' => 1] as $day => $value) {
            $daily->entries()->create(['period_start' => $day, 'value' => $value]);
        }

        $weekly = Goal::factory()->for($this->user)->weekly()->targets(1, 1)->create(['title' => 'Gym']);
        $weekly->forceFill(['created_at' => '2026-11-01 08:00:00'])->save();
        $weekly->entries()->create(['period_start' => '2026-11-29', 'value' => 1]);
        $weekly->entries()->create(['period_start' => '2026-11-22', 'value' => 1]);
        Passport::actingAs($this->user);

        $response = $this->getJson('/api/summary?range=week&tz=UTC')->assertOk();

        // Water: Nov 29 ✓, Nov 30 ✗, Dec 1–3 ✓, Dec 4 in progress (1/2) → not counted yet
        $water = collect($response->json('data.goals.items'))->firstWhere('title', 'Water');
        $this->assertSame(4, $water['accomplished']);
        $this->assertSame(5, $water['evaluated']);
        $this->assertEquals(0.8, $water['hit_rate']);
        $this->assertSame(3, $water['streak']);              // Dec 3, 2, 1 (Nov 30 broke it)
        $this->assertSame(1, $water['current_value']);
        $this->assertFalse($water['current_accomplished']);

        // Gym: this week already done → counted; streak includes last week
        $gym = collect($response->json('data.goals.items'))->firstWhere('title', 'Gym');
        $this->assertSame([1, 1, 2], [$gym['accomplished'], $gym['evaluated'], $gym['streak']]);

        $response
            ->assertJsonPath('data.goals.items.0.title', 'Gym') // best hit rate first
            ->assertJsonPath('data.goals.accomplished', 5)
            ->assertJsonPath('data.goals.evaluated', 6)
            ->assertJsonPath('data.goals.best_streak', 3)
            ->assertJsonPath('data.goals.by_frequency.daily.goals', 1)
            ->assertJsonPath('data.goals.by_frequency.monthly.hit_rate', null)
            ->assertJsonPath('data.goals.daily_met.1', ['date' => '2026-11-30', 'met' => 0, 'total' => 1, 'future' => false])
            ->assertJsonPath('data.goals.daily_met.2', ['date' => '2026-12-01', 'met' => 1, 'total' => 1, 'future' => false])
            ->assertJsonPath('data.goals.daily_met.6.future', true);
    }

    public function test_summary_only_includes_own_data(): void
    {
        Goal::factory()->create();
        $this->completedTask('2026-12-03 10:00:00', User::factory()->create());
        Passport::actingAs($this->user);

        $this->getJson('/api/summary?tz=UTC')
            ->assertOk()
            ->assertJsonPath('data.goals.goals', 0)
            ->assertJsonPath('data.goals.hit_rate', null)
            ->assertJsonPath('data.tasks.completed', 0)
            ->assertJsonPath('data.tasks.best_day', null);
    }
}
