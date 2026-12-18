<?php

namespace App\Services\Auth;

use App\Mail\Auth\VerificationCodeMail;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * One-time 6-digit codes sent by email (admin login and the admin Users page).
 *
 * Only an HMAC of the code is kept, in the cache under a key chosen by the caller. A code expires
 * after CODE_TTL seconds, is dropped after MAX_ATTEMPTS wrong guesses, and works once.
 */
class VerificationCodeService
{
    public const CODE_TTL = 300;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN = 60;

    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_ADMIN = 'admin';

    /**
     * Email a new code to the user, replacing any earlier code under the same key.
     *
     * @throws ValidationException when the previous code was sent less than RESEND_COOLDOWN seconds ago
     */
    public function send(string $key, User $user, string $purpose, ?string $ip = null): void
    {
        $previous = $this->pending($key);
        if ($previous) {
            $wait = $previous['sent_at'] + self::RESEND_COOLDOWN - now()->getTimestamp();
            if ($wait > 0) {
                throw ValidationException::withMessages([
                    'code' => [__('Please wait :seconds seconds before requesting a new code.', ['seconds' => $wait])],
                ]);
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addSeconds(self::CODE_TTL);

        Cache::put($this->cacheKey($key), [
            'user_id' => $user->id,
            'code_hash' => $this->hash($code),
            'attempts' => 0,
            'sent_at' => now()->getTimestamp(),
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);

        try {
            Mail::to($user)->locale(app()->getLocale())->send(
                new VerificationCodeMail($code, $purpose, intdiv(self::CODE_TTL, 60), $ip),
            );
        } catch (Throwable $e) {
            // The code never reached the user: drop it so the cooldown doesn't block a retry
            Cache::forget($this->cacheKey($key));
            throw $e;
        }
    }

    /**
     * Check a code. On success the code is used up and the id of the user it was sent to is returned.
     *
     * @throws ValidationException when the code is wrong, expired, used or was never sent
     */
    public function verify(string $key, string $code): int
    {
        $entry = $this->pending($key);

        if (! $entry) {
            throw self::invalidCode();
        }

        if (! hash_equals($entry['code_hash'], $this->hash($code))) {
            $entry['attempts']++;

            if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($this->cacheKey($key));
            } else {
                Cache::put($this->cacheKey($key), $entry, Carbon::createFromTimestamp($entry['expires_at']));
            }

            throw self::invalidCode();
        }

        Cache::forget($this->cacheKey($key));

        return $entry['user_id'];
    }

    /**
     * The unexpired code waiting under this key, if any.
     *
     * @return array{user_id: int, code_hash: string, attempts: int, sent_at: int, expires_at: int}|null
     */
    public function pending(string $key): ?array
    {
        $entry = Cache::get($this->cacheKey($key));

        if (! is_array($entry) || $entry['expires_at'] <= now()->getTimestamp()) {
            return null;
        }

        return $entry;
    }

    public function forget(string $key): void
    {
        Cache::forget($this->cacheKey($key));
    }

    /** The same message for every failure, so a guess reveals nothing about why it failed. */
    public static function invalidCode(): ValidationException
    {
        return ValidationException::withMessages([
            'code' => [__('The code is invalid or has expired.')],
        ]);
    }

    protected function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    protected function cacheKey(string $key): string
    {
        return 'verification-code:'.$key;
    }
}
