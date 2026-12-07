<?php

namespace App\Policies\Notification;

use App\Models\User;

/**
 * Anyone signed in may register or remove their own devices. Removal is looked up within the
 * user's own subscriptions (by endpoint), so it can never touch someone else's device.
 */
class PushSubscriptionPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function deleteOwn(User $user): bool
    {
        return true;
    }
}
