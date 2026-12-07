<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

interface NotificationRepositoryInterface
{
    /** The user's in-app notifications, newest first. */
    public function paginateForUser(User $user, bool $unreadOnly = false, int $perPage = 20): LengthAwarePaginator;

    public function unreadCount(User $user): int;

    public function markRead(DatabaseNotification $notification, bool $read): DatabaseNotification;

    /** Returns how many notifications were marked as read. */
    public function markAllRead(User $user): int;
}
