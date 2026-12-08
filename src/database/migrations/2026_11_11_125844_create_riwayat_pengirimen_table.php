<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_statuses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restock_order_id')
                ->constrained('restock_orders')
                ->restrictOnDelete();

            $table->string('from_status', 30);

            $table->string('to_status', 30);

            $table->string('tracking_number', 100)
                ->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('created_at')
                ->useCurrent();

            $table->index([
                'restock_order_id',
                'created_at',
            ]);

            $table->index('to_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_statuses');
    }
};
