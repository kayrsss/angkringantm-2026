<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->string('reference', 60)->unique();

            $table->string('method', 30)
                ->default('qris');

            $table->string('provider', 50)
                ->nullable();

            $table->string('provider_transaction_id', 150)
                ->nullable();

            $table->string('status', 30)
                ->default('menunggu');

            $table->unsignedBigInteger('amount');

            $table->string('currency', 3)
                ->default('IDR');

            $table->text('qr_string')->nullable();

            $table->text('qr_image_url')->nullable();

            $table->timestamp('expires_at')->nullable();

            $table->timestamp('paid_at')->nullable();

            $table->timestamp('failed_at')->nullable();

            $table->text('failure_reason')->nullable();

            $table->timestamps();

            $table->index([
                'order_id',
                'status',
            ]);

            $table->unique(
                ['provider', 'provider_transaction_id'],
                'payments_provider_transaction_unique'
            );

            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
