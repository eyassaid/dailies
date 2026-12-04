<?php

namespace App\Http\Controllers\Api\Note;

use App\Http\Controllers\Controller;
use App\Http\Requests\Note\IndexNoteRequest;
use App\Http\Requests\Note\StoreNoteRequest;
use App\Http\Requests\Note\UpdateNoteRequest;
use App\Http\Resources\Note\NoteResource;
use App\Models\Note;
use App\Services\Note\NoteService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class NoteController extends Controller
{
    public function __construct(private readonly NoteService $notes) {}

    public function index(IndexNoteRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Note::class);

        return NoteResource::collection($this->notes->paginate($request->user(), $request->validated()));
    }

    public function store(StoreNoteRequest $request): NoteResource
    {
        $this->authorize('create', Note::class);

        return new NoteResource($this->notes->create($request->user(), $request->validated()));
    }

    public function show(Note $note): NoteResource
    {
        $this->authorize('view', $note);

        return new NoteResource($note->load('tags'));
    }

    public function update(UpdateNoteRequest $request, Note $note): NoteResource
    {
        $this->authorize('update', $note);

        return new NoteResource($this->notes->update($note, $request->validated()));
    }

    public function destroy(Note $note): Response
    {
        $this->authorize('delete', $note);

        $this->notes->delete($note);

        return response()->noContent();
    }
}
