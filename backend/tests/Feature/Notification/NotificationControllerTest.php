<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Notifications\Goal\GoalReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Laravel\Passport\Passport;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private const GOALS = [['id' => 1, 'title' => 'Read', 'frequency' => 'daily', 'unit' => 'pages', 'value' => 3, 'min_target' => 10]];

    private function remind(User $user, string $date = '2026-12-07'): DatabaseNotification
    {
        Carbon::setTestNow(now()->addMinute()); // distinct timestamps keep "newest first" deterministic
        $user->notify(new GoalReminderNotification(self::GOALS, $date));

        return $user->notifications()->latest()->firstOrFail();
    }

    public function test_guest_cannot_access_notifications(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->postJson('/api/notifications/read-all')->assertUnauthorized();
    }

    public function test_user_sees_own_notifications_newest_first_with_unread_count(): void
    {
        $user = User::factory()->create();
        Carbon::setTestNow('2026-12-06 20:00:00');
        $this->remind($user, '2026-12-06')->markAsRead();
        Carbon::setTestNow('2026-12-07 20:00:00');
        $this->remind($user);
        $this->remind(User::factory()->create()); // someone else's
        Passport::actingAs($user);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.kind', 'goal_reminder')
            ->assertJsonPath('data.0.payload.date', '2026-12-07')
            ->assertJsonPath('data.0.payload.goals.0.title', 'Read')
            ->assertJsonPath('data.0.read', false)
            ->assertJsonPath('data.1.read', true)
            ->assertJsonPath('meta.unread_count', 1)
            ->assertJsonStructure(['data' => [['id', 'kind', 'payload', 'read', 'read_at', 'created_at']], 'meta' => ['current_page', 'total', 'unread_count'], 'links']);
    }

    public function test_unread_filter_and_page_size(): void
    {
        $user = User::factory()->create();
        $this->remind($user)->markAsRead();
        $this->remind($user);
        $this->remind($user);
        Passport::actingAs($user);

        $this->getJson('/api/notifications?unread=1&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.read', false);

        $this->getJson('/api/notifications?per_page=500')->assertUnprocessable()->assertJsonValidationErrors(['per_page']);
    }

    public function test_user_can_mark_a_notification_read_and_unread(): void
    {
        $user = User::factory()->create();
        $notification = $this->remind($user);
        Passport::actingAs($user);

        $this->patchJson("/api/notifications/{$notification->id}", ['read' => true])
            ->assertOk()
            ->assertJsonPath('data.read', true);
        $this->assertNotNull($notification->fresh()->read_at);

        $this->patchJson("/api/notifications/{$notification->id}", ['read' => false])
            ->assertOk()
            ->assertJsonPath('data.read', false);
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_marking_requires_a_read_flag(): void
    {
        $user = User::factory()->create();
        $notification = $this->remind($user);
        Passport::actingAs($user);

        $this->patchJson("/api/notifications/{$notification->id}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['read']);
    }

    public function test_user_cannot_touch_someone_elses_notification(): void
    {
        $notification = $this->remind(User::factory()->create());
        Passport::actingAs(User::factory()->create());

        $this->patchJson("/api/notifications/{$notification->id}", ['read' => true])->assertForbidden();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_unknown_notification_is_not_found(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->patchJson('/api/notifications/00000000-0000-0000-0000-000000000000', ['read' => true])->assertNotFound();
    }

    public function test_user_can_mark_everything_read(): void
    {
        $user = User::factory()->create();
        $this->remind($user);
        $this->remind($user);
        $other = $this->remind(User::factory()->create());
        Passport::actingAs($user);

        $this->postJson('/api/notifications/read-all')->assertNoContent();

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertNull($other->fresh()->read_at);
    }
}
