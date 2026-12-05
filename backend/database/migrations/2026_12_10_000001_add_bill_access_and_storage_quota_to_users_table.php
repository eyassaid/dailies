<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            // New registrations wait for an admin to approve access to bills
            $table->timestamp('bills_approved_at')->nullable()->after('is_admin');
            // Bytes of bill pictures the user may store (50 MB by default)
            $table->unsignedBigInteger('storage_quota')->default(50 * 1024 * 1024)->after('bills_approved_at');
        });

        // Accounts that already exist keep their access to bills
        DB::table('users')->update(['bills_approved_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'bills_approved_at', 'storage_quota']);
        });
    }
};
