<?php

namespace App\Repositories\Contracts;

use App\Models\Expense;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface ExpenseRepositoryInterface
{
    /**
     * Every expense the user made in the month containing $month, newest first.
     *
     * @return Collection<int, Expense>
     */
    public function forUserInMonth(User $user, CarbonInterface $month): Collection;

    /**
     * Spending per category in that month, largest total first.
     *
     * @return Collection<int, object{category: string, total: string, count: int}>
     */
    public function totalsByCategory(User $user, CarbonInterface $month): Collection;

    public function create(User $user, array $data): Expense;

    public function update(Expense $expense, array $data): Expense;

    public function delete(Expense $expense): void;
}
