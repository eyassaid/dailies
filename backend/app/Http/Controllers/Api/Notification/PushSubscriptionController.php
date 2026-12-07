<?php

namespace App\Http\Controllers\Api\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\DestroyPushSubscriptionRequest;
use App\Http\Requests\Notification\StorePushSubscriptionRequest;
use App\Http\Resources\Notification\PushSubscriptionResource;
use App\Models\PushSubscription;
use App\Services\Notification\PushSubscriptionService;
use Illuminate\Http\Response;

/**
 * Devices are addressed by their push endpoint (the browser knows it, not our id):
 * POST registers this browser, DELETE with the same endpoint forgets it.
 */
class PushSubscriptionController extends Controller
{
    public function __construct(private readonly PushSubscriptionService $subscriptions) {}

    public function store(StorePushSubscriptionRequest $request): PushSubscriptionResource
    {
        $this->authorize('create', PushSubscription::class);

        return new PushSubscriptionResource($this->subscriptions->subscribe($request->user(), $request->validated()));
    }

    public function destroy(DestroyPushSubscriptionRequest $request): Response
    {
        $this->authorize('deleteOwn', PushSubscription::class);

        $this->subscriptions->unsubscribe($request->user(), $request->validated('endpoint'));

        return response()->noContent();
    }
}
