<?php

namespace Tests\Unit\Diary;

use App\Enums\TagType;
use App\Models\DiaryEntry;
use App\Models\User;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use App\Services\Diary\DiaryEntryService;
use App\Services\Tag\TagService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class DiaryEntryServiceTest extends TestCase
{
    public function test_create_strips_tags_from_entry_data_and_syncs_resolved_ids(): void
    {
        $user = new User;
        $entry = new DiaryEntry(['title' => 'T']);

        $entries = Mockery::mock(DiaryEntryRepositoryInterface::class);
        $entries->shouldReceive('create')
            ->once()
            ->with($user, ['title' => 'T', 'body' => 'B', 'entry_date' => '2026-12-04'])
            ->andReturn($entry);
        $entries->shouldReceive('syncTags')->once()->with($entry, [7, 8])->andReturn($entry);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($user, TagType::Diary, ['a', 'b'])->andReturn([7, 8]);

        $result = (new DiaryEntryService($entries, $tags))->create($user, [
            'title' => 'T', 'body' => 'B', 'entry_date' => '2026-12-04', 'tags' => ['a', 'b'],
        ]);

        $this->assertSame($entry, $result);
    }

    public function test_create_without_tags_syncs_empty_list(): void
    {
        $user = new User;
        $entry = new DiaryEntry;

        $entries = Mockery::mock(DiaryEntryRepositoryInterface::class);
        $entries->shouldReceive('create')->once()->andReturn($entry);
        $entries->shouldReceive('syncTags')->once()->with($entry, [])->andReturn($entry);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($user, TagType::Diary, [])->andReturn([]);

        $result = (new DiaryEntryService($entries, $tags))->create($user, ['title' => 'T', 'body' => 'B', 'entry_date' => '2026-12-04']);

        $this->assertSame($entry, $result);
    }

    public function test_update_without_tags_key_does_not_touch_tags(): void
    {
        $entry = new DiaryEntry;

        $entries = Mockery::mock(DiaryEntryRepositoryInterface::class);
        $entries->shouldReceive('update')->once()->with($entry, ['title' => 'New'])->andReturn($entry);
        $entries->shouldNotReceive('syncTags');

        $tags = Mockery::mock(TagService::class);
        $tags->shouldNotReceive('resolveIds');

        $this->assertSame($entry, (new DiaryEntryService($entries, $tags))->update($entry, ['title' => 'New']));
    }

    public function test_update_with_tags_syncs_them_for_the_entries_owner(): void
    {
        $owner = new User;
        $entry = (new DiaryEntry)->setRelation('user', $owner);

        $entries = Mockery::mock(DiaryEntryRepositoryInterface::class);
        $entries->shouldReceive('update')->once()->with($entry, [])->andReturn($entry);
        $entries->shouldReceive('syncTags')->once()->with($entry, [3])->andReturn($entry);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($owner, TagType::Diary, ['x'])->andReturn([3]);

        $this->assertSame($entry, (new DiaryEntryService($entries, $tags))->update($entry, ['tags' => ['x']]));
    }

    public function test_paginate_passes_per_page_separately_from_filters(): void
    {
        $user = new User;
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $entries = Mockery::mock(DiaryEntryRepositoryInterface::class);
        $entries->shouldReceive('paginateForUser')
            ->once()
            ->with($user, ['search' => 'x'], 5)
            ->andReturn($paginator);

        $result = (new DiaryEntryService($entries, Mockery::mock(TagService::class)))
            ->paginate($user, ['search' => 'x', 'per_page' => '5']);

        $this->assertSame($paginator, $result);
    }
}
