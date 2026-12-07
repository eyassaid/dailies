<?php

namespace Tests\Feature\Notification;

use App\Models\Goal;
use App\Models\GoalEntry;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Notification\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Mockery\MockInterface;
use Tests\TestCase;

class SendGoalRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // 17:05 UTC = 20:05 in Riyadh (UTC+3), a Monday
        Carbon::setTestNow('2026-12-07 17:05:00');
        $this->user = User::factory()->create([
            'goal_reminders_enabled' => true,
            'goal_reminder_time' => '20:00',
            'timezone' => 'Asia/Riyadh',
        ]);
    }

    private function goal(array $attributes, ?int $loggedToday = null, string $periodStart = '2026-12-07'): Goal
    {
        $goal = Goal::factory()->for($this->user)->create($attributes + ['max_target' => null]);
        if ($loggedToday !== null) {
            GoalEntry::factory()->for($goal)->create(['period_start' => $periodStart, 'value' => $loggedToday]);
        }

        return $goal;
    }

    /** Push is configured; every send() call is recorded instead of hitting a push service. */
    private function fakePush(): Collection
    {
        $sent = collect();
        $this->mock(WebPushSender::class, function (MockInterface $mock) use ($sent) {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            $mock->shouldReceive('send')->andReturnUsing(function ($devices, array $payload, ?string $topic) use ($sent) {
                $sent->push(compact('devices', 'payload', 'topic'));
            });
        });

        return $sent;
    }

    public function test_due_user_gets_a_digest_of_unfinished_goals(): void
    {
        $push = $this->fakePush();
        PushSubscription::factory()->for($this->user)->count(2)->create();
        $read = $this->goal(['title' => 'Read', 'min_target' => 10, 'unit' => 'pages'], loggedToday: 3);
        $this->goal(['title' => 'Walk', 'min_target' => 1], loggedToday: 1); // done
        // Weekly goal: the week started on Sunday Dec 6, nothing logged yet
        $this->goal(['title' => 'Gym', 'frequency' => 'weekly', 'min_target' => 3]);
        Goal::factory()->create(['title' => 'Not mine']);

        $this->artisan('goals:send-reminders')->expectsOutput('Sent 1 goal reminder(s).')->assertSuccessful();

        $notification = $this->user->notifications()->sole();
        $this->assertSame('goal_reminder', $notification->data['kind']);
        $this->assertSame('2026-12-07', $notification->data['date']);
        $this->assertSame(['Read', 'Gym'], array_column($notification->data['goals'], 'title'));
        $this->assertSame(
            ['id' => $read->id, 'title' => 'Read', 'frequency' => 'daily', 'unit' => 'pages', 'value' => 3, 'min_target' => 10],
            $notification->data['goals'][0],
        );
        $this->assertSame('2026-12-07', $this->user->fresh()->goal_reminder_last_on);

        $this->assertCount(1, $push);
        $this->assertCount(2, $push[0]['devices']);
        $this->assertSame('goal-reminder', $push[0]['topic']);
        $this->assertSame([
            'title' => 'Time to check in on your goals',
            'body' => 'Still open: Read, Gym',
            'url' => '/goals',
            'tag' => 'goal-reminder',
            'notification_id' => $notification->id,
        ], $push[0]['payload']);
    }

    public function test_a_user_is_reminded_only_once_a_day(): void
    {
        $this->fakePush();
        $this->goal(['min_target' => 1]);

        $this->artisan('goals:send-reminders')->expectsOutput('Sent 1 goal reminder(s).');
        Carbon::setTestNow('2026-12-07 17:10:00');
        $this->artisan('goals:send-reminders')->expectsOutput('Sent 0 goal reminder(s).');

        $this->assertSame(1, $this->user->notifications()->count());

        // Next local day, same time: reminded again
        Carbon::setTestNow('2026-12-08 17:05:00');
        $this->artisan('goals:send-reminders')->expectsOutput('Sent 1 goal reminder(s).');
    }

    public function test_nothing_is_sent_before_the_users_local_time(): void
    {
        $this->fakePush();
        $this->goal(['min_target' => 1]);
        Carbon::setTestNow('2026-12-07 16:55:00'); // 19:55 in Riyadh

        $this->artisan('goals:send-reminders')->expectsOutput('Sent 0 goal reminder(s).');

        $this->assertSame(0, $this->user->notifications()->count());
        $this->assertNull($this->user->fresh()->goal_reminder_last_on);
    }

    public function test_a_missed_reminder_is_skipped_once_the_catch_up_window_has_passed(): void
    {
        $this->fakePush();
        $this->goal(['min_target' => 1]);
        Carbon::setTestNow('2026-12-07 20:30:00'); // 23:30 in Riyadh, 3.5 hours late

        $this->artisan('goals:send-reminders')->expectsOutput('Sent 0 goal reminder(s).');

        $this->assertSame(0, $this->user->notifications()->count());
    }

    public function test_no_reminder_when_every_goal_is_done(): void
    {
        $push = $this->fakePush();
        $this->goal(['min_target' => 2], loggedToday: 2);

        $this->artisan('goals:send-reminders')->expectsOutput('Sent 0 goal reminder(s).');

        $this->assertSame(0, $this->user->notifications()->count());
        $this->assertCount(0, $push);
        $this->assertSame('2026-12-07', $this->user->fresh()->goal_reminder_last_on); // checked for today
    }

    public function test_users_with_reminders_off_are_skipped(): void
    {
        $this->fakePush();
        $this->user->update(['goal_reminders_enabled' => false]);
        $this->goal(['min_target' => 1]);

        $this->artisan('goals:send-reminders')->expectsOutput('Sent 0 goal reminder(s).');

        $this->assertSame(0, $this->user->notifications()->count());
        $this->assertNull($this->user->fresh()->goal_reminder_last_on);
    }

    public function test_reminder_is_still_listed_in_the_app_without_push(): void
    {
        $push = $this->fakePush(); // configured, but the user never allowed notifications on a device
        $this->goal(['min_target' => 1]);

        $this->artisan('goals:send-reminders')->expectsOutput('Sent 1 goal reminder(s).');

        $this->assertSame(1, $this->user->notifications()->count());
        $this->assertCount(0, $push);
    }

    public function test_push_text_is_in_the_users_language(): void
    {
        $push = $this->fakePush();
        $this->user->update(['locale' => 'ar']);
        PushSubscription::factory()->for($this->user)->create();
        foreach (['قراءة', 'مشي', 'ماء', 'نوم', 'رياضة'] as $title) {
            $this->goal(['title' => $title, 'min_target' => 1]);
        }

        $this->artisan('goals:send-reminders');

        $this->assertSame('حان وقت مراجعة أهدافك', $push[0]['payload']['title']);
        $this->assertSame('لم تكتمل بعد: قراءة، مشي، ماء و2 أخرى', $push[0]['payload']['body']);
    }
}
