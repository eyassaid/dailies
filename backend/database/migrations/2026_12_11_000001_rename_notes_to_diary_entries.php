<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notes are now called diary entries. Rename the tables and columns in place so existing entries are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('notes', 'diary_entries');
        Schema::rename('note_tag', 'diary_entry_tag');

        Schema::table('diary_entries', function (Blueprint $table) {
            $table->renameColumn('note_date', 'entry_date');
        });

        // Separate step: SQLite rebuilds the index from the renamed column
        Schema::table('diary_entries', function (Blueprint $table) {
            $table->renameIndex('notes_user_id_note_date_index', 'diary_entries_user_id_entry_date_index');
        });

        Schema::table('diary_entry_tag', function (Blueprint $table) {
            $table->renameColumn('note_id', 'diary_entry_id');
        });
    }

    public function down(): void
    {
        Schema::table('diary_entry_tag', function (Blueprint $table) {
            $table->renameColumn('diary_entry_id', 'note_id');
        });

        Schema::table('diary_entries', function (Blueprint $table) {
            $table->renameIndex('diary_entries_user_id_entry_date_index', 'notes_user_id_note_date_index');
        });

        Schema::table('diary_entries', function (Blueprint $table) {
            $table->renameColumn('entry_date', 'note_date');
        });

        Schema::rename('diary_entry_tag', 'note_tag');
        Schema::rename('diary_entries', 'notes');
    }
};
