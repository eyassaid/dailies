<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Diary tags and learning tags become separate lists. Tags already used on learnings get a
 * learning copy; the diary tag is removed when no diary entry uses it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->string('type', 20)->default('diary')->after('user_id');
        });

        // Add the new unique index first: it starts with user_id, so it can back the foreign key
        Schema::table('tags', function (Blueprint $table) {
            $table->unique(['user_id', 'type', 'name']);
        });
        Schema::table('tags', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'name']);
        });

        $now = now();
        $sharedTagIds = DB::table('learning_tag')->distinct()->pluck('tag_id');

        foreach (DB::table('tags')->whereIn('id', $sharedTagIds)->get() as $tag) {
            $learningTagId = DB::table('tags')->insertGetId([
                'user_id' => $tag->user_id,
                'type' => 'learning',
                'name' => $tag->name,
                'created_at' => $tag->created_at ?? $now,
                'updated_at' => $now,
            ]);

            DB::table('learning_tag')->where('tag_id', $tag->id)->update(['tag_id' => $learningTagId]);

            if (! DB::table('diary_entry_tag')->where('tag_id', $tag->id)->exists()) {
                DB::table('tags')->delete($tag->id);
            }
        }
    }

    public function down(): void
    {
        // Merge learning tags back into the diary tag with the same name (or turn them into one)
        foreach (DB::table('tags')->where('type', 'learning')->get() as $tag) {
            $diaryTagId = DB::table('tags')
                ->where(['user_id' => $tag->user_id, 'type' => 'diary', 'name' => $tag->name])
                ->value('id');

            if ($diaryTagId === null) {
                DB::table('tags')->where('id', $tag->id)->update(['type' => 'diary']);

                continue;
            }

            $alreadyLinked = DB::table('learning_tag')->where('tag_id', $diaryTagId)->pluck('learning_id');
            DB::table('learning_tag')->where('tag_id', $tag->id)->whereIn('learning_id', $alreadyLinked)->delete();
            DB::table('learning_tag')->where('tag_id', $tag->id)->update(['tag_id' => $diaryTagId]);
            DB::table('tags')->delete($tag->id);
        }

        Schema::table('tags', function (Blueprint $table) {
            $table->unique(['user_id', 'name']);
        });
        Schema::table('tags', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'type', 'name']);
            $table->dropColumn('type');
        });
    }
};
