<?php

namespace App\Http\Controllers\Api\Diary;

use App\Http\Controllers\Controller;
use App\Http\Requests\Diary\IndexDiaryEntryRequest;
use App\Http\Requests\Diary\StoreDiaryEntryRequest;
use App\Http\Requests\Diary\UpdateDiaryEntryRequest;
use App\Http\Resources\Diary\DiaryEntryResource;
use App\Models\DiaryEntry;
use App\Services\Diary\DiaryEntryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DiaryEntryController extends Controller
{
    public function __construct(private readonly DiaryEntryService $entries) {}

    public function index(IndexDiaryEntryRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DiaryEntry::class);

        return DiaryEntryResource::collection($this->entries->paginate($request->user(), $request->validated()));
    }

    public function store(StoreDiaryEntryRequest $request): DiaryEntryResource
    {
        $this->authorize('create', DiaryEntry::class);

        return new DiaryEntryResource($this->entries->create($request->user(), $request->validated()));
    }

    public function show(DiaryEntry $entry): DiaryEntryResource
    {
        $this->authorize('view', $entry);

        return new DiaryEntryResource($entry->load('tags'));
    }

    public function update(UpdateDiaryEntryRequest $request, DiaryEntry $entry): DiaryEntryResource
    {
        $this->authorize('update', $entry);

        return new DiaryEntryResource($this->entries->update($entry, $request->validated()));
    }

    public function destroy(DiaryEntry $entry): Response
    {
        $this->authorize('delete', $entry);

        $this->entries->delete($entry);

        return response()->noContent();
    }
}
