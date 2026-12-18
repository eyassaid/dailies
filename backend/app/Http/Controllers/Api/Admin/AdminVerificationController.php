<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyAdminCodeRequest;
use App\Http\Resources\Admin\AdminVerificationResource;
use App\Http\Resources\Auth\VerificationCodeResource;
use App\Models\User;
use App\Services\Admin\AdminVerificationService;
use Illuminate\Http\Request;

/** Unlocking the admin Users page with an emailed code. Nothing is sent until the admin asks for it. */
class AdminVerificationController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verification) {}

    public function show(Request $request): AdminVerificationResource
    {
        $this->authorize('viewAny', User::class);

        return new AdminVerificationResource($this->verification->status($request->user()));
    }

    public function send(Request $request): VerificationCodeResource
    {
        $this->authorize('viewAny', User::class);

        return new VerificationCodeResource($this->verification->sendCode($request->user(), $request->ip()));
    }

    public function verify(VerifyAdminCodeRequest $request): AdminVerificationResource
    {
        $this->authorize('viewAny', User::class);

        return new AdminVerificationResource($this->verification->verify($request->user(), $request->validated('code')));
    }
}
