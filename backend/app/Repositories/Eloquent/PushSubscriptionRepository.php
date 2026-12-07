<?php

namespace App\Repositories\Eloquent;

use App\Models\PushSubscription;
use App\Models\User;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use Illuminate\Support\Collection;

class PushSubscriptionRepository implements PushSubscriptionRepositoryInterface
{
    public function forUser(User $user): Collection
    {
        return $user->pushSubscriptions()->get();
    }

    public function upsertForUser(User $user, array $data): PushSubscription
    {
        $subscription = PushSubscription::query()
            ->firstOrNew(['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])]);

        $subscription->fill($data);
        $subscription->user()->associate($user);
        $subscription->save();

        return $subscription;
    }

    public function deleteForUser(User $user, string $endpoint): bool
    {
        return $user->pushSubscriptions()
            ->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))
            ->delete() > 0;
    }

    public function deleteByEndpoints(array $endpoints): int
    {
        if ($endpoints === []) {
            return 0;
        }

        return PushSubscription::query()
            ->whereIn('endpoint_hash', array_map(PushSubscription::hashEndpoint(...), $endpoints))
            ->delete();
    }
}
