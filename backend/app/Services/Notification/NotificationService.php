<?php

namespace App\Services\Notification;

use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

class NotificationService
{
    public function __construct(private readonly NotificationRepositoryInterface $repository) {}

    /** @param  array{unread?: bool, per_page?: int}  $filters */
    public function list(User $user, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginateForUser(
            $user,
            (bool) ($filters['unread'] ?? false),
            (int) ($filters['per_page'] ?? 20),
        );
    }

    public function unreadCount(User $user): int
    {
        return $this->repository->unreadCount($user);
    }

    public function markRead(DatabaseNotification $notification, bool $read = true): DatabaseNotification
    {
        return $this->repository->markRead($notification, $read);
    }

    public function markAllRead(User $user): int
    {
        return $this->repository->markAllRead($user);
    }
}
