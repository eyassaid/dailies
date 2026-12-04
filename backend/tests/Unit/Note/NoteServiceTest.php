<?php

namespace Tests\Unit\Note;

use App\Models\Note;
use App\Models\User;
use App\Repositories\Contracts\NoteRepositoryInterface;
use App\Services\Note\NoteService;
use App\Services\Tag\TagService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class NoteServiceTest extends TestCase
{
    public function test_create_strips_tags_from_note_data_and_syncs_resolved_ids(): void
    {
        $user = new User;
        $note = new Note(['title' => 'T']);

        $notes = Mockery::mock(NoteRepositoryInterface::class);
        $notes->shouldReceive('create')
            ->once()
            ->with($user, ['title' => 'T', 'body' => 'B', 'note_date' => '2026-12-04'])
            ->andReturn($note);
        $notes->shouldReceive('syncTags')->once()->with($note, [7, 8])->andReturn($note);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($user, ['a', 'b'])->andReturn([7, 8]);

        $result = (new NoteService($notes, $tags))->create($user, [
            'title' => 'T', 'body' => 'B', 'note_date' => '2026-12-04', 'tags' => ['a', 'b'],
        ]);

        $this->assertSame($note, $result);
    }

    public function test_create_without_tags_syncs_empty_list(): void
    {
        $user = new User;
        $note = new Note;

        $notes = Mockery::mock(NoteRepositoryInterface::class);
        $notes->shouldReceive('create')->once()->andReturn($note);
        $notes->shouldReceive('syncTags')->once()->with($note, [])->andReturn($note);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($user, [])->andReturn([]);

        $result = (new NoteService($notes, $tags))->create($user, ['title' => 'T', 'body' => 'B', 'note_date' => '2026-12-04']);

        $this->assertSame($note, $result);
    }

    public function test_update_without_tags_key_does_not_touch_tags(): void
    {
        $note = new Note;

        $notes = Mockery::mock(NoteRepositoryInterface::class);
        $notes->shouldReceive('update')->once()->with($note, ['title' => 'New'])->andReturn($note);
        $notes->shouldNotReceive('syncTags');

        $tags = Mockery::mock(TagService::class);
        $tags->shouldNotReceive('resolveIds');

        $this->assertSame($note, (new NoteService($notes, $tags))->update($note, ['title' => 'New']));
    }

    public function test_update_with_tags_syncs_them_for_the_notes_owner(): void
    {
        $owner = new User;
        $note = (new Note)->setRelation('user', $owner);

        $notes = Mockery::mock(NoteRepositoryInterface::class);
        $notes->shouldReceive('update')->once()->with($note, [])->andReturn($note);
        $notes->shouldReceive('syncTags')->once()->with($note, [3])->andReturn($note);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($owner, ['x'])->andReturn([3]);

        $this->assertSame($note, (new NoteService($notes, $tags))->update($note, ['tags' => ['x']]));
    }

    public function test_paginate_passes_per_page_separately_from_filters(): void
    {
        $user = new User;
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $notes = Mockery::mock(NoteRepositoryInterface::class);
        $notes->shouldReceive('paginateForUser')
            ->once()
            ->with($user, ['search' => 'x'], 5)
            ->andReturn($paginator);

        $result = (new NoteService($notes, Mockery::mock(TagService::class)))
            ->paginate($user, ['search' => 'x', 'per_page' => '5']);

        $this->assertSame($paginator, $result);
    }
}
