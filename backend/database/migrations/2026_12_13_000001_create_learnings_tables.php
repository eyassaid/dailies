<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        Schema::create('learnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Deleting a category keeps its learnings, uncategorized
            $table->foreignId('learning_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->date('learned_on');
            $table->timestamps();

            $table->index(['user_id', 'learned_on']);
        });

        Schema::create('learning_tag', function (Blueprint $table) {
            $table->foreignId('learning_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['learning_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_tag');
        Schema::dropIfExists('learnings');
        Schema::dropIfExists('learning_categories');
    }
};
