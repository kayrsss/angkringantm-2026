<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->unsignedInteger('stock_quantity');

            $table->unsignedInteger('minimum_quantity');

            $table->enum('status', [
                'active',
                'resolved',
            ])->default('active');

            $table->timestamp('detected_at');

            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['product_id', 'status']);

            $table->index(['status', 'detected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
