<?php

namespace App\Http\Middleware;

use App\Services\Admin\AdminVerificationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Blocks admin pages until the current session has confirmed an emailed code (see AdminVerificationService). */
class EnsureAdminVerified
{
    public function __construct(private readonly AdminVerificationService $verification) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_admin && ! $this->verification->isUnlocked($user)) {
            return response()->json([
                'message' => __('Confirm the code sent to your email to open this page.'),
                'code' => 'admin_verification_required',
            ], Response::HTTP_FORBIDDEN);
        }

        // Non-admins fall through to the policy, which answers 403 for them
        return $next($request);
    }
}
