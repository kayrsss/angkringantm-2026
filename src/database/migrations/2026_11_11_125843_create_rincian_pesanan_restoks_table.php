<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock_order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restock_order_id')
                ->constrained('restock_orders')
                ->restrictOnDelete();

            $table->foreignId('supplier_item_id')
                ->constrained('supplier_items')
                ->restrictOnDelete();

            // Tidak wajib karena barang operasional
            // dapat dipesan tanpa menjadi menu Customer.
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->restrictOnDelete();

            // Snapshot nama barang saat dipesan.
            $table->string('product_name', 120);

            $table->string('supplier_sku', 60)
                ->nullable();

            // Jumlah dalam satuan pembelian supplier.
            $table->unsignedInteger('quantity');

            $table->unsignedInteger('received_quantity')
                ->default(0);

            // Harga per kemasan pembelian.
            $table->unsignedInteger('unit_price');

            $table->unsignedBigInteger('line_total');

            $table->timestamps();

            $table->unique(
                ['restock_order_id', 'supplier_item_id'],
                'restock_order_items_unique'
            );

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_order_items');
    }
};
