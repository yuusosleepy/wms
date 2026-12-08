<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Gudang
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Tabel Rak (nested dalam gudang)
        Schema::create('racks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['warehouse_id', 'code']);
        });

        // 3. Tabel Stok per Lokasi (product x warehouse x rack)
        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rack_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'warehouse_id', 'rack_id']);
        });

        // 4. Tambah kolom ke incoming_goods
        Schema::table('incoming_goods', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->constrained()->nullOnDelete();
        });

        // 5. Update tabel mutations (tambah kolom baru, pertahankan kolom lama untuk compat)
        Schema::table('mutations', function (Blueprint $table) {
            $table->foreignId('from_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('from_rack_id')->nullable()->constrained('racks')->nullOnDelete();
            $table->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('to_rack_id')->nullable()->constrained('racks')->nullOnDelete();
        });

        // 6. Tambah kolom ke outgoing_details
        Schema::table('outgoing_details', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('sell_price', 15, 2)->default(0);
        });

        // 7. Buat gudang default & seed data lama
        $warehouseId = DB::table('warehouses')->insertGetId([
            'code'        => 'GDG-001',
            'name'        => 'Gudang Utama',
            'description' => 'Gudang default (migrasi data lama)',
            'is_active'   => true,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $rackId = DB::table('racks')->insertGetId([
            'warehouse_id' => $warehouseId,
            'code'         => 'RAK-A1',
            'name'         => 'Rak A1',
            'description'  => 'Rak default (migrasi data lama)',
            'is_active'    => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Assign semua incoming_goods lama ke gudang & rak default
        DB::table('incoming_goods')
            ->whereNull('warehouse_id')
            ->update([
                'warehouse_id' => $warehouseId,
                'rack_id'      => $rackId,
            ]);

        // Seed stock_locations dari products.stock yang sudah ada
        $products = DB::table('products')->where('stock', '>', 0)->get();
        foreach ($products as $product) {
            DB::table('stock_locations')->insert([
                'product_id'   => $product->id,
                'warehouse_id' => $warehouseId,
                'rack_id'      => $rackId,
                'quantity'     => $product->stock,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('outgoing_details', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['rack_id']);
            $table->dropColumn(['warehouse_id', 'rack_id', 'sell_price']);
        });

        Schema::table('mutations', function (Blueprint $table) {
            $table->dropForeign(['from_warehouse_id']);
            $table->dropForeign(['from_rack_id']);
            $table->dropForeign(['to_warehouse_id']);
            $table->dropForeign(['to_rack_id']);
            $table->dropColumn(['from_warehouse_id', 'from_rack_id', 'to_warehouse_id', 'to_rack_id']);
        });

        Schema::table('incoming_goods', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['rack_id']);
            $table->dropColumn(['warehouse_id', 'rack_id']);
        });

        Schema::dropIfExists('stock_locations');
        Schema::dropIfExists('racks');
        Schema::dropIfExists('warehouses');
    }
};
