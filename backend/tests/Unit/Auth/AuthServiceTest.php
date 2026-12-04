<?php

namespace Tests\Unit\Auth;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Auth\AuthService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    public function test_login_throws_when_user_does_not_exist(): void
    {
        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmail')->once()->with('nobody@example.com')->andReturnNull();

        $this->expectException(ValidationException::class);

        (new AuthService($repository))->login('nobody@example.com', 'secret');
    }

    public function test_login_throws_when_password_is_wrong(): void
    {
        $user = new User(['email' => 'sara@example.com']);
        $user->password = Hash::make('correct-password');

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmail')->once()->andReturn($user);

        $this->expectException(ValidationException::class);

        (new AuthService($repository))->login('sara@example.com', 'wrong-password');
    }

    public function test_login_returns_user_and_token_on_success(): void
    {
        $user = new User(['email' => 'sara@example.com']);
        $user->password = Hash::make('correct-password');

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmail')->once()->andReturn($user);

        $service = Mockery::mock(AuthService::class, [$repository])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('issueToken')->once()->with($user)->andReturn('fake-token');

        $result = $service->login('sara@example.com', 'correct-password');

        $this->assertSame($user, $result['user']);
        $this->assertSame('fake-token', $result['token']);
    }
}
