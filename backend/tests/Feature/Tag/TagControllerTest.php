<?php

namespace Tests\Feature\Tag;

use App\Models\DiaryEntry;
use App\Models\Learning;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_list_tags(): void
    {
        $this->getJson('/api/tags')->assertUnauthorized();
    }

    public function test_user_lists_only_own_tags_with_entry_counts(): void
    {
        $tag = Tag::factory()->for($this->user)->create(['name' => 'work']);
        DiaryEntry::factory()->for($this->user)->create()->tags()->attach($tag);
        Tag::factory()->for($this->user)->learning()->create(['name' => 'php']);
        Tag::factory()->create(['name' => 'someone-else']);
        Passport::actingAs($this->user);

        $this->getJson('/api/tags')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'work')
            ->assertJsonPath('data.0.type', 'diary')
            ->assertJsonPath('data.0.diary_entries_count', 1);
    }

    public function test_learning_tags_are_listed_separately(): void
    {
        Tag::factory()->for($this->user)->create(['name' => 'work']);
        $php = Tag::factory()->for($this->user)->learning()->create(['name' => 'php']);
        Learning::factory()->for($this->user)->count(2)->create()->each(fn ($l) => $l->tags()->attach($php));
        Passport::actingAs($this->user);

        $this->getJson('/api/tags?type=learning')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'php')
            ->assertJsonPath('data.0.type', 'learning')
            ->assertJsonPath('data.0.learnings_count', 2)
            ->assertJsonMissingPath('data.0.diary_entries_count');
    }

    public function test_index_rejects_unknown_type(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/tags?type=bills')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }

    public function test_user_can_create_learning_tag_with_a_diary_tag_name(): void
    {
        Tag::factory()->for($this->user)->create(['name' => 'work']);
        Passport::actingAs($this->user);

        $this->postJson('/api/tags', ['name' => 'Work', 'type' => 'learning'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'learning')
            ->assertJsonPath('data.learnings_count', 0);

        $this->postJson('/api/tags', ['name' => 'work', 'type' => 'learning'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_renaming_only_clashes_within_the_same_type(): void
    {
        Tag::factory()->for($this->user)->create(['name' => 'taken']);
        $tag = Tag::factory()->for($this->user)->learning()->create(['name' => 'old']);
        Passport::actingAs($this->user);

        $this->putJson("/api/tags/{$tag->id}", ['name' => 'taken'])
            ->assertOk()
            ->assertJsonPath('data.type', 'learning');
    }

    public function test_user_can_search_tags(): void
    {
        Tag::factory()->for($this->user)->create(['name' => 'travel']);
        Tag::factory()->for($this->user)->create(['name' => 'work']);
        Passport::actingAs($this->user);

        $this->getJson('/api/tags?search=TRA')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'travel');
    }

    public function test_user_can_create_tag_and_name_is_normalized(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/tags', ['name' => '  Side   Project '])
            ->assertCreated()
            ->assertJsonPath('data.name', 'side project')
            ->assertJsonPath('data.type', 'diary')
            ->assertJsonPath('data.diary_entries_count', 0);

        $this->assertDatabaseHas('tags', ['user_id' => $this->user->id, 'name' => 'side project']);
    }

    public function test_tag_names_are_unique_per_user(): void
    {
        Tag::factory()->for($this->user)->create(['name' => 'work']);
        Passport::actingAs($this->user);

        $this->postJson('/api/tags', ['name' => 'WORK'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_different_users_can_have_same_tag_name(): void
    {
        Tag::factory()->create(['name' => 'work']);
        Passport::actingAs($this->user);

        $this->postJson('/api/tags', ['name' => 'work'])->assertCreated();
    }

    public function test_create_tag_requires_name(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/tags', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_user_can_rename_own_tag(): void
    {
        $tag = Tag::factory()->for($this->user)->create(['name' => 'old']);
        Passport::actingAs($this->user);

        $this->putJson("/api/tags/{$tag->id}", ['name' => 'New'])
            ->assertOk()
            ->assertJsonPath('data.name', 'new');
    }

    public function test_user_cannot_rename_other_users_tag(): void
    {
        $tag = Tag::factory()->create();
        Passport::actingAs($this->user);

        $this->putJson("/api/tags/{$tag->id}", ['name' => 'mine'])->assertForbidden();
    }

    public function test_deleting_tag_detaches_it_from_entries(): void
    {
        $tag = Tag::factory()->for($this->user)->create();
        $entry = DiaryEntry::factory()->for($this->user)->create();
        $entry->tags()->attach($tag);
        Passport::actingAs($this->user);

        $this->deleteJson("/api/tags/{$tag->id}")->assertNoContent();

        $this->assertModelMissing($tag);
        $this->assertModelExists($entry);
        $this->assertDatabaseMissing('diary_entry_tag', ['tag_id' => $tag->id]);
    }

    public function test_user_cannot_delete_other_users_tag(): void
    {
        $tag = Tag::factory()->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/tags/{$tag->id}")->assertForbidden();
        $this->assertModelExists($tag);
    }

    public function test_deleting_missing_tag_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->deleteJson('/api/tags/999')->assertNotFound();
    }
}
