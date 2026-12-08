<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Penjaga di database: satu pesanan paling banyak satu pelunasan (klik dua kali tidak mencatat uang dua kali).
 * Pengembalian barang sudah dijaga oleh index unik returns.order_id.
 * Index parsial hanya ada di SQLite/PostgreSQL; untuk MySQL lihat reminder.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement("CREATE UNIQUE INDEX payments_one_settlement ON payments (order_id) WHERE kind = 'pelunasan'");
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement('DROP INDEX IF EXISTS payments_one_settlement');
        }
    }
};
