<?php

namespace App\Http\Controllers\Api\Tag;

use App\Enums\TagType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\IndexTagRequest;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Http\Resources\Tag\TagResource;
use App\Models\Tag;
use App\Services\Tag\TagService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TagController extends Controller
{
    public function __construct(private readonly TagService $tags) {}

    public function index(IndexTagRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Tag::class);

        $type = $request->enum('type', TagType::class) ?? TagType::Diary;

        return TagResource::collection($this->tags->list($request->user(), $type, $request->validated('search')));
    }

    public function store(StoreTagRequest $request): TagResource
    {
        $this->authorize('create', Tag::class);

        return new TagResource($this->tags->create($request->user(), $request->validated()));
    }

    public function update(UpdateTagRequest $request, Tag $tag): TagResource
    {
        $this->authorize('update', $tag);

        return new TagResource($this->tags->update($tag, $request->validated()));
    }

    public function destroy(Tag $tag): Response
    {
        $this->authorize('delete', $tag);

        $this->tags->delete($tag);

        return response()->noContent();
    }
}
