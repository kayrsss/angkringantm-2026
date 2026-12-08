<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('goods_receipt_id')
                ->constrained('goods_receipts')
                ->restrictOnDelete();

            $table->foreignId('restock_order_item_id')
                ->constrained('restock_order_items')
                ->restrictOnDelete();

            // Opsional untuk barang Supplier yang
            // bukan produk menu Customer.
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->restrictOnDelete();

            // Jumlah barang diterima dalam satuan pembelian.
            $table->unsignedInteger('quantity');

            $table->timestamps();

            $table->unique(
                ['goods_receipt_id', 'restock_order_item_id'],
                'goods_receipt_items_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
    }
};
