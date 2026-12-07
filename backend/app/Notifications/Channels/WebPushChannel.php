<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use App\Services\Notification\WebPushSender;
use Illuminate\Notifications\Notification;

/**
 * Notification channel for browser/phone notifications. A notification opts in by listing this
 * class in via() and implementing toWebPush(User): array (and optionally webPushTopic()).
 */
class WebPushChannel
{
    public function __construct(
        private readonly WebPushSender $sender,
        private readonly PushSubscriptionRepositoryInterface $subscriptions,
    ) {}

    public function send(User $notifiable, Notification $notification): void
    {
        if (! $this->sender->isConfigured() || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        $devices = $this->subscriptions->forUser($notifiable);
        if ($devices->isEmpty()) {
            return;
        }

        $topic = method_exists($notification, 'webPushTopic') ? $notification->webPushTopic() : null;

        $this->sender->send($devices, $notification->toWebPush($notifiable), $topic);
    }
}
