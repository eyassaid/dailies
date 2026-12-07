<?php

namespace App\Http\Controllers\Api\Learning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\IndexLearningRequest;
use App\Http\Requests\Learning\StoreLearningRequest;
use App\Http\Requests\Learning\UpdateLearningRequest;
use App\Http\Resources\Learning\LearningResource;
use App\Models\Learning;
use App\Services\Learning\LearningService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LearningController extends Controller
{
    public function __construct(private readonly LearningService $learnings) {}

    public function index(IndexLearningRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Learning::class);

        return LearningResource::collection($this->learnings->paginate($request->user(), $request->validated()));
    }

    public function store(StoreLearningRequest $request): LearningResource
    {
        $this->authorize('create', Learning::class);

        return new LearningResource($this->learnings->create($request->user(), $request->validated()));
    }

    public function show(Learning $learning): LearningResource
    {
        $this->authorize('view', $learning);

        return new LearningResource($learning->load(['category', 'tags']));
    }

    public function update(UpdateLearningRequest $request, Learning $learning): LearningResource
    {
        $this->authorize('update', $learning);

        return new LearningResource($this->learnings->update($learning, $request->validated()));
    }

    public function destroy(Learning $learning): Response
    {
        $this->authorize('delete', $learning);

        $this->learnings->delete($learning);

        return response()->noContent();
    }
}
