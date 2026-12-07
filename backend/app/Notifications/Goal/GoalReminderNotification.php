<?php

namespace App\Notifications\Goal;

use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/**
 * The daily digest of goals whose current period has not reached its minimum yet.
 * Stored for the in-app list (database) and pushed to the user's devices.
 *
 * Laravel sends it in the user's preferred locale (User::preferredLocale()), so __() below
 * already speaks the user's language.
 */
class GoalReminderNotification extends Notification
{
    public const KIND = 'goal_reminder';

    /**
     * @param  list<array{id: int, title: string, frequency: string, unit: string|null, value: int, min_target: int}>  $goals
     * @param  string  $date  the user's local date ("Y-m-d") the reminder is for
     */
    public function __construct(
        public readonly array $goals,
        public readonly string $date,
    ) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /** Stored as the in-app notification; the SPA renders the text in its current language. */
    public function toArray(User $notifiable): array
    {
        return [
            'kind' => self::KIND,
            'date' => $this->date,
            'goals' => $this->goals,
        ];
    }

    public function toWebPush(User $notifiable): array
    {
        $titles = array_column($this->goals, 'title');
        $shown = array_slice($titles, 0, 3);
        $more = count($titles) - count($shown);

        $list = implode(__(', '), $shown);
        if ($more > 0) {
            $list .= ' '.__('and :count more', ['count' => $more]);
        }

        return [
            'title' => __('Time to check in on your goals'),
            'body' => __('Still open: :goals', ['goals' => $list]),
            'url' => '/goals',
            'tag' => 'goal-reminder', // a newer reminder replaces an older one on the device
            'notification_id' => $this->id,
        ];
    }

    public function webPushTopic(): string
    {
        return 'goal-reminder';
    }
}
