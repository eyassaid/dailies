<?php

namespace App\Http\Controllers\Api\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\UpdateReminderSettingsRequest;
use App\Http\Resources\Notification\ReminderSettingsResource;
use App\Services\Notification\ReminderSettingsService;
use Illuminate\Http\Request;

/** The signed-in user's daily goal reminder settings (a singleton resource). */
class ReminderSettingsController extends Controller
{
    public function __construct(private readonly ReminderSettingsService $settings) {}

    public function show(Request $request): ReminderSettingsResource
    {
        $this->authorize('manageReminders', $request->user());

        return new ReminderSettingsResource($request->user());
    }

    public function update(UpdateReminderSettingsRequest $request): ReminderSettingsResource
    {
        $this->authorize('manageReminders', $request->user());

        return new ReminderSettingsResource($this->settings->update($request->user(), $request->validated()));
    }
}
