<?php

namespace App\Repositories\Contracts;

use App\Models\Bill;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\LazyCollection;

interface BillRepositoryInterface
{
    /** latest: newest payment first; largest: biggest picture first (to free up storage). */
    public const SORTS = ['latest', 'largest'];

    /**
     * @param  array{search?: string, from?: string, to?: string, sort?: string}  $filters
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 12): LengthAwarePaginator;

    /**
     * Sum of amounts across every bill matching the filters (not just one page).
     *
     * @param  array{search?: string, from?: string, to?: string}  $filters
     */
    public function totalAmountForUser(User $user, array $filters = []): string;

    /** Bytes of bill pictures the user currently stores. */
    public function storageUsedBy(User $user): int;

    public function create(User $user, array $data): Bill;

    public function update(Bill $bill, array $data): Bill;

    public function delete(Bill $bill): void;

    /**
     * Bills whose expiration date is on or before the given day, across all users.
     *
     * @return LazyCollection<int, Bill>
     */
    public function expiredOn(CarbonInterface $day): LazyCollection;
}
