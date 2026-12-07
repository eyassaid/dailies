<?php

namespace Tests\Feature\Tag;

use App\Models\DiaryEntry;
use App\Models\Learning;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SplitTagTypesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_14_000001_add_type_to_tags_table.php');
    }

    public function test_tags_used_on_learnings_are_split_into_learning_tags(): void
    {
        $migration = $this->migration();
        $migration->down(); // back to one shared tag list

        $user = User::factory()->create();
        $entry = DiaryEntry::factory()->for($user)->create();
        $learning = Learning::factory()->for($user)->create();

        $shared = DB::table('tags')->insertGetId(['user_id' => $user->id, 'name' => 'shared']);
        $learningOnly = DB::table('tags')->insertGetId(['user_id' => $user->id, 'name' => 'learning-only']);
        $diaryOnly = DB::table('tags')->insertGetId(['user_id' => $user->id, 'name' => 'diary-only']);
        $unused = DB::table('tags')->insertGetId(['user_id' => $user->id, 'name' => 'unused']);

        DB::table('diary_entry_tag')->insert([
            ['diary_entry_id' => $entry->id, 'tag_id' => $shared],
            ['diary_entry_id' => $entry->id, 'tag_id' => $diaryOnly],
        ]);
        DB::table('learning_tag')->insert([
            ['learning_id' => $learning->id, 'tag_id' => $shared],
            ['learning_id' => $learning->id, 'tag_id' => $learningOnly],
        ]);

        $migration->up();

        // Diary keeps its tags (and the unused one); the learning-only tag left the diary list
        $this->assertEqualsCanonicalizing(
            ['shared', 'diary-only', 'unused'],
            DB::table('tags')->where('type', 'diary')->pluck('name')->all(),
        );
        $this->assertDatabaseMissing('tags', ['id' => $learningOnly]);
        $this->assertSame(2, DB::table('diary_entry_tag')->where('diary_entry_id', $entry->id)->count());

        // The learning now points at learning tags with the same names
        $learningTags = DB::table('learning_tag')
            ->join('tags', 'tags.id', '=', 'learning_tag.tag_id')
            ->where('learning_id', $learning->id)
            ->get(['tags.name', 'tags.type']);

        $this->assertEqualsCanonicalizing(['shared', 'learning-only'], $learningTags->pluck('name')->all());
        $this->assertSame(['learning'], $learningTags->pluck('type')->unique()->values()->all());
        $this->assertNotContains($shared, DB::table('learning_tag')->pluck('tag_id')->all());
        $this->assertDatabaseHas('tags', ['id' => $unused, 'type' => 'diary']);
    }

    public function test_rolling_back_merges_learning_tags_into_diary_tags(): void
    {
        $user = User::factory()->create();
        $learning = Learning::factory()->for($user)->create();
        DB::table('tags')->insert(['user_id' => $user->id, 'type' => 'diary', 'name' => 'php']);
        $learningPhp = DB::table('tags')->insertGetId(['user_id' => $user->id, 'type' => 'learning', 'name' => 'php']);
        $learningSql = DB::table('tags')->insertGetId(['user_id' => $user->id, 'type' => 'learning', 'name' => 'sql']);
        DB::table('learning_tag')->insert([
            ['learning_id' => $learning->id, 'tag_id' => $learningPhp],
            ['learning_id' => $learning->id, 'tag_id' => $learningSql],
        ]);

        $this->migration()->down();

        $this->assertEqualsCanonicalizing(['php', 'sql'], DB::table('tags')->where('user_id', $user->id)->pluck('name')->all());
        $this->assertSame(2, DB::table('learning_tag')->where('learning_id', $learning->id)->count());
    }
}
