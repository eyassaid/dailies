<?php

namespace Tests\Feature\Goal;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Passport\Passport;
use Tests\TestCase;

class GoalControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00'); // a Friday; its week runs Sun 2026-11-29 – Sat 2026-12-05
        $this->user = User::factory()->create();
    }

    private function goal(array $attributes = []): Goal
    {
        return Goal::factory()->for($this->user)->create($attributes);
    }

    public function test_guest_cannot_access_goals(): void
    {
        $this->getJson('/api/goals')->assertUnauthorized();
        $this->putJson('/api/goals/1/progress', ['value' => 1])->assertUnauthorized();
    }

    public function test_index_lists_own_goals_grouped_daily_weekly_monthly(): void
    {
        $monthly = Goal::factory()->for($this->user)->monthly()->create(['title' => 'Monthly']);
        $daily = Goal::factory()->for($this->user)->daily()->create(['title' => 'Daily']);
        $weekly = Goal::factory()->for($this->user)->weekly()->create(['title' => 'Weekly']);
        Goal::factory()->create(); // someone else's
        Passport::actingAs($this->user);

        $this->getJson('/api/goals')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $daily->id)
            ->assertJsonPath('data.1.id', $weekly->id)
            ->assertJsonPath('data.2.id', $monthly->id)
            ->assertJsonStructure(['data' => [[
                'id', 'title', 'description', 'frequency', 'unit', 'min_target', 'max_target',
                'current' => ['period_start', 'period_end', 'value', 'accomplished', 'max_reached'],
                'history' => [['period_start', 'value', 'accomplished', 'tracked']],
            ]]]);
    }

    public function test_index_filters_by_frequency(): void
    {
        $this->goal(['frequency' => 'daily']);
        $weekly = $this->goal(['frequency' => 'weekly']);
        Passport::actingAs($this->user);

        $this->getJson('/api/goals?frequency=weekly')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $weekly->id);
    }

    public function test_index_rejects_unknown_frequency_and_bad_date(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/goals?frequency=yearly&date=04/12/2026')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['frequency', 'date']);
    }

    public function test_daily_goal_starts_fresh_every_day(): void
    {
        $goal = $this->goal(['frequency' => 'daily', 'min_target' => 2, 'max_target' => 4]);
        $goal->entries()->create(['period_start' => '2026-12-03', 'value' => 3]); // yesterday
        Passport::actingAs($this->user);

        $this->getJson('/api/goals?date=2026-12-04')
            ->assertOk()
            ->assertJsonPath('data.0.current.period_start', '2026-12-04')
            ->assertJsonPath('data.0.current.value', 0)
            ->assertJsonPath('data.0.current.accomplished', false)
            ->assertJsonPath('data.0.history.5.period_start', '2026-12-03')
            ->assertJsonPath('data.0.history.5.value', 3)
            ->assertJsonPath('data.0.history.5.accomplished', true);
    }

    public function test_weekly_and_monthly_goals_use_the_whole_period(): void
    {
        $weekly = $this->goal(['frequency' => 'weekly', 'min_target' => 3, 'max_target' => 5]);
        $weekly->entries()->create(['period_start' => '2026-11-29', 'value' => 3]);
        $monthly = $this->goal(['frequency' => 'monthly', 'min_target' => 10, 'max_target' => 20]);
        $monthly->entries()->create(['period_start' => '2026-12-01', 'value' => 4]);
        Passport::actingAs($this->user);

        $this->getJson('/api/goals?date=2026-12-04')
            ->assertOk()
            ->assertJsonPath('data.0.current.period_start', '2026-11-29')
            ->assertJsonPath('data.0.current.period_end', '2026-12-05')
            ->assertJsonPath('data.0.current.accomplished', true)
            ->assertJsonPath('data.1.current.period_start', '2026-12-01')
            ->assertJsonPath('data.1.current.period_end', '2026-12-31')
            ->assertJsonPath('data.1.current.value', 4)
            ->assertJsonPath('data.1.current.accomplished', false);
    }

    public function test_client_date_decides_the_current_period(): void
    {
        $goal = $this->goal(['frequency' => 'daily']);
        $goal->entries()->create(['period_start' => '2026-12-05', 'value' => 1]);
        Passport::actingAs($this->user);

        // Server says Dec 4, but it is already Dec 5 where the user is
        $this->getJson('/api/goals?date=2026-12-05')
            ->assertOk()
            ->assertJsonPath('data.0.current.period_start', '2026-12-05')
            ->assertJsonPath('data.0.current.value', 1);
    }

    public function test_user_can_create_goal(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/goals', [
            'title' => 'Drink water',
            'frequency' => 'daily',
            'unit' => 'glasses',
            'min_target' => 6,
            'max_target' => 10,
            'date' => '2026-12-04',
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Drink water')
            ->assertJsonPath('data.frequency', 'daily')
            ->assertJsonPath('data.unit', 'glasses')
            ->assertJsonPath('data.min_target', 6)
            ->assertJsonPath('data.max_target', 10)
            ->assertJsonPath('data.current.value', 0)
            ->assertJsonPath('data.current.accomplished', false)
            ->assertJsonPath('data.history.6.tracked', true)
            ->assertJsonPath('data.history.0.tracked', false);
    }

    public function test_maximum_is_optional(): void
    {
        Passport::actingAs($this->user);

        $id = $this->postJson('/api/goals', ['title' => 'Walk', 'frequency' => 'daily', 'unit' => 'steps', 'min_target' => 8000])
            ->assertCreated()
            ->assertJsonPath('data.max_target', null)
            ->json('data.id');

        $this->putJson("/api/goals/{$id}/progress", ['value' => 12500, 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.current.value', 12500)
            ->assertJsonPath('data.current.accomplished', true)
            ->assertJsonPath('data.current.max_reached', false);
    }

    public function test_maximum_can_be_removed_and_min_is_then_unbounded(): void
    {
        $goal = $this->goal(['min_target' => 3, 'max_target' => 5]);
        Passport::actingAs($this->user);

        $this->patchJson("/api/goals/{$goal->id}", ['max_target' => null])
            ->assertOk()
            ->assertJsonPath('data.max_target', null);

        $this->patchJson("/api/goals/{$goal->id}", ['min_target' => 50])
            ->assertOk()
            ->assertJsonPath('data.min_target', 50);
    }

    public function test_create_goal_validates_input(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/goals', ['frequency' => 'yearly', 'min_target' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'frequency', 'min_target']);

        $this->postJson('/api/goals', ['title' => 'X', 'frequency' => 'daily', 'min_target' => 5, 'max_target' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_target']);
    }

    public function test_partial_update_checks_targets_against_existing_values(): void
    {
        $goal = $this->goal(['min_target' => 3, 'max_target' => 5]);
        Passport::actingAs($this->user);

        $this->patchJson("/api/goals/{$goal->id}", ['min_target' => 6])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['min_target']);

        $this->patchJson("/api/goals/{$goal->id}", ['max_target' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_target']);

        $this->patchJson("/api/goals/{$goal->id}", ['min_target' => 6, 'max_target' => 8])
            ->assertOk()
            ->assertJsonPath('data.min_target', 6)
            ->assertJsonPath('data.max_target', 8);
    }

    public function test_changing_frequency_clears_history(): void
    {
        $goal = $this->goal(['frequency' => 'daily']);
        $goal->entries()->create(['period_start' => '2026-12-04', 'value' => 2]);
        Passport::actingAs($this->user);

        $this->patchJson("/api/goals/{$goal->id}", ['frequency' => 'weekly'])
            ->assertOk()
            ->assertJsonPath('data.frequency', 'weekly')
            ->assertJsonPath('data.current.value', 0);

        $this->assertDatabaseMissing('goal_entries', ['goal_id' => $goal->id]);
    }

    public function test_renaming_keeps_history(): void
    {
        $goal = $this->goal(['frequency' => 'daily', 'min_target' => 1, 'max_target' => 3]);
        $goal->entries()->create(['period_start' => '2026-12-04', 'value' => 2]);
        Passport::actingAs($this->user);

        $this->patchJson("/api/goals/{$goal->id}", ['title' => 'Renamed', 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Renamed')
            ->assertJsonPath('data.current.value', 2);
    }

    public function test_reaching_the_minimum_accomplishes_the_goal(): void
    {
        $goal = $this->goal(['min_target' => 3, 'max_target' => 5]);
        Passport::actingAs($this->user);

        $this->putJson("/api/goals/{$goal->id}/progress", ['value' => 2, 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.current.value', 2)
            ->assertJsonPath('data.current.accomplished', false);

        $this->putJson("/api/goals/{$goal->id}/progress", ['value' => 3, 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.current.value', 3)
            ->assertJsonPath('data.current.accomplished', true)
            ->assertJsonPath('data.current.max_reached', false);

        $this->assertDatabaseCount('goal_entries', 1); // same period → updated, not duplicated
    }

    public function test_progress_is_capped_at_the_maximum(): void
    {
        $goal = $this->goal(['min_target' => 3, 'max_target' => 5]);
        Passport::actingAs($this->user);

        $this->putJson("/api/goals/{$goal->id}/progress", ['value' => 50, 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.current.value', 5)
            ->assertJsonPath('data.current.max_reached', true);

        $this->assertDatabaseHas('goal_entries', ['goal_id' => $goal->id, 'value' => 5]);
    }

    public function test_weekly_progress_is_stored_on_the_week_start(): void
    {
        $goal = $this->goal(['frequency' => 'weekly', 'min_target' => 1, 'max_target' => 3]);
        Passport::actingAs($this->user);

        $this->putJson("/api/goals/{$goal->id}/progress", ['value' => 1, 'date' => '2026-12-04'])->assertOk();

        $this->assertDatabaseHas('goal_entries', ['goal_id' => $goal->id, 'period_start' => '2026-11-29']);
    }

    public function test_progress_validates_input(): void
    {
        $goal = $this->goal();
        Passport::actingAs($this->user);

        $this->putJson("/api/goals/{$goal->id}/progress", ['value' => -1, 'date' => '2026-12-20'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['value', 'date']);
    }

    public function test_index_reflects_new_progress_immediately_despite_caching(): void
    {
        $goal = $this->goal(['min_target' => 1, 'max_target' => 5]);
        Passport::actingAs($this->user);

        $this->getJson('/api/goals?date=2026-12-04')->assertJsonPath('data.0.current.value', 0); // warms the cache

        $this->putJson("/api/goals/{$goal->id}/progress", ['value' => 4, 'date' => '2026-12-04'])->assertOk();

        $this->getJson('/api/goals?date=2026-12-04')->assertJsonPath('data.0.current.value', 4);
    }

    public function test_user_cannot_touch_other_users_goals(): void
    {
        $goal = Goal::factory()->create();
        Passport::actingAs($this->user);

        $this->getJson("/api/goals/{$goal->id}")->assertForbidden();
        $this->patchJson("/api/goals/{$goal->id}", ['title' => 'Mine'])->assertForbidden();
        $this->putJson("/api/goals/{$goal->id}/progress", ['value' => 1])->assertForbidden();
        $this->deleteJson("/api/goals/{$goal->id}")->assertForbidden();
        $this->assertModelExists($goal);
    }

    public function test_missing_goal_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/goals/999')->assertNotFound();
        $this->putJson('/api/goals/999/progress', ['value' => 1])->assertNotFound();
    }

    public function test_user_can_view_and_delete_own_goal(): void
    {
        $goal = $this->goal();
        $goal->entries()->create(['period_start' => '2026-12-04', 'value' => 1]);
        Passport::actingAs($this->user);

        $this->getJson("/api/goals/{$goal->id}?date=2026-12-04")
            ->assertOk()
            ->assertJsonPath('data.current.value', 1);

        $this->deleteJson("/api/goals/{$goal->id}")->assertNoContent();
        $this->assertModelMissing($goal);
        $this->assertDatabaseMissing('goal_entries', ['goal_id' => $goal->id]);
    }
}
