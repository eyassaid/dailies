<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - max_target becomes optional (null = no stretch target / no upper limit).
 * - Weeks now run Sunday–Saturday: weekly entries keyed on a Monday move to the Sunday before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            $table->unsignedInteger('max_target')->nullable()->default(null)->change();
        });

        $this->shiftWeeklyEntries(-1);
    }

    public function down(): void
    {
        $this->shiftWeeklyEntries(1);

        DB::table('goals')->whereNull('max_target')->update(['max_target' => DB::raw('min_target')]);

        Schema::table('goals', function (Blueprint $table) {
            $table->unsignedInteger('max_target')->nullable(false)->default(1)->change();
        });
    }

    private function shiftWeeklyEntries(int $days): void
    {
        DB::table('goal_entries')
            ->join('goals', 'goals.id', '=', 'goal_entries.goal_id')
            ->where('goals.frequency', 'weekly')
            ->select('goal_entries.id', 'goal_entries.period_start')
            ->orderBy('goal_entries.id')
            ->each(function ($entry) use ($days) {
                DB::table('goal_entries')->where('id', $entry->id)->update([
                    'period_start' => CarbonImmutable::parse($entry->period_start)->addDays($days)->toDateString(),
                ]);
            });
    }
};
