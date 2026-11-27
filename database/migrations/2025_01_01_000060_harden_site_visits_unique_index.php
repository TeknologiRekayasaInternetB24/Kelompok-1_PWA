<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris per pengunjung per hari: index unik agar insertOrIgnore aman dari race condition.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Data lama tersimpan "Y-m-d 00:00:00" (efek cast) sehingga query per tanggal tidak cocok.
        // Samakan ke "Y-m-d".
        DB::table('site_visits')->update(['date' => DB::raw('SUBSTR(date, 1, 10)')]);

        // Buang duplikat lama sebelum memasang index unik
        $keep = DB::table('site_visits')
            ->selectRaw('MIN(id) as id')
            ->groupBy('date', 'visitor_hash')
            ->pluck('id');

        DB::table('site_visits')->whereNotIn('id', $keep)->delete();

        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropIndex(['date', 'visitor_hash']);
            $table->unique(['date', 'visitor_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropUnique(['date', 'visitor_hash']);
            $table->index(['date', 'visitor_hash']);
        });
    }
};
