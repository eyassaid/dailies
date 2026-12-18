<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Step-up check for the admin Users page: an emailed code unlocks it for UNLOCK_TTL seconds.
 * Both the code and the unlock belong to the current access token, so another session
 * (or a stolen token used elsewhere) has to verify on its own.
 */
class AdminVerificationService
{
    public const UNLOCK_TTL = 900;

    public function __construct(private readonly VerificationCodeService $codes) {}

    /**
     * @return array{unlocked: bool, unlocked_until: ?string}
     */
    public function status(User $user): array
    {
        $until = $this->unlockedUntil($user);

        return [
            'unlocked' => $until !== null,
            'unlocked_until' => $until?->toISOString(),
        ];
    }

    public function isUnlocked(User $user): bool
    {
        return $this->unlockedUntil($user) !== null;
    }

    /**
     * @return array{expires_in: int, resend_in: int}
     *
     * @throws AuthorizationException when the request has no access token to tie the code to
     */
    public function sendCode(User $user, ?string $ip = null): array
    {
        $this->codes->send($this->codeKey($user), $user, VerificationCodeService::PURPOSE_ADMIN, $ip);

        return [
            'expires_in' => VerificationCodeService::CODE_TTL,
            'resend_in' => VerificationCodeService::RESEND_COOLDOWN,
        ];
    }

    /**
     * @return array{unlocked: bool, unlocked_until: ?string}
     */
    public function verify(User $user, string $code): array
    {
        if ($this->codes->verify($this->codeKey($user), $code) !== $user->id) {
            throw VerificationCodeService::invalidCode();
        }

        // Stored as an array: Redis hands bare numbers back as strings, arrays keep their types
        $until = now()->addSeconds(self::UNLOCK_TTL);
        Cache::put($this->unlockKey($user), ['until' => $until->getTimestamp()], $until);

        return $this->status($user);
    }

    /** Forget the unlock (and any pending code) of the current token, e.g. on logout. */
    public function lock(User $user): void
    {
        $tokenId = $this->tokenId($user);

        if ($tokenId !== null) {
            Cache::forget('admin-unlocked:'.$tokenId);
            $this->codes->forget('admin:'.$tokenId);
        }
    }

    protected function unlockedUntil(User $user): ?Carbon
    {
        $tokenId = $this->tokenId($user);
        $entry = $tokenId !== null ? Cache::get('admin-unlocked:'.$tokenId) : null;
        $timestamp = is_array($entry) && is_numeric($entry['until'] ?? null) ? (int) $entry['until'] : null;

        if ($timestamp === null || $timestamp <= now()->getTimestamp()) {
            return null;
        }

        return Carbon::createFromTimestamp($timestamp);
    }

    protected function codeKey(User $user): string
    {
        return 'admin:'.$this->requireTokenId($user);
    }

    protected function unlockKey(User $user): string
    {
        return 'admin-unlocked:'.$this->requireTokenId($user);
    }

    protected function requireTokenId(User $user): string
    {
        return $this->tokenId($user) ?? throw new AuthorizationException;
    }

    protected function tokenId(User $user): ?string
    {
        $id = $user->token()?->oauth_access_token_id;

        return $id !== null ? (string) $id : null;
    }
}
