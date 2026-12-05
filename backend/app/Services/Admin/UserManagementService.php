<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

/**
 * Admin tasks on accounts: approving access to bills and setting storage limits.
 */
class UserManagementService
{
    public const BYTES_PER_MB = 1024 * 1024;

    public function __construct(private readonly UserRepositoryInterface $users) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        $perPage = (int) Arr::pull($filters, 'per_page', 20);

        return $this->users->paginateForAdmin($filters, $perPage);
    }

    /**
     * @param  array{bills_approved?: bool, storage_quota_mb?: int}  $data
     */
    public function update(User $user, array $data): User
    {
        $changes = [];

        if (array_key_exists('bills_approved', $data)) {
            // Keep the original approval time when approving again
            $changes['bills_approved_at'] = $data['bills_approved'] ? ($user->bills_approved_at ?? now()) : null;
        }

        if (array_key_exists('storage_quota_mb', $data)) {
            $changes['storage_quota'] = (int) $data['storage_quota_mb'] * self::BYTES_PER_MB;
        }

        return $this->users->updateForAdmin($user, $changes);
    }

    public function exists(string $email): bool
    {
        return $this->users->findByEmail($email) !== null;
    }

    /**
     * Grants admin rights to an existing account, or creates a new admin account.
     *
     * @return array{user: User, created: bool}
     */
    public function makeAdmin(string $email, ?string $name = null, ?string $password = null): array
    {
        $user = $this->users->findByEmail($email);
        $created = $user === null;

        $user ??= $this->users->create(['name' => $name, 'email' => $email, 'password' => $password]);

        return ['user' => $this->users->promoteToAdmin($user), 'created' => $created];
    }
}
