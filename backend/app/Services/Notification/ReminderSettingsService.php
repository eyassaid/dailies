<?php

namespace App\Services\Notification;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

class ReminderSettingsService
{
    /** API field => users column */
    private const FIELDS = [
        'enabled' => 'goal_reminders_enabled',
        'time' => 'goal_reminder_time',
        'timezone' => 'timezone',
        'locale' => 'locale',
    ];

    public function __construct(private readonly UserRepositoryInterface $users) {}

    /** @param  array{enabled?: bool, time?: string, timezone?: string, locale?: string}  $data */
    public function update(User $user, array $data): User
    {
        $columns = [];
        foreach (self::FIELDS as $field => $column) {
            if (array_key_exists($field, $data)) {
                $columns[$column] = $data[$field];
            }
        }

        return $this->users->update($user, $columns);
    }
}
