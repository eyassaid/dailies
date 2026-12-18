<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\AdminVerificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public const TOKEN_NAME = 'spa';

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly VerificationCodeService $codes,
        private readonly AdminVerificationService $adminVerification,
    ) {}

    /**
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = $this->users->create($data);

            return ['user' => $user, 'token' => $this->issueToken($user)];
        });
    }

    /**
     * Regular users get a token straight away. Admins get a challenge instead and a code by email,
     * which they trade for a token with verifyLoginCode().
     *
     * @return array{user: User, token: string}|array{challenge: string, expires_in: int, resend_in: int}
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password, ?string $ip = null): array
    {
        $user = $this->users->findByEmail($email);

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if ($user->is_admin) {
            $challenge = Str::random(64);
            $this->codes->send($this->challengeKey($challenge), $user, VerificationCodeService::PURPOSE_LOGIN, $ip);

            return $this->challengeResult($challenge);
        }

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    /**
     * @return array{user: User, token: string}
     *
     * @throws ValidationException
     */
    public function verifyLoginCode(string $challenge, string $code): array
    {
        $userId = $this->codes->verify($this->challengeKey($challenge), $code);
        $user = $this->users->findById($userId) ?? throw VerificationCodeService::invalidCode();

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    /**
     * @return array{challenge: string, expires_in: int, resend_in: int}
     *
     * @throws ValidationException
     */
    public function resendLoginCode(string $challenge, ?string $ip = null): array
    {
        $pending = $this->codes->pending($this->challengeKey($challenge));
        $user = $pending ? $this->users->findById($pending['user_id']) : null;

        if (! $user) {
            throw VerificationCodeService::invalidCode();
        }

        $this->codes->send($this->challengeKey($challenge), $user, VerificationCodeService::PURPOSE_LOGIN, $ip);

        return $this->challengeResult($challenge);
    }

    public function logout(User $user): void
    {
        $this->adminVerification->lock($user);
        $user->token()?->revoke();
    }

    protected function issueToken(User $user): string
    {
        return $user->createToken(self::TOKEN_NAME)->accessToken;
    }

    protected function challengeKey(string $challenge): string
    {
        return 'login:'.$challenge;
    }

    /**
     * @return array{challenge: string, expires_in: int, resend_in: int}
     */
    protected function challengeResult(string $challenge): array
    {
        return [
            'challenge' => $challenge,
            'expires_in' => VerificationCodeService::CODE_TTL,
            'resend_in' => VerificationCodeService::RESEND_COOLDOWN,
        ];
    }
}
