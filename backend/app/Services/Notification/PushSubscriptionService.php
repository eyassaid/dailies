<?php

namespace App\Services\Notification;

use App\Models\PushSubscription;
use App\Models\User;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;

class PushSubscriptionService
{
    public function __construct(private readonly PushSubscriptionRepositoryInterface $repository) {}

    /**
     * Remember this browser for push. $data is the browser's PushSubscription JSON
     * ({endpoint, keys: {p256dh, auth}}) plus an optional content_encoding.
     */
    public function subscribe(User $user, array $data): PushSubscription
    {
        return $this->repository->upsertForUser($user, [
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['content_encoding'] ?? 'aes128gcm',
        ]);
    }

    /** Forget this browser. Unknown endpoints are ignored, so logging out twice is harmless. */
    public function unsubscribe(User $user, string $endpoint): void
    {
        $this->repository->deleteForUser($user, $endpoint);
    }
}
