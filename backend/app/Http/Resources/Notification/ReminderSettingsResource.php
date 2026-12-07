<?php

namespace App\Http\Resources\Notification;

use App\Services\Notification\WebPushSender;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** The goal reminder settings of a user (the resource is the User). */
class ReminderSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $push = app(WebPushSender::class);

        return [
            'enabled' => $this->goal_reminders_enabled,
            'time' => $this->goal_reminder_time,
            'timezone' => $this->timezone,
            'locale' => $this->locale,
            'push' => [
                // false while the server has no VAPID keys: reminders then only appear in the app
                'available' => $push->isConfigured(),
                'public_key' => $push->publicKey(),
            ],
        ];
    }
}
