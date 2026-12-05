<?php

namespace App\Services\Expense;

use App\Models\Expense;
use App\Models\User;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ExpenseService
{
    public function __construct(private readonly ExpenseRepositoryInterface $repository) {}

    /**
     * @param  string  $month  "YYYY-MM"
     * @return Collection<int, Expense>
     */
    public function forMonth(User $user, string $month): Collection
    {
        return $this->repository->forUserInMonth($user, $this->parseMonth($month));
    }

    /**
     * Month total and per-category totals, amounts as "0.00" strings.
     *
     * @param  string  $month  "YYYY-MM"
     * @return array{month: string, total: string, by_category: array<int, array{category: string, total: string, count: int}>}
     */
    public function monthSummary(User $user, string $month): array
    {
        $byCategory = $this->repository->totalsByCategory($user, $this->parseMonth($month))
            ->map(fn (object $row) => [
                'category' => $row->category,
                'total' => $this->money($row->total),
                'count' => (int) $row->count,
            ])
            ->values();

        return [
            'month' => $month,
            'total' => $this->money($byCategory->sum(fn (array $row) => (float) $row['total'])),
            'by_category' => $byCategory->all(),
        ];
    }

    public function create(User $user, array $data): Expense
    {
        return $this->repository->create($user, $data);
    }

    public function update(Expense $expense, array $data): Expense
    {
        return $this->repository->update($expense, $data);
    }

    public function delete(Expense $expense): void
    {
        $this->repository->delete($expense);
    }

    private function parseMonth(string $month): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $month);
    }

    private function money(float|int|string|null $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
