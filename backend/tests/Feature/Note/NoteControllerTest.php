<?php

namespace Tests\Feature\Note;

use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class NoteControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_access_notes(): void
    {
        $this->getJson('/api/notes')->assertUnauthorized();
        $this->postJson('/api/notes', [])->assertUnauthorized();
    }

    public function test_user_lists_only_own_notes_newest_first(): void
    {
        Note::factory()->for($this->user)->create(['title' => 'Older', 'note_date' => '2026-11-01']);
        Note::factory()->for($this->user)->create(['title' => 'Newer', 'note_date' => '2026-12-01']);
        Note::factory()->create(['title' => 'Not mine']);
        Passport::actingAs($this->user);

        $this->getJson('/api/notes')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Newer')
            ->assertJsonPath('data.1.title', 'Older')
            ->assertJsonStructure([
                'data' => [['id', 'title', 'body', 'note_date', 'tags', 'created_at', 'updated_at']],
                'meta' => ['current_page', 'last_page', 'total'],
                'links',
            ]);
    }

    public function test_user_can_search_notes_by_title_or_body(): void
    {
        Note::factory()->for($this->user)->create(['title' => 'Groceries', 'body' => 'milk and eggs']);
        Note::factory()->for($this->user)->create(['title' => 'Meeting', 'body' => 'discussed the budget']);
        Note::factory()->for($this->user)->create(['title' => 'Random', 'body' => 'nothing here']);
        Passport::actingAs($this->user);

        $this->getJson('/api/notes?search=budget')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Meeting');

        $this->getJson('/api/notes?search=Grocer')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Groceries');
    }

    public function test_tag_filter_requires_all_selected_tags(): void
    {
        $work = Tag::factory()->for($this->user)->create(['name' => 'work']);
        $urgent = Tag::factory()->for($this->user)->create(['name' => 'urgent']);

        $both = Note::factory()->for($this->user)->create(['title' => 'Both']);
        $both->tags()->attach([$work->id, $urgent->id]);
        $onlyWork = Note::factory()->for($this->user)->create(['title' => 'Only work']);
        $onlyWork->tags()->attach($work);
        Note::factory()->for($this->user)->create(['title' => 'Untagged']);
        Passport::actingAs($this->user);

        $this->getJson("/api/notes?tags[]={$work->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/notes?tags[]={$work->id}&tags[]={$urgent->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Both');
    }

    public function test_user_can_filter_notes_by_date_range(): void
    {
        Note::factory()->for($this->user)->create(['title' => 'Nov', 'note_date' => '2026-11-15']);
        Note::factory()->for($this->user)->create(['title' => 'Dec', 'note_date' => '2026-12-02']);
        Passport::actingAs($this->user);

        $this->getJson('/api/notes?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Dec');
    }

    public function test_index_rejects_invalid_date_range(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/notes?from=2026-12-10&to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to']);
    }

    public function test_user_can_create_note_with_new_and_existing_tags(): void
    {
        $existing = Tag::factory()->for($this->user)->create(['name' => 'work']);
        Passport::actingAs($this->user);

        $response = $this->postJson('/api/notes', [
            'title' => 'Sprint planning',
            'body' => 'Plan the next sprint.',
            'note_date' => '2026-12-04',
            'tags' => ['Work', 'planning', ' planning '],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Sprint planning')
            ->assertJsonPath('data.note_date', '2026-12-04')
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonPath('data.tags.0.name', 'planning')
            ->assertJsonPath('data.tags.1.name', 'work');

        $this->assertSame(2, $this->user->tags()->count());
        $this->assertDatabaseHas('note_tag', ['note_id' => $response->json('data.id'), 'tag_id' => $existing->id]);
    }

    public function test_create_note_validates_input(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/notes', ['tags' => 'not-an-array'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'body', 'note_date', 'tags']);
    }

    public function test_user_can_view_own_note(): void
    {
        $note = Note::factory()->for($this->user)->create();
        Passport::actingAs($this->user);

        $this->getJson("/api/notes/{$note->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $note->id);
    }

    public function test_user_cannot_view_other_users_note(): void
    {
        $note = Note::factory()->create();
        Passport::actingAs($this->user);

        $this->getJson("/api/notes/{$note->id}")->assertForbidden();
    }

    public function test_viewing_missing_note_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/notes/999')->assertNotFound();
    }

    public function test_user_can_update_note_and_replace_tags(): void
    {
        $note = Note::factory()->for($this->user)->create(['title' => 'Old']);
        $note->tags()->attach(Tag::factory()->for($this->user)->create(['name' => 'old-tag']));
        Passport::actingAs($this->user);

        $this->putJson("/api/notes/{$note->id}", ['title' => 'New', 'tags' => ['fresh']])
            ->assertOk()
            ->assertJsonPath('data.title', 'New')
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath('data.tags.0.name', 'fresh');
    }

    public function test_updating_without_tags_keeps_existing_tags(): void
    {
        $note = Note::factory()->for($this->user)->create();
        $note->tags()->attach(Tag::factory()->for($this->user)->create(['name' => 'keep']));
        Passport::actingAs($this->user);

        $this->putJson("/api/notes/{$note->id}", ['title' => 'Changed'])
            ->assertOk()
            ->assertJsonPath('data.tags.0.name', 'keep');
    }

    public function test_empty_tags_array_removes_all_tags(): void
    {
        $note = Note::factory()->for($this->user)->create();
        $note->tags()->attach(Tag::factory()->for($this->user)->create());
        Passport::actingAs($this->user);

        $this->putJson("/api/notes/{$note->id}", ['tags' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.tags');
    }

    public function test_user_cannot_update_other_users_note(): void
    {
        $note = Note::factory()->create();
        Passport::actingAs($this->user);

        $this->putJson("/api/notes/{$note->id}", ['title' => 'Hijack'])->assertForbidden();
    }

    public function test_user_can_delete_own_note(): void
    {
        $note = Note::factory()->for($this->user)->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/notes/{$note->id}")->assertNoContent();
        $this->assertModelMissing($note);
    }

    public function test_user_cannot_delete_other_users_note(): void
    {
        $note = Note::factory()->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/notes/{$note->id}")->assertForbidden();
        $this->assertModelExists($note);
    }
}
