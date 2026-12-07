<?php

namespace Tests\Unit\Learning;

use App\Enums\TagType;
use App\Models\Learning;
use App\Models\User;
use App\Repositories\Contracts\LearningRepositoryInterface;
use App\Services\Learning\LearningService;
use App\Services\Tag\TagService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class LearningServiceTest extends TestCase
{
    public function test_create_maps_category_and_syncs_resolved_tags(): void
    {
        $user = new User;
        $learning = new Learning;

        $learnings = Mockery::mock(LearningRepositoryInterface::class);
        $learnings->shouldReceive('create')
            ->once()
            ->with($user, ['title' => 'T', 'body' => 'B', 'learned_on' => '2026-12-07', 'learning_category_id' => 4])
            ->andReturn($learning);
        $learnings->shouldReceive('syncTags')->once()->with($learning, [7])->andReturn($learning);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($user, TagType::Learning, ['a'])->andReturn([7]);

        $result = (new LearningService($learnings, $tags))->create($user, [
            'title' => 'T', 'body' => 'B', 'learned_on' => '2026-12-07', 'category_id' => 4, 'tags' => ['a'],
        ]);

        $this->assertSame($learning, $result);
    }

    public function test_update_without_tags_key_does_not_touch_tags(): void
    {
        $learning = new Learning;

        $learnings = Mockery::mock(LearningRepositoryInterface::class);
        $learnings->shouldReceive('update')->once()->with($learning, ['learning_category_id' => null])->andReturn($learning);
        $learnings->shouldNotReceive('syncTags');

        $tags = Mockery::mock(TagService::class);
        $tags->shouldNotReceive('resolveIds');

        $this->assertSame($learning, (new LearningService($learnings, $tags))->update($learning, ['category_id' => null]));
    }

    public function test_update_with_tags_resolves_them_for_the_owner(): void
    {
        $owner = new User;
        $learning = (new Learning)->setRelation('user', $owner);

        $learnings = Mockery::mock(LearningRepositoryInterface::class);
        $learnings->shouldReceive('update')->once()->with($learning, [])->andReturn($learning);
        $learnings->shouldReceive('syncTags')->once()->with($learning, [])->andReturn($learning);

        $tags = Mockery::mock(TagService::class);
        $tags->shouldReceive('resolveIds')->once()->with($owner, TagType::Learning, [])->andReturn([]);

        $this->assertSame($learning, (new LearningService($learnings, $tags))->update($learning, ['tags' => null]));
    }

    public function test_paginate_passes_per_page_separately_from_filters(): void
    {
        $user = new User;
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $learnings = Mockery::mock(LearningRepositoryInterface::class);
        $learnings->shouldReceive('paginateForUser')->once()->with($user, ['category' => 'none'], 5)->andReturn($paginator);

        $result = (new LearningService($learnings, Mockery::mock(TagService::class)))
            ->paginate($user, ['category' => 'none', 'per_page' => '5']);

        $this->assertSame($paginator, $result);
    }
}
