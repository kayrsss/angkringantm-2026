<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->string('number', 40)->unique();

            $table->foreignId('table_id')
                ->constrained('tables')
                ->restrictOnDelete();

            $table->string('status', 30)
                ->default('menunggu_pembayaran');

            $table->unsignedBigInteger('subtotal_amount')
                ->default(0);

            $table->unsignedBigInteger('total_amount')
                ->default(0);

            $table->text('notes')->nullable();

            $table->timestamp('payment_expires_at')
                ->nullable();

            $table->timestamp('paid_at')
                ->nullable();

            $table->timestamp('completed_at')
                ->nullable();

            $table->timestamp('cancelled_at')
                ->nullable();

            $table->timestamps();

            $table->index('status');

            $table->index([
                'table_id',
                'created_at',
            ]);

            $table->index('payment_expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
