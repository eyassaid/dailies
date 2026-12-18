<?php

namespace Tests\Unit\Auth;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\AdminVerificationService;
use App\Services\Auth\AuthService;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    private UserRepositoryInterface&MockInterface $repository;

    private VerificationCodeService&MockInterface $codes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(UserRepositoryInterface::class);
        $this->codes = Mockery::mock(VerificationCodeService::class);
    }

    private function service(): AuthService
    {
        return new AuthService($this->repository, $this->codes, Mockery::mock(AdminVerificationService::class));
    }

    /** A service whose token issuing is faked (Passport keys aren't available in unit tests). */
    private function serviceWithFakeTokens(): AuthService&MockInterface
    {
        $service = Mockery::mock(AuthService::class, [$this->repository, $this->codes, Mockery::mock(AdminVerificationService::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('issueToken')->andReturn('fake-token');

        return $service;
    }

    private function userWithPassword(bool $admin = false): User
    {
        $user = new User(['email' => 'sara@example.com']);
        $user->password = Hash::make('correct-password');
        $user->is_admin = $admin;
        $user->id = 7;

        return $user;
    }

    public function test_login_throws_when_user_does_not_exist(): void
    {
        $this->repository->shouldReceive('findByEmail')->once()->with('nobody@example.com')->andReturnNull();

        $this->expectException(ValidationException::class);

        $this->service()->login('nobody@example.com', 'secret');
    }

    public function test_login_throws_when_password_is_wrong(): void
    {
        $this->repository->shouldReceive('findByEmail')->once()->andReturn($this->userWithPassword());
        $this->codes->shouldNotReceive('send');

        $this->expectException(ValidationException::class);

        $this->service()->login('sara@example.com', 'wrong-password');
    }

    public function test_login_returns_user_and_token_on_success(): void
    {
        $user = $this->userWithPassword();
        $this->repository->shouldReceive('findByEmail')->once()->andReturn($user);
        $this->codes->shouldNotReceive('send');

        $result = $this->serviceWithFakeTokens()->login('sara@example.com', 'correct-password');

        $this->assertSame($user, $result['user']);
        $this->assertSame('fake-token', $result['token']);
    }

    public function test_admin_login_sends_a_code_instead_of_issuing_a_token(): void
    {
        $admin = $this->userWithPassword(admin: true);
        $this->repository->shouldReceive('findByEmail')->once()->andReturn($admin);
        $this->codes->shouldReceive('send')
            ->once()
            ->with(Mockery::pattern('/^login:[A-Za-z0-9]{64}$/'), $admin, VerificationCodeService::PURPOSE_LOGIN, '10.0.0.1');

        $service = $this->serviceWithFakeTokens();
        $service->shouldNotReceive('issueToken');

        $result = $service->login('sara@example.com', 'correct-password', '10.0.0.1');

        $this->assertArrayNotHasKey('token', $result);
        $this->assertSame(64, strlen($result['challenge']));
        $this->assertSame(VerificationCodeService::CODE_TTL, $result['expires_in']);
    }

    public function test_verify_login_code_issues_a_token_for_the_user_the_code_was_sent_to(): void
    {
        $admin = $this->userWithPassword(admin: true);
        $challenge = str_repeat('a', 64);
        $this->codes->shouldReceive('verify')->once()->with('login:'.$challenge, '123456')->andReturn(7);
        $this->repository->shouldReceive('findById')->once()->with(7)->andReturn($admin);

        $result = $this->serviceWithFakeTokens()->verifyLoginCode($challenge, '123456');

        $this->assertSame($admin, $result['user']);
        $this->assertSame('fake-token', $result['token']);
    }

    public function test_resend_fails_for_an_unknown_challenge(): void
    {
        $this->codes->shouldReceive('pending')->once()->andReturnNull();
        $this->codes->shouldNotReceive('send');

        $this->expectException(ValidationException::class);

        $this->service()->resendLoginCode(str_repeat('b', 64));
    }
}
