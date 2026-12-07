<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

class UserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function paginateForAdmin(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return User::query()
            ->withSum('bills as storage_used', 'image_size')
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(
                fn (Builder $q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'),
            ))
            ->when(($filters['status'] ?? null) === 'pending', fn (Builder $q) => $q->whereNull('bills_approved_at')->where('is_admin', false))
            ->when(($filters['status'] ?? null) === 'approved', fn (Builder $q) => $q->where(
                fn (Builder $q) => $q->whereNotNull('bills_approved_at')->orWhere('is_admin', true),
            ))
            ->orderByRaw('case when bills_approved_at is null and is_admin = 0 then 0 else 1 end')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function updateForAdmin(User $user, array $data): User
    {
        $user->update($data);

        return $user->refresh()->loadSum('bills as storage_used', 'image_size');
    }

    public function promoteToAdmin(User $user): User
    {
        // is_admin is not mass assignable on purpose
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function withGoalRemindersEnabled(): LazyCollection
    {
        return User::query()->where('goal_reminders_enabled', true)->lazyById(200);
    }
}
