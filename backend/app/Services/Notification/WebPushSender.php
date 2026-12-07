<?php

namespace App\Services\Notification;

use App\Models\PushSubscription;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends Web Push messages to a user's devices (VAPID keys from config/webpush.php) and forgets
 * the devices the push services report as gone.
 */
class WebPushSender
{
    public function __construct(private readonly PushSubscriptionRepositoryInterface $subscriptions) {}

    public function isConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    /** The key browsers need to subscribe (null while push is not set up). */
    public function publicKey(): ?string
    {
        return $this->isConfigured() ? config('webpush.vapid.public_key') : null;
    }

    /**
     * @param  iterable<PushSubscription>  $subscriptions
     * @param  array<string, mixed>  $payload  JSON-encoded and read by the service worker (public/push-sw.js)
     * @param  string|null  $topic  a newer message with the same topic replaces one still waiting on the push service
     */
    public function send(iterable $subscriptions, array $payload, ?string $topic = null): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $webPush = $this->client();
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $options = array_filter(['topic' => $topic]);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(new Subscription(
                $subscription->endpoint,
                $subscription->public_key,
                $subscription->auth_token,
                $subscription->content_encoding,
            ), $body, $options);
        }

        $expired = [];
        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                $expired[] = $report->getEndpoint();
            } elseif (! $report->isSuccess()) {
                Log::warning('Web push delivery failed', ['reason' => $report->getReason()]);
            }
        }

        $this->subscriptions->deleteByEndpoints($expired);
    }

    protected function client(): WebPush
    {
        return new WebPush(
            ['VAPID' => [
                'subject' => config('webpush.vapid.subject'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ]],
            ['TTL' => config('webpush.ttl'), 'urgency' => 'normal'],
        );
    }
}
