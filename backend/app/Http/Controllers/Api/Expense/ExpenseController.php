<?php

namespace App\Http\Controllers\Api\Expense;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\IndexExpenseRequest;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Http\Resources\Expense\ExpenseResource;
use App\Models\Expense;
use App\Services\Expense\ExpenseService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    /**
     * One month of expenses, with the month total and per-category totals in `summary`.
     */
    public function index(IndexExpenseRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Expense::class);

        $month = $request->validated('month');

        return ExpenseResource::collection($this->expenses->forMonth($request->user(), $month))
            ->additional(['summary' => $this->expenses->monthSummary($request->user(), $month)]);
    }

    public function store(StoreExpenseRequest $request): ExpenseResource
    {
        $this->authorize('create', Expense::class);

        return new ExpenseResource($this->expenses->create($request->user(), $request->validated()));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): ExpenseResource
    {
        $this->authorize('update', $expense);

        return new ExpenseResource($this->expenses->update($expense, $request->validated()));
    }

    public function destroy(Expense $expense): Response
    {
        $this->authorize('delete', $expense);

        $this->expenses->delete($expense);

        return response()->noContent();
    }
}
