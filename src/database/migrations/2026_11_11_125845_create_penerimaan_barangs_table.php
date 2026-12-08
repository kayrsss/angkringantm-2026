<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();

            $table->string('number', 48)->unique();

            $table->foreignId('restock_order_id')
                ->constrained('restock_orders')
                ->restrictOnDelete();

            $table->foreignId('received_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('received_at');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index([
                'restock_order_id',
                'received_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipts');
    }
};
