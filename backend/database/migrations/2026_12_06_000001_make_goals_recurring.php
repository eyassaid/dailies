<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Goals become recurring (daily / weekly / monthly) with a min–max target per period.
 * Per-period counts live in goal_entries. Existing goals become daily goals with a target of 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) New columns + new index first (MySQL needs an index on user_id for the FK before the old one goes)
        Schema::table('goals', function (Blueprint $table) {
            $table->string('frequency', 10)->default('daily')->after('description');
            $table->string('unit', 30)->nullable()->after('frequency');
            $table->unsignedInteger('min_target')->default(1)->after('unit');
            $table->unsignedInteger('max_target')->default(1)->after('min_target');
            $table->index(['user_id', 'frequency']);
        });

        Schema::table('goals', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'status']);
        });

        Schema::table('goals', function (Blueprint $table) {
            $table->dropColumn(['due_date', 'progress', 'status', 'completed_at']);
        });

        Schema::create('goal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->date('period_start'); // the day / Monday of the week / 1st of the month
            $table->unsignedInteger('value')->default(0);
            $table->timestamps();

            $table->unique(['goal_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goal_entries');

        Schema::table('goals', function (Blueprint $table) {
            $table->date('due_date')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamp('completed_at')->nullable();
            $table->index(['user_id', 'status']);
        });

        Schema::table('goals', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'frequency']);
        });

        Schema::table('goals', function (Blueprint $table) {
            $table->dropColumn(['frequency', 'unit', 'min_target', 'max_target']);
        });
    }
};
