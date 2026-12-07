<?php

namespace Tests\Feature\Learning;

use App\Models\Learning;
use App\Models\LearningCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class LearningControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_access_learnings(): void
    {
        $this->getJson('/api/learnings')->assertUnauthorized();
        $this->postJson('/api/learnings', [])->assertUnauthorized();
    }

    public function test_user_lists_only_own_learnings_newest_first(): void
    {
        Learning::factory()->for($this->user)->create(['title' => 'Older', 'learned_on' => '2026-11-01']);
        Learning::factory()->for($this->user)->create(['title' => 'Newer', 'learned_on' => '2026-12-01']);
        Learning::factory()->create(['title' => 'Not mine']);
        Passport::actingAs($this->user);

        $this->getJson('/api/learnings')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Newer')
            ->assertJsonPath('data.1.title', 'Older')
            ->assertJsonStructure([
                'data' => [['id', 'title', 'body', 'learned_on', 'category', 'tags', 'created_at', 'updated_at']],
                'meta' => ['current_page', 'last_page', 'total'],
                'links',
            ]);
    }

    public function test_user_can_search_learnings(): void
    {
        Learning::factory()->for($this->user)->create(['title' => 'Vue', 'body' => 'computed caches results']);
        Learning::factory()->for($this->user)->create(['title' => 'SQL', 'body' => 'indexes speed lookups']);
        Passport::actingAs($this->user);

        $this->getJson('/api/learnings?search=caches')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Vue');
    }

    public function test_user_can_filter_by_category_or_uncategorized(): void
    {
        $code = LearningCategory::factory()->for($this->user)->create(['name' => 'Code']);
        Learning::factory()->for($this->user)->create(['title' => 'In code', 'learning_category_id' => $code->id]);
        Learning::factory()->for($this->user)->create(['title' => 'Loose']);
        Passport::actingAs($this->user);

        $this->getJson("/api/learnings?category={$code->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'In code')
            ->assertJsonPath('data.0.category.name', 'Code');

        $this->getJson('/api/learnings?category=none')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Loose')
            ->assertJsonPath('data.0.category', null);
    }

    public function test_index_rejects_invalid_category_filter(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/learnings?category=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category']);
    }

    public function test_tag_filter_requires_all_selected_tags(): void
    {
        $php = Tag::factory()->for($this->user)->learning()->create(['name' => 'php']);
        $tips = Tag::factory()->for($this->user)->learning()->create(['name' => 'tips']);
        Learning::factory()->for($this->user)->create(['title' => 'Both'])->tags()->attach([$php->id, $tips->id]);
        Learning::factory()->for($this->user)->create(['title' => 'Only php'])->tags()->attach($php);
        Passport::actingAs($this->user);

        $this->getJson("/api/learnings?tags[]={$php->id}")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/learnings?tags[]={$php->id}&tags[]={$tips->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Both');
    }

    public function test_user_can_create_learning_with_category_and_tags(): void
    {
        $category = LearningCategory::factory()->for($this->user)->create(['name' => 'Laravel']);
        $existing = Tag::factory()->for($this->user)->learning()->create(['name' => 'php']);
        $diaryTag = Tag::factory()->for($this->user)->create(['name' => 'routing']);
        Passport::actingAs($this->user);

        $response = $this->postJson('/api/learnings', [
            'title' => 'Shallow routes',
            'body' => 'apiResource()->shallow() drops the parent from member routes.',
            'learned_on' => '2026-12-07',
            'category_id' => $category->id,
            'tags' => ['PHP', 'routing'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Shallow routes')
            ->assertJsonPath('data.learned_on', '2026-12-07')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonPath('data.tags.0.name', 'php')
            ->assertJsonPath('data.tags.1.name', 'routing');

        $this->assertDatabaseHas('learnings', ['id' => $response->json('data.id'), 'learning_category_id' => $category->id]);
        $this->assertDatabaseHas('learning_tag', ['learning_id' => $response->json('data.id'), 'tag_id' => $existing->id]);
        // A diary tag with the same name is not reused: a learning tag is created instead
        $this->assertDatabaseMissing('learning_tag', ['tag_id' => $diaryTag->id]);
        $this->assertDatabaseHas('tags', ['user_id' => $this->user->id, 'type' => 'learning', 'name' => 'routing']);
    }

    public function test_create_learning_validates_input(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/learnings', ['tags' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'body', 'learned_on', 'tags']);
    }

    public function test_cannot_use_another_users_category(): void
    {
        $foreign = LearningCategory::factory()->create();
        Passport::actingAs($this->user);

        $this->postJson('/api/learnings', [
            'title' => 'T', 'body' => 'B', 'learned_on' => '2026-12-07', 'category_id' => $foreign->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['category_id']);
    }

    public function test_user_can_view_own_learning(): void
    {
        $learning = Learning::factory()->for($this->user)->create();
        Passport::actingAs($this->user);

        $this->getJson("/api/learnings/{$learning->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $learning->id);
    }

    public function test_user_cannot_view_other_users_learning(): void
    {
        $learning = Learning::factory()->create();
        Passport::actingAs($this->user);

        $this->getJson("/api/learnings/{$learning->id}")->assertForbidden();
    }

    public function test_viewing_missing_learning_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/learnings/999')->assertNotFound();
    }

    public function test_user_can_update_learning_and_clear_category(): void
    {
        $category = LearningCategory::factory()->for($this->user)->create();
        $learning = Learning::factory()->for($this->user)->create(['learning_category_id' => $category->id]);
        $learning->tags()->attach(Tag::factory()->for($this->user)->learning()->create(['name' => 'keep']));
        Passport::actingAs($this->user);

        $this->putJson("/api/learnings/{$learning->id}", ['title' => 'New', 'category_id' => null])
            ->assertOk()
            ->assertJsonPath('data.title', 'New')
            ->assertJsonPath('data.category', null)
            ->assertJsonPath('data.tags.0.name', 'keep');
    }

    public function test_user_cannot_update_other_users_learning(): void
    {
        $learning = Learning::factory()->create();
        Passport::actingAs($this->user);

        $this->putJson("/api/learnings/{$learning->id}", ['title' => 'Hijack'])->assertForbidden();
    }

    public function test_user_can_delete_own_learning(): void
    {
        $learning = Learning::factory()->for($this->user)->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/learnings/{$learning->id}")->assertNoContent();
        $this->assertModelMissing($learning);
    }

    public function test_user_cannot_delete_other_users_learning(): void
    {
        $learning = Learning::factory()->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/learnings/{$learning->id}")->assertForbidden();
        $this->assertModelExists($learning);
    }
}
