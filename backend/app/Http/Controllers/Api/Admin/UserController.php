<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\Admin\AdminUserResource;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

    public function index(IndexUserRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        return AdminUserResource::collection($this->users->paginate($request->validated()));
    }

    public function update(UpdateUserRequest $request, User $user): AdminUserResource
    {
        $this->authorize('update', $user);

        return new AdminUserResource($this->users->update($user, $request->validated()));
    }
}
