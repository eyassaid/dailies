<?php

namespace Tests\Unit\Goal;

use App\Models\Goal;
use App\Models\GoalEntry;
use App\Models\User;
use App\Repositories\Cache\CachedGoalRepository;
use App\Repositories\Contracts\GoalRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class CachedGoalRepositoryTest extends TestCase
{
    private MockInterface $inner;

    private CachedGoalRepository $repository;

    private CarbonImmutable $since;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inner = Mockery::mock(GoalRepositoryInterface::class);
        // serializesValues: true behaves like Redis (values go through serialize/unserialize)
        $this->repository = new CachedGoalRepository($this->inner, new Repository(new ArrayStore(serializesValues: true)));
        $this->since = CarbonImmutable::parse('2026-11-28');
    }

    private function user(int $id): User
    {
        $user = new User;
        $user->id = $id;

        return $user;
    }

    private function goalOf(int $userId): Goal
    {
        $goal = new Goal;
        $goal->user_id = $userId;

        return $goal;
    }

    private function storedGoal(): Goal
    {
        $goal = (new Goal)->newFromBuilder([
            'id' => 7, 'user_id' => 1, 'title' => 'Water', 'frequency' => 'daily',
            'min_target' => 6, 'max_target' => 8, 'created_at' => '2026-12-01 08:00:00',
        ]);

        return $goal->setRelation('entries', GoalEntry::hydrate([
            ['id' => 1, 'goal_id' => 7, 'period_start' => '2026-12-04', 'value' => 5],
        ]));
    }

    public function test_repeated_reads_hit_the_cache_and_return_full_models(): void
    {
        $user = $this->user(1);
        $this->inner->shouldReceive('allForUser')->once()->andReturn(collect([$this->storedGoal()]));

        $this->repository->allForUser($user, ['frequency' => 'daily'], $this->since); // miss → stored
        $goals = $this->repository->allForUser($user, ['frequency' => 'daily'], $this->since); // hit

        $goal = $goals->first();
        $this->assertInstanceOf(Goal::class, $goal);
        $this->assertTrue($goal->exists);
        $this->assertSame('Water', $goal->title);
        $this->assertSame(\App\Enums\GoalFrequency::Daily, $goal->frequency);
        $this->assertSame(8, $goal->max_target);
        $this->assertSame('2026-12-04', $goal->entries->first()->period_start);
        $this->assertSame(5, $goal->entries->first()->value);
    }

    public function test_different_filters_and_dates_are_cached_separately(): void
    {
        $user = $this->user(1);
        $this->inner->shouldReceive('allForUser')->times(3)->andReturn(collect());

        $this->repository->allForUser($user, ['frequency' => 'daily'], $this->since);
        $this->repository->allForUser($user, ['frequency' => 'weekly'], $this->since);
        $this->repository->allForUser($user, ['frequency' => 'daily'], $this->since->addDay());
    }

    public function test_every_write_invalidates_the_users_lists(): void
    {
        $user = $this->user(1);
        $goal = $this->goalOf(1);

        $this->inner->shouldReceive('allForUser')->times(4)->andReturn(collect());
        $this->inner->shouldReceive('upsertEntry')->once();
        $this->inner->shouldReceive('update')->once()->andReturn($goal);
        $this->inner->shouldReceive('delete')->once();

        $this->repository->allForUser($user, [], $this->since);   // miss
        $this->repository->upsertEntry($goal, $this->since, 3);
        $this->repository->allForUser($user, [], $this->since);   // miss
        $this->repository->update($goal, ['title' => 'x']);
        $this->repository->allForUser($user, [], $this->since);   // miss
        $this->repository->delete($goal);
        $this->repository->allForUser($user, [], $this->since);   // miss
    }

    public function test_writes_do_not_invalidate_other_users(): void
    {
        $alice = $this->user(1);
        $bob = $this->user(2);

        $this->inner->shouldReceive('allForUser')->twice()->andReturn(collect()); // one miss each, then hits
        $this->inner->shouldReceive('upsertEntry')->once();

        $this->repository->allForUser($alice, [], $this->since);
        $this->repository->allForUser($bob, [], $this->since);
        $this->repository->upsertEntry($this->goalOf(1), $this->since, 1); // Alice writes

        $this->repository->allForUser($bob, [], $this->since); // still cached
    }
}
