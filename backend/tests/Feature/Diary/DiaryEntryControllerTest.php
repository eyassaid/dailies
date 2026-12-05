<?php

namespace Tests\Feature\Diary;

use App\Models\DiaryEntry;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class DiaryEntryControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_access_entries(): void
    {
        $this->getJson('/api/diary-entries')->assertUnauthorized();
        $this->postJson('/api/diary-entries', [])->assertUnauthorized();
    }

    public function test_user_lists_only_own_entries_newest_first(): void
    {
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Older', 'entry_date' => '2026-11-01']);
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Newer', 'entry_date' => '2026-12-01']);
        DiaryEntry::factory()->create(['title' => 'Not mine']);
        Passport::actingAs($this->user);

        $this->getJson('/api/diary-entries')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Newer')
            ->assertJsonPath('data.1.title', 'Older')
            ->assertJsonStructure([
                'data' => [['id', 'title', 'body', 'entry_date', 'tags', 'created_at', 'updated_at']],
                'meta' => ['current_page', 'last_page', 'total'],
                'links',
            ]);
    }

    public function test_user_can_search_entries_by_title_or_body(): void
    {
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Groceries', 'body' => 'milk and eggs']);
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Meeting', 'body' => 'discussed the budget']);
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Random', 'body' => 'nothing here']);
        Passport::actingAs($this->user);

        $this->getJson('/api/diary-entries?search=budget')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Meeting');

        $this->getJson('/api/diary-entries?search=Grocer')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Groceries');
    }

    public function test_tag_filter_requires_all_selected_tags(): void
    {
        $work = Tag::factory()->for($this->user)->create(['name' => 'work']);
        $urgent = Tag::factory()->for($this->user)->create(['name' => 'urgent']);

        $both = DiaryEntry::factory()->for($this->user)->create(['title' => 'Both']);
        $both->tags()->attach([$work->id, $urgent->id]);
        $onlyWork = DiaryEntry::factory()->for($this->user)->create(['title' => 'Only work']);
        $onlyWork->tags()->attach($work);
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Untagged']);
        Passport::actingAs($this->user);

        $this->getJson("/api/diary-entries?tags[]={$work->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/diary-entries?tags[]={$work->id}&tags[]={$urgent->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Both');
    }

    public function test_user_can_filter_entries_by_date_range(): void
    {
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Nov', 'entry_date' => '2026-11-15']);
        DiaryEntry::factory()->for($this->user)->create(['title' => 'Dec', 'entry_date' => '2026-12-02']);
        Passport::actingAs($this->user);

        $this->getJson('/api/diary-entries?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Dec');
    }

    public function test_index_rejects_invalid_date_range(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/diary-entries?from=2026-12-10&to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to']);
    }

    public function test_user_can_create_entry_with_new_and_existing_tags(): void
    {
        $existing = Tag::factory()->for($this->user)->create(['name' => 'work']);
        Passport::actingAs($this->user);

        $response = $this->postJson('/api/diary-entries', [
            'title' => 'Sprint planning',
            'body' => 'Plan the next sprint.',
            'entry_date' => '2026-12-04',
            'tags' => ['Work', 'planning', ' planning '],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Sprint planning')
            ->assertJsonPath('data.entry_date', '2026-12-04')
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonPath('data.tags.0.name', 'planning')
            ->assertJsonPath('data.tags.1.name', 'work');

        $this->assertSame(2, $this->user->tags()->count());
        $this->assertDatabaseHas('diary_entry_tag', ['diary_entry_id' => $response->json('data.id'), 'tag_id' => $existing->id]);
    }

    public function test_create_entry_validates_input(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/diary-entries', ['tags' => 'not-an-array'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'body', 'entry_date', 'tags']);
    }

    public function test_user_can_view_own_entry(): void
    {
        $entry = DiaryEntry::factory()->for($this->user)->create();
        Passport::actingAs($this->user);

        $this->getJson("/api/diary-entries/{$entry->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $entry->id);
    }

    public function test_user_cannot_view_other_users_entry(): void
    {
        $entry = DiaryEntry::factory()->create();
        Passport::actingAs($this->user);

        $this->getJson("/api/diary-entries/{$entry->id}")->assertForbidden();
    }

    public function test_viewing_missing_entry_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/diary-entries/999')->assertNotFound();
    }

    public function test_user_can_update_entry_and_replace_tags(): void
    {
        $entry = DiaryEntry::factory()->for($this->user)->create(['title' => 'Old']);
        $entry->tags()->attach(Tag::factory()->for($this->user)->create(['name' => 'old-tag']));
        Passport::actingAs($this->user);

        $this->putJson("/api/diary-entries/{$entry->id}", ['title' => 'New', 'tags' => ['fresh']])
            ->assertOk()
            ->assertJsonPath('data.title', 'New')
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath('data.tags.0.name', 'fresh');
    }

    public function test_updating_without_tags_keeps_existing_tags(): void
    {
        $entry = DiaryEntry::factory()->for($this->user)->create();
        $entry->tags()->attach(Tag::factory()->for($this->user)->create(['name' => 'keep']));
        Passport::actingAs($this->user);

        $this->putJson("/api/diary-entries/{$entry->id}", ['title' => 'Changed'])
            ->assertOk()
            ->assertJsonPath('data.tags.0.name', 'keep');
    }

    public function test_empty_tags_array_removes_all_tags(): void
    {
        $entry = DiaryEntry::factory()->for($this->user)->create();
        $entry->tags()->attach(Tag::factory()->for($this->user)->create());
        Passport::actingAs($this->user);

        $this->putJson("/api/diary-entries/{$entry->id}", ['tags' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.tags');
    }

    public function test_user_cannot_update_other_users_entry(): void
    {
        $entry = DiaryEntry::factory()->create();
        Passport::actingAs($this->user);

        $this->putJson("/api/diary-entries/{$entry->id}", ['title' => 'Hijack'])->assertForbidden();
    }

    public function test_user_can_delete_own_entry(): void
    {
        $entry = DiaryEntry::factory()->for($this->user)->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/diary-entries/{$entry->id}")->assertNoContent();
        $this->assertModelMissing($entry);
    }

    public function test_user_cannot_delete_other_users_entry(): void
    {
        $entry = DiaryEntry::factory()->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/diary-entries/{$entry->id}")->assertForbidden();
        $this->assertModelExists($entry);
    }
}
