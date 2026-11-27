<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('description')->nullable();
            $table->enum('type', ['fixed', 'percent']);
            $table->unsignedInteger('value');                    // rupiah (fixed) atau persen (percent)
            $table->unsignedInteger('max_discount')->nullable(); // batas potongan untuk tipe persen
            $table->unsignedInteger('min_subtotal')->default(0);
            $table->unsignedInteger('usage_limit')->nullable();  // null = tanpa batas
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->nullable()->after('dp_amount')->constrained('promo_codes')->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->default(0)->after('promo_code_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn('discount_amount');
        });

        Schema::dropIfExists('promo_codes');
    }
};
