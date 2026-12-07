<?php

namespace App\Repositories\Contracts;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Collection;

interface PushSubscriptionRepositoryInterface
{
    /** @return Collection<int, PushSubscription> */
    public function forUser(User $user): Collection;

    /**
     * Store the device for $user. A device is identified by its endpoint: subscribing again
     * (or from another account in the same browser) updates the existing row.
     */
    public function upsertForUser(User $user, array $data): PushSubscription;

    /** Remove one of the user's devices; returns whether something was removed. */
    public function deleteForUser(User $user, string $endpoint): bool;

    /**
     * Remove devices the push service reports as gone (unsubscribed, app uninstalled…).
     *
     * @param  list<string>  $endpoints
     */
    public function deleteByEndpoints(array $endpoints): int;
}
