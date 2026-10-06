<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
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

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('unit'); // pcs, rim, unit, kg, liter
            $table->integer('stock')->default(0);
            $table->integer('minimum_stock')->default(0);
            $table->string('location')->nullable(); // Rak A1, Rak B2
            $table->decimal('price', 15, 2)->default(0);
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('incoming_goods', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->unique();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'confirmed'])->default('confirmed');
            $table->timestamps();
        });

        Schema::create('incoming_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_id')->constrained('incoming_goods')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            $table->decimal('price', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('outgoing_goods', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->unique();
            $table->date('date');
            $table->string('destination')->nullable();
            $table->string('receiver')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'confirmed'])->default('confirmed');
            $table->timestamps();
        });

        Schema::create('outgoing_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outgoing_id')->constrained('outgoing_goods')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('mutations', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('from_location');
            $table->string('to_location');
            $table->integer('quantity');
            $table->date('date');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('opname_code')->unique();
            $table->date('date');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'confirmed'])->default('confirmed');
            $table->timestamps();
        });

        Schema::create('stock_opname_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('system_stock');
            $table->integer('physical_stock');
            $table->integer('difference')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_details');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('mutations');
        Schema::dropIfExists('outgoing_details');
        Schema::dropIfExists('outgoing_goods');
        Schema::dropIfExists('incoming_details');
        Schema::dropIfExists('incoming_goods');
        Schema::dropIfExists('products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('categories');
    }
};
