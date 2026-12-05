<?php

namespace App\Repositories\Eloquent;

use App\Models\Expense;
use App\Models\User;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ExpenseRepository implements ExpenseRepositoryInterface
{
    public function forUserInMonth(User $user, CarbonInterface $month): Collection
    {
        return $this->inMonth($user, $month)
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->get();
    }

    public function totalsByCategory(User $user, CarbonInterface $month): Collection
    {
        return $this->inMonth($user, $month)
            ->toBase()
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();
    }

    public function create(User $user, array $data): Expense
    {
        return $user->expenses()->create($data);
    }

    public function update(Expense $expense, array $data): Expense
    {
        $expense->update($data);

        return $expense->refresh();
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }

    /**
     * @return Builder<Expense>
     */
    private function inMonth(User $user, CarbonInterface $month): Builder
    {
        return Expense::query()
            ->whereBelongsTo($user)
            ->whereBetween('spent_on', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ]);
    }
}
