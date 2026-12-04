<?php

namespace App\Http\Controllers\Api\Summary;

use App\Http\Controllers\Controller;
use App\Http\Requests\Summary\ShowSummaryRequest;
use App\Http\Resources\Summary\SummaryResource;
use App\Models\Goal;
use App\Models\Task;
use App\Services\Summary\SummaryService;

class SummaryController extends Controller
{
    public function __construct(private readonly SummaryService $summary) {}

    public function show(ShowSummaryRequest $request): SummaryResource
    {
        // The summary reads the user's own goals and tasks
        $this->authorize('viewAny', Goal::class);
        $this->authorize('viewAny', Task::class);

        return new SummaryResource($this->summary->build(
            $request->user(),
            $request->validated('range') ?? 'week',
            $request->validated('tz'),
        ));
    }
}
