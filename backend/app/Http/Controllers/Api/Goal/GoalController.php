<?php

namespace App\Http\Controllers\Api\Goal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Goal\IndexGoalRequest;
use App\Http\Requests\Goal\StoreGoalRequest;
use App\Http\Requests\Goal\UpdateGoalProgressRequest;
use App\Http\Requests\Goal\UpdateGoalRequest;
use App\Http\Resources\Goal\GoalResource;
use App\Models\Goal;
use App\Services\Goal\GoalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class GoalController extends Controller
{
    public function __construct(private readonly GoalService $goals) {}

    public function index(IndexGoalRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Goal::class);

        return GoalResource::collection($this->goals->list($request->user(), $request->validated()));
    }

    public function store(StoreGoalRequest $request): GoalResource
    {
        $this->authorize('create', Goal::class);

        return new GoalResource($this->goals->create($request->user(), $request->validated()));
    }

    public function show(Request $request, Goal $goal): GoalResource
    {
        $this->authorize('view', $goal);

        return new GoalResource($this->goals->withProgress($goal, $request->query('date')));
    }

    public function update(UpdateGoalRequest $request, Goal $goal): GoalResource
    {
        $this->authorize('update', $goal);

        return new GoalResource($this->goals->update($goal, $request->validated()));
    }

    public function destroy(Goal $goal): Response
    {
        $this->authorize('delete', $goal);

        $this->goals->delete($goal);

        return response()->noContent();
    }

    public function updateProgress(UpdateGoalProgressRequest $request, Goal $goal): GoalResource
    {
        $this->authorize('update', $goal);

        return new GoalResource($this->goals->recordProgress(
            $goal,
            (int) $request->validated('value'),
            $request->validated('date'),
        ));
    }
}
