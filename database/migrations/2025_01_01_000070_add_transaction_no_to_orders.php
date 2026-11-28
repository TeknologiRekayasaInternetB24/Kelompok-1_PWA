<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi walk-in campuran (sewa + beli) dipecah jadi dua order (PRD §4.2: satu order
 * satu jenis). Keduanya diikat nomor transaksi yang sama supaya notanya bisa digabung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('transaction_no', 20)->nullable()->index()->after('order_no');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['transaction_no']);
            $table->dropColumn('transaction_no');
        });
    }
};
