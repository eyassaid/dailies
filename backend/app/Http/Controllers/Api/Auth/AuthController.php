<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendLoginCodeRequest;
use App\Http\Requests\Auth\VerifyLoginCodeRequest;
use App\Http\Resources\Auth\VerificationCodeResource;
use App\Http\Resources\User\UserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->auth->register($request->validated());

        return (new UserResource($result['user']))
            ->additional(['token' => $result['token']])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /** Admins get a challenge (and a code by email) instead of a token: see verifyLogin(). */
    public function login(LoginRequest $request): UserResource|VerificationCodeResource
    {
        $result = $this->auth->login($request->validated('email'), $request->validated('password'), $request->ip());

        if (isset($result['challenge'])) {
            return new VerificationCodeResource($result);
        }

        return (new UserResource($result['user']))->additional(['token' => $result['token']]);
    }

    public function verifyLogin(VerifyLoginCodeRequest $request): UserResource
    {
        $result = $this->auth->verifyLoginCode($request->validated('challenge'), $request->validated('code'));

        return (new UserResource($result['user']))->additional(['token' => $result['token']]);
    }

    public function resendLoginCode(ResendLoginCodeRequest $request): VerificationCodeResource
    {
        return new VerificationCodeResource($this->auth->resendLoginCode($request->validated('challenge'), $request->ip()));
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout($request->user());

        return response()->noContent();
    }
}
