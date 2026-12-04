<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            // Optional: once this date is reached the bill is removed automatically (bills:prune-expired)
            $table->date('expires_on')->nullable()->after('paid_on')->index();
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex(['expires_on']);
            $table->dropColumn('expires_on');
        });
    }
};
