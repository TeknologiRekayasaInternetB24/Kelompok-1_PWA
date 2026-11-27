<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['rental', 'sale'])->default('rental');
            $table->timestamps();
        });

        // 2. Items
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['rental', 'sale'])->default('rental');
            $table->decimal('price', 12, 2); // per hari (rental) atau harga jual (sale)
            $table->integer('stock_total')->default(0);
            $table->string('image_url')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active', 'category_id']);
        });

        // 3. Bundles (Paket sewa)
        Schema::create('bundles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price', 12, 2); // harga paket sewa per hari
            $table->string('image_url')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 4. Bundle Items
        Schema::create('bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->integer('qty')->default(1);

            $table->unique(['bundle_id', 'item_id']);
        });

        // 5. Orders
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 32)->unique();
            $table->enum('type', ['rental', 'sale'])->default('rental');
            $table->enum('source', ['online', 'walkin'])->default('online');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable(); // sewa
            $table->date('end_date')->nullable();   // sewa
            $table->string('status', 32)->default('menunggu_verifikasi');
            $table->text('status_note')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('dp_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'start_date', 'end_date']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'expires_at']);
        });

        // 6. Order Items
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bundle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->integer('qty')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->timestamps();

            $table->index('order_id');
            $table->index('item_id');
            $table->index('bundle_id');
        });

        // 7. Payments
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['penuh', 'dp', 'pelunasan', 'denda'])->default('penuh');
            $table->enum('method', ['tunai', 'transfer', 'qris'])->default('transfer');
            $table->decimal('amount', 12, 2);
            $table->string('proof_path')->nullable();
            $table->string('status', 32)->default('menunggu_verifikasi');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        // 8. Returns (Pengembalian sewa)
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('returned_date');
            $table->integer('late_days')->default(0);
            $table->decimal('late_fine', 12, 2)->default(0);
            $table->text('fine_note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 9. Return Items (Pemeriksaan kondisi barang)
        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->integer('qty')->default(1);
            $table->enum('condition', ['baik', 'rusak', 'hilang'])->default('baik');
            $table->decimal('fine_amount', 12, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // 10. Identity Documents (KTP)
        Schema::create('identity_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('status', 32)->default('menunggu_cek');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        // 11. Expenses (Pengeluaran operasional)
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('category');
            $table->decimal('amount', 12, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('date');
        });

        // 12. Site Visits
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('visitor_hash');
            $table->string('path');
            $table->timestamps();

            $table->index(['date', 'visitor_hash']);
        });

        // 13. Settings (Key-Value)
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('site_visits');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('identity_documents');
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('bundle_items');
        Schema::dropIfExists('bundles');
        Schema::dropIfExists('items');
        Schema::dropIfExists('categories');
    }
};
