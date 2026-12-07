<?php

namespace Tests\Feature\Task;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Passport\Passport;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->user = User::factory()->create();
    }

    private function task(array $attributes = []): Task
    {
        return Task::factory()->for($this->user)->create($attributes);
    }

    public function test_guest_cannot_access_tasks(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->postJson('/api/tasks', [])->assertUnauthorized();
    }

    public function test_user_can_add_a_task_with_a_due_date(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/tasks', ['title' => 'Call mom', 'due_date' => '2026-12-04', 'date' => '2026-12-04'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Call mom')
            ->assertJsonMissingPath('data.description')
            ->assertJsonPath('data.due_date', '2026-12-04')
            ->assertJsonPath('data.carried_over_from', null)
            ->assertJsonPath('data.completed', false);

        $this->postJson('/api/tasks', ['title' => 'Book flights', 'due_date' => '2027-03-15', 'date' => '2026-12-04'])
            ->assertCreated()
            ->assertJsonPath('data.due_date', '2027-03-15');
    }

    public function test_past_is_judged_by_the_users_local_day(): void
    {
        Passport::actingAs($this->user);

        // Server is on Dec 4, the user is already on Dec 5: Dec 4 is in the past for them
        $this->postJson('/api/tasks', ['title' => 'Late night', 'due_date' => '2026-12-04', 'date' => '2026-12-05'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date']);

        $this->postJson('/api/tasks', ['title' => 'Late night', 'due_date' => '2026-12-05', 'date' => '2026-12-05'])
            ->assertCreated()
            ->assertJsonPath('data.due_date', '2026-12-05');
    }

    public function test_tasks_cannot_be_due_in_the_past(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/tasks', ['due_date' => '2026-12-03', 'date' => '2026-12-04'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'due_date'])
            ->assertJsonPath('errors.due_date.0', "A task can't be due in the past.");

        $this->postJson('/api/tasks', ['title' => 'x', 'due_date' => 'next-week', 'date' => '2026-12-20'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date', 'date']);
    }

    public function test_open_list_shows_only_own_unfinished_tasks_soonest_first(): void
    {
        $tomorrow = $this->task(['title' => 'Tomorrow', 'due_date' => '2026-12-05', 'first_due_date' => '2026-12-05']);
        $today = $this->task(['title' => 'Today']);
        $this->task(['title' => 'Done'])->update(['completed_at' => now()]);
        Task::factory()->create(); // someone else's
        Passport::actingAs($this->user);

        $this->getJson('/api/tasks?date=2026-12-04')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $today->id)
            ->assertJsonPath('data.1.id', $tomorrow->id);
    }

    public function test_unfinished_tasks_carry_over_to_today(): void
    {
        $overdue = Task::factory()->for($this->user)->dueOn('2026-12-02')->create(['title' => 'Overdue']);
        $done = Task::factory()->for($this->user)->dueOn('2026-12-02')->completed('2026-12-02 18:00:00')->create();
        $tomorrow = Task::factory()->for($this->user)->dueOn('2026-12-05')->create();
        Passport::actingAs($this->user);

        $this->getJson('/api/tasks?date=2026-12-04')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $overdue->id)
            ->assertJsonPath('data.0.due_date', '2026-12-04')
            ->assertJsonPath('data.0.carried_over_from', '2026-12-02')
            ->assertJsonPath('data.1.id', $tomorrow->id)
            ->assertJsonPath('data.1.due_date', '2026-12-05');

        // Persisted, and finished tasks stay where they were
        $this->assertSame('2026-12-04', $overdue->fresh()->due_date->toDateString());
        $this->assertSame('2026-12-02', $done->fresh()->due_date->toDateString());
    }

    public function test_completing_a_task_removes_it_from_the_list_but_keeps_it(): void
    {
        $task = $this->task(['title' => 'Pay rent']);
        Passport::actingAs($this->user);

        $this->patchJson("/api/tasks/{$task->id}", ['completed' => true, 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.completed', true);

        $this->getJson('/api/tasks?date=2026-12-04')->assertOk()->assertJsonCount(0, 'data');

        $this->getJson('/api/tasks?status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Pay rent')
            ->assertJsonPath('data.0.completed', true)
            ->assertJsonStructure(['data' => [['completed_at']], 'meta' => ['total']]);

        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_reopening_an_old_task_brings_it_back_for_today(): void
    {
        $task = Task::factory()->for($this->user)->dueOn('2026-12-01')->completed('2026-12-01 20:00:00')->create();
        Passport::actingAs($this->user);

        $this->patchJson("/api/tasks/{$task->id}", ['completed' => false, 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.completed', false)
            ->assertJsonPath('data.due_date', '2026-12-04')
            ->assertJsonPath('data.carried_over_from', '2026-12-01');
    }

    public function test_user_can_edit_and_reschedule_a_task(): void
    {
        $task = Task::factory()->for($this->user)->dueOn('2026-12-02')->create();
        $task->update(['due_date' => '2026-12-04']); // was carried over
        Passport::actingAs($this->user);

        $this->patchJson("/api/tasks/{$task->id}", ['title' => 'Renamed', 'due_date' => '2026-12-20', 'date' => '2026-12-04'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Renamed')
            ->assertJsonPath('data.due_date', '2026-12-20')
            ->assertJsonPath('data.carried_over_from', null); // a deliberate reschedule is a new plan
    }

    public function test_user_cannot_touch_other_users_tasks(): void
    {
        $task = Task::factory()->create();
        Passport::actingAs($this->user);

        $this->patchJson("/api/tasks/{$task->id}", ['completed' => true])->assertForbidden();
        $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
        $this->assertModelExists($task);
    }

    public function test_missing_task_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->patchJson('/api/tasks/999', ['completed' => true])->assertNotFound();
    }

    public function test_user_can_delete_a_task(): void
    {
        $task = $this->task();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/tasks/{$task->id}")->assertNoContent();
        $this->assertModelMissing($task);
    }
}
