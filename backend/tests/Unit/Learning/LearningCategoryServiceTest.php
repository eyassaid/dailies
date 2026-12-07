<?php

namespace Tests\Unit\Learning;

use App\Models\LearningCategory;
use App\Models\User;
use App\Repositories\Contracts\LearningCategoryRepositoryInterface;
use App\Services\Learning\LearningCategoryService;
use Mockery;
use Tests\TestCase;

class LearningCategoryServiceTest extends TestCase
{
    public function test_create_normalizes_name_and_starts_with_zero_learnings(): void
    {
        $user = new User;

        $repository = Mockery::mock(LearningCategoryRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with($user, ['name' => 'Deep work'])
            ->andReturn(new LearningCategory(['name' => 'Deep work']));

        $category = (new LearningCategoryService($repository))->create($user, ['name' => ' Deep   work ']);

        $this->assertSame(0, $category->learnings_count);
    }

    public function test_update_normalizes_name(): void
    {
        $category = new LearningCategory;

        $repository = Mockery::mock(LearningCategoryRepositoryInterface::class);
        $repository->shouldReceive('update')->once()->with($category, ['name' => 'A b'])->andReturn($category);

        $this->assertSame($category, (new LearningCategoryService($repository))->update($category, ['name' => 'A   b']));
    }
}
