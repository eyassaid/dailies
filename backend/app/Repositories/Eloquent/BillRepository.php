<?php

namespace App\Repositories\Eloquent;

use App\Models\Bill;
use App\Models\User;
use App\Repositories\Contracts\BillRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class BillRepository implements BillRepositoryInterface
{
    public function paginateForUser(User $user, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return $this->filtered($user, $filters)
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function totalAmountForUser(User $user, array $filters = []): string
    {
        return number_format((float) $this->filtered($user, $filters)->sum('amount'), 2, '.', '');
    }

    public function create(User $user, array $data): Bill
    {
        return $user->bills()->create($data);
    }

    public function update(Bill $bill, array $data): Bill
    {
        $bill->update($data);

        return $bill->refresh();
    }

    public function delete(Bill $bill): void
    {
        $bill->delete();
    }

    /**
     * @return Builder<Bill>
     */
    private function filtered(User $user, array $filters): Builder
    {
        return Bill::query()
            ->whereBelongsTo($user)
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where('title', 'like', '%'.$search.'%'))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('paid_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('paid_on', '<=', $to));
    }
}
