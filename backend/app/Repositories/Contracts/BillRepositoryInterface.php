<?php

namespace App\Repositories\Contracts;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BillRepositoryInterface
{
    /**
     * @param  array{search?: string, from?: string, to?: string}  $filters
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 12): LengthAwarePaginator;

    /**
     * Sum of amounts across every bill matching the filters (not just one page).
     *
     * @param  array{search?: string, from?: string, to?: string}  $filters
     */
    public function totalAmountForUser(User $user, array $filters = []): string;

    public function create(User $user, array $data): Bill;

    public function update(Bill $bill, array $data): Bill;

    public function delete(Bill $bill): void;
}
