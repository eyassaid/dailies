<?php

namespace Tests\Unit\Tag;

use App\Enums\TagType;
use App\Models\Tag;
use App\Models\User;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Services\Tag\TagService;
use Mockery;
use Tests\TestCase;

class TagServiceTest extends TestCase
{
    private function tag(int $id, string $name): Tag
    {
        $tag = new Tag(['name' => $name]);
        $tag->id = $id;

        return $tag;
    }

    public function test_resolve_ids_normalizes_and_dedupes_names(): void
    {
        $user = new User;
        $repository = Mockery::mock(TagRepositoryInterface::class);
        $repository->shouldReceive('firstOrCreateManyForUser')
            ->once()
            ->with($user, TagType::Learning, ['work', 'side project'])
            ->andReturn(collect([$this->tag(1, 'work'), $this->tag(2, 'side project')]));

        $ids = (new TagService($repository))->resolveIds($user, TagType::Learning, ['Work', ' work ', 'Side   Project', '   ']);

        $this->assertSame([1, 2], $ids);
    }

    public function test_resolve_ids_skips_repository_when_no_names(): void
    {
        $repository = Mockery::mock(TagRepositoryInterface::class);
        $repository->shouldNotReceive('firstOrCreateManyForUser');

        $this->assertSame([], (new TagService($repository))->resolveIds(new User, TagType::Diary, ['', '  ']));
    }

    public function test_create_stores_normalized_name(): void
    {
        $user = new User;
        $repository = Mockery::mock(TagRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with($user, ['type' => TagType::Diary, 'name' => 'big ideas'])
            ->andReturn(new Tag(['name' => 'big ideas']));

        $tag = (new TagService($repository))->create($user, ['name' => '  Big   IDEAS ']);

        $this->assertSame('big ideas', $tag->name);
        $this->assertSame(0, $tag->diary_entries_count);
        $this->assertNull($tag->learnings_count);
    }

    public function test_create_learning_tag_counts_learnings(): void
    {
        $user = new User;
        $repository = Mockery::mock(TagRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with($user, ['type' => TagType::Learning, 'name' => 'php'])
            ->andReturn(new Tag(['name' => 'php', 'type' => TagType::Learning]));

        $tag = (new TagService($repository))->create($user, ['name' => 'PHP', 'type' => 'learning']);

        $this->assertSame(0, $tag->learnings_count);
        $this->assertNull($tag->diary_entries_count);
    }
}
