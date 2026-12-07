<?php

namespace App\Repositories\Eloquent;

use App\Models\Bill;
use App\Models\User;
use App\Repositories\Contracts\BillRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

class BillRepository implements BillRepositoryInterface
{
    public function paginateForUser(User $user, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->filtered($user, $filters);

        if (($filters['sort'] ?? 'latest') === 'largest') {
            $query->orderByDesc('image_size');
        } else {
            $query->orderByDesc('paid_on');
        }

        return $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function totalAmountForUser(User $user, array $filters = []): string
    {
        return number_format((float) $this->filtered($user, $filters)->sum('amount'), 2, '.', '');
    }

    public function storageUsedBy(User $user): int
    {
        return (int) Bill::query()->whereBelongsTo($user)->sum('image_size');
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

    public function expiredOn(CarbonInterface $day): LazyCollection
    {
        return Bill::query()
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '<=', $day->toDateString())
            ->lazyById();
    }

    /**
     * @return Builder<Bill>
     */
    private function filtered(User $user, array $filters): Builder
    {
        return Bill::query()
            ->whereBelongsTo($user)
            // Hide expired bills right away, even before the scheduled prune has deleted them
            ->where(fn (Builder $q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>', today()->toDateString()))
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where('title', 'like', '%'.$search.'%'))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('paid_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('paid_on', '<=', $to));
    }
}
