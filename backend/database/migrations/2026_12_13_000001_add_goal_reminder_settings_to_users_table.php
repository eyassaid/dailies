<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Daily goal reminder: off until the user turns it on
            $table->boolean('goal_reminders_enabled')->default(false)->after('storage_quota');
            // Local time of day ("HH:MM") in the user's timezone
            $table->string('goal_reminder_time', 5)->default('20:00')->after('goal_reminders_enabled');
            $table->string('timezone', 64)->default('UTC')->after('goal_reminder_time');
            // Language reminders are written in (the UI language when the settings were saved)
            $table->string('locale', 5)->default('en')->after('timezone');
            // Local date ("Y-m-d") of the last reminder check, so a user gets at most one per day
            $table->string('goal_reminder_last_on', 10)->nullable()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['goal_reminders_enabled', 'goal_reminder_time', 'timezone', 'locale', 'goal_reminder_last_on']);
        });
    }
};
