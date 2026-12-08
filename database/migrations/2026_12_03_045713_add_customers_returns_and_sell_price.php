<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah harga jual default (sell_price) pada tabel products
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('sell_price', 15, 2)->default(0)->after('price');
        });

        // Backfill harga jual awal dari harga beli yang sudah ada
        DB::table('products')->update([
            'sell_price' => DB::raw('price'),
        ]);

        // 2. Tabel Master Customer / Pelanggan
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Hubungkan outgoing_goods dengan customer (opsional agar input manual tetap jalan)
        Schema::table('outgoing_goods', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('date')->constrained('customers')->nullOnDelete();
        });

        // 4. Tabel Retur Barang (Retur Penjualan & Retur ke Supplier)
        Schema::create('product_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_code')->unique();
            $table->enum('type', ['sales_return', 'purchase_return']);
            $table->date('date');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('rack_id')->constrained('racks')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('party_name')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('product_return_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained('product_returns')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->integer('quantity');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Tambah gudang & rak pada stock_opnames agar konsisten multi-warehouse
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('date')->constrained('warehouses')->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->after('warehouse_id')->constrained('racks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['rack_id']);
            $table->dropColumn(['warehouse_id', 'rack_id']);
        });

        Schema::dropIfExists('product_return_details');
        Schema::dropIfExists('product_returns');

        Schema::table('outgoing_goods', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });

        Schema::dropIfExists('customers');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sell_price');
        });
    }
};
