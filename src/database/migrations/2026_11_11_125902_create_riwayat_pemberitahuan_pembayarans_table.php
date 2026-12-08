<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payment_id')
                ->nullable()
                ->constrained('payments')
                ->restrictOnDelete();

            $table->string('provider', 50);

            $table->string('event_key', 64);

            $table->string('provider_event_id', 150)
                ->nullable();

            $table->string('provider_transaction_id', 150)
                ->nullable();

            $table->string('event_type', 100)
                ->nullable();

            $table->string('reported_status', 50)
                ->nullable();

            $table->char('payload_sha256', 64);

            $table->longText('payload');

            $table->boolean('signature_valid')
                ->nullable();

            $table->string('processing_status', 30)
                ->default('diterima');

            $table->text('error_message')
                ->nullable();

            $table->timestamp('received_at')
                ->useCurrent();

            $table->timestamp('processed_at')
                ->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'event_key'],
                'payment_webhook_provider_event_unique'
            );

            $table->index(
                ['payment_id', 'received_at'],
                'payment_webhook_payment_time_idx'
            );

            $table->index(
                ['processing_status', 'received_at'],
                'payment_webhook_processing_idx'
            );

            $table->index(
                ['provider', 'provider_transaction_id'],
                'payment_webhook_transaction_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
    }
};
