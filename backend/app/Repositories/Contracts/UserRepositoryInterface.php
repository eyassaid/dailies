<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function findById(int $id): ?User;

    public function create(array $data): User;

    /**
     * Users with their bill storage usage (`storage_used`), accounts waiting for approval first.
     *
     * @param  array{search?: string, status?: 'pending'|'approved'}  $filters
     */
    public function paginateForAdmin(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /** Saves the changes and returns the user with `storage_used` loaded. */
    public function updateForAdmin(User $user, array $data): User;

    public function promoteToAdmin(User $user): User;
}
