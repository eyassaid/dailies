<?php

namespace App\Http\Controllers\Api\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\IndexNotificationRequest;
use App\Http\Requests\Notification\UpdateNotificationRequest;
use App\Http\Resources\Notification\NotificationResource;
use App\Services\Notification\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    /** Newest first; meta.unread_count feeds the badge on the bell. */
    public function index(IndexNotificationRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DatabaseNotification::class);

        return NotificationResource::collection($this->notifications->list($request->user(), $request->validated()))
            ->additional(['meta' => ['unread_count' => $this->notifications->unreadCount($request->user())]]);
    }

    public function update(UpdateNotificationRequest $request, DatabaseNotification $notification): NotificationResource
    {
        $this->authorize('update', $notification);

        return new NotificationResource($this->notifications->markRead($notification, $request->validated('read')));
    }

    public function readAll(Request $request): Response
    {
        $this->authorize('viewAny', DatabaseNotification::class);

        $this->notifications->markAllRead($request->user());

        return response()->noContent();
    }
}
