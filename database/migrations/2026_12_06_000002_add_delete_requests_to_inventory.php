<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admin mengajukan hapus barang/paket/kategori/banner; data baru terhapus setelah owner menyetujui. */
return new class extends Migration
{
    private const TABLES = ['items', 'bundles', 'categories', 'promotions'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('delete_requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('delete_requested_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('delete_requested_by');
                $table->dropColumn('delete_requested_at');
            });
        }
    }
};
