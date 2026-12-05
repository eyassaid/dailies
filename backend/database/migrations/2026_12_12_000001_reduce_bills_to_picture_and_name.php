<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A bill is now only a named picture (plus its optional expiration date). Money is tracked as expenses.
 * Existing amounts, payment dates and notes are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Add the new list index first: MySQL needs an index starting with user_id for the foreign key
        Schema::table('bills', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'paid_on']);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['amount', 'paid_on', 'notes']);
        });
    }

    public function down(): void
    {
        // The dropped values can't be restored: old rows get 0.00 and their upload date
        Schema::table('bills', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->default(0)->after('title');
            $table->date('paid_on')->nullable()->after('amount');
            $table->text('notes')->nullable()->after('expires_on');
        });

        DB::table('bills')->update(['paid_on' => DB::raw('DATE(created_at)')]);

        Schema::table('bills', function (Blueprint $table) {
            $table->index(['user_id', 'paid_on']);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });
    }
};
