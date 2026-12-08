<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Opsional karena tidak semua barang supplier
            // merupakan produk yang dijual ke Customer.
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->restrictOnDelete();

            $table->string('name', 150);

            // Satuan pembelian supplier.
            $table->string('unit', 80);

            // Isi dalam satu kemasan pembelian.
            $table->unsignedInteger('pack_quantity')
                ->default(1);

            // Satuan isi kemasan.
            $table->string('base_unit', 40);

            $table->string('supplier_sku', 60)
                ->nullable();

            // Harga per kemasan pembelian.
            $table->unsignedInteger('purchase_price');

            $table->string('notes', 500)
                ->nullable();

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();

            $table->unique(
                ['supplier_id', 'product_id'],
                'supplier_items_product_unique'
            );

            $table->unique(
                ['supplier_id', 'supplier_sku'],
                'supplier_items_sku_unique'
            );

            $table->index(
                ['supplier_id', 'is_active'],
                'supplier_items_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_items');
    }
};
