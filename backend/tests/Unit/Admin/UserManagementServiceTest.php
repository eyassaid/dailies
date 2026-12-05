<?php

namespace Tests\Unit\Admin;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\UserManagementService;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class UserManagementServiceTest extends TestCase
{
    public function test_approving_sets_the_approval_time(): void
    {
        $this->travelTo('2026-12-10 08:00:00');
        $user = new User;

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('updateForAdmin')
            ->once()
            ->withArgs(fn (User $u, array $data) => $data['bills_approved_at']->equalTo(Carbon::parse('2026-12-10 08:00:00')))
            ->andReturn($user);

        (new UserManagementService($repository))->update($user, ['bills_approved' => true]);
    }

    public function test_approving_again_keeps_the_original_approval_time(): void
    {
        $user = new User(['bills_approved_at' => '2026-01-01 00:00:00']);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('updateForAdmin')
            ->once()
            ->withArgs(fn (User $u, array $data) => $data['bills_approved_at']->toDateString() === '2026-01-01')
            ->andReturn($user);

        (new UserManagementService($repository))->update($user, ['bills_approved' => true]);
    }

    public function test_revoking_clears_approval_and_quota_is_converted_from_megabytes(): void
    {
        $user = new User(['bills_approved_at' => '2026-01-01 00:00:00']);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('updateForAdmin')
            ->once()
            ->with($user, ['bills_approved_at' => null, 'storage_quota' => 75 * 1024 * 1024])
            ->andReturn($user);

        (new UserManagementService($repository))->update($user, ['bills_approved' => false, 'storage_quota_mb' => 75]);
    }
}
