<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            // Picture size in bytes, counted against the owner's storage quota
            $table->unsignedBigInteger('image_size')->default(0)->after('image_path');
        });

        // Backfill from the files already stored on the private disk
        $disk = Storage::disk('local');
        DB::table('bills')->select(['id', 'image_path'])->orderBy('id')->each(function (object $bill) use ($disk) {
            $size = $disk->exists($bill->image_path) ? $disk->size($bill->image_path) : 0;
            DB::table('bills')->where('id', $bill->id)->update(['image_size' => $size]);
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('image_size');
        });
    }
};
