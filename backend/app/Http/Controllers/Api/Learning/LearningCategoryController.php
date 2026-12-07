<?php

namespace App\Http\Controllers\Api\Learning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\StoreLearningCategoryRequest;
use App\Http\Requests\Learning\UpdateLearningCategoryRequest;
use App\Http\Resources\Learning\LearningCategoryResource;
use App\Models\LearningCategory;
use App\Services\Learning\LearningCategoryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LearningCategoryController extends Controller
{
    public function __construct(private readonly LearningCategoryService $categories) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', LearningCategory::class);

        return LearningCategoryResource::collection($this->categories->list($request->user()));
    }

    public function store(StoreLearningCategoryRequest $request): LearningCategoryResource
    {
        $this->authorize('create', LearningCategory::class);

        return new LearningCategoryResource($this->categories->create($request->user(), $request->validated()));
    }

    public function update(UpdateLearningCategoryRequest $request, LearningCategory $category): LearningCategoryResource
    {
        $this->authorize('update', $category);

        return new LearningCategoryResource($this->categories->update($category, $request->validated()));
    }

    public function destroy(LearningCategory $category): Response
    {
        $this->authorize('delete', $category);

        $this->categories->delete($category);

        return response()->noContent();
    }
}
