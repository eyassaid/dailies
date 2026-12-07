<?php

namespace Tests\Feature\Learning;

use App\Models\Learning;
use App\Models\LearningCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class LearningCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_access_categories(): void
    {
        $this->getJson('/api/learning-categories')->assertUnauthorized();
    }

    public function test_user_lists_own_categories_with_counts(): void
    {
        $code = LearningCategory::factory()->for($this->user)->create(['name' => 'Code']);
        LearningCategory::factory()->for($this->user)->create(['name' => 'Books']);
        LearningCategory::factory()->create(['name' => 'Not mine']);
        Learning::factory()->for($this->user)->create(['learning_category_id' => $code->id]);
        Passport::actingAs($this->user);

        $this->getJson('/api/learning-categories')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Books')
            ->assertJsonPath('data.0.learnings_count', 0)
            ->assertJsonPath('data.1.name', 'Code')
            ->assertJsonPath('data.1.learnings_count', 1);
    }

    public function test_user_can_create_category(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/learning-categories', ['name' => '  Machine   learning '])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Machine learning')
            ->assertJsonPath('data.learnings_count', 0);
    }

    public function test_category_names_are_unique_per_user(): void
    {
        LearningCategory::factory()->for($this->user)->create(['name' => 'Code']);
        LearningCategory::factory()->create(['name' => 'Books']);
        Passport::actingAs($this->user);

        $this->postJson('/api/learning-categories', ['name' => 'Code'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
        $this->postJson('/api/learning-categories', ['name' => 'Books'])->assertCreated();
    }

    public function test_user_can_rename_category(): void
    {
        $category = LearningCategory::factory()->for($this->user)->create(['name' => 'Old']);
        Passport::actingAs($this->user);

        $this->putJson("/api/learning-categories/{$category->id}", ['name' => 'New'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New');
    }

    public function test_user_cannot_change_other_users_category(): void
    {
        $category = LearningCategory::factory()->create();
        Passport::actingAs($this->user);

        $this->putJson("/api/learning-categories/{$category->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/learning-categories/{$category->id}")->assertForbidden();
    }

    public function test_deleting_category_keeps_its_learnings_uncategorized(): void
    {
        $category = LearningCategory::factory()->for($this->user)->create();
        $learning = Learning::factory()->for($this->user)->create(['learning_category_id' => $category->id]);
        Passport::actingAs($this->user);

        $this->deleteJson("/api/learning-categories/{$category->id}")->assertNoContent();

        $this->assertModelMissing($category);
        $this->assertNull($learning->fresh()->learning_category_id);
    }

    public function test_missing_category_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->deleteJson('/api/learning-categories/999')->assertNotFound();
    }
}
