<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_issues', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('payment_id')
                ->nullable()
                ->constrained('payments')
                ->restrictOnDelete();

            $table->foreignId('webhook_event_id')
                ->nullable()
                ->constrained('payment_webhook_events')
                ->restrictOnDelete();

            $table->string('issue_type', 50);

            $table->string('status', 30)
                ->default('terbuka');

            $table->string('provider', 50)
                ->nullable();

            $table->string('provider_transaction_id', 150)
                ->nullable();

            $table->unsignedBigInteger('expected_amount')
                ->nullable();

            $table->unsignedBigInteger('reported_amount')
                ->nullable();

            $table->text('description');

            $table->timestamp('detected_at')
                ->useCurrent();

            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('resolved_at')
                ->nullable();

            $table->text('resolution_notes')
                ->nullable();

            $table->timestamps();

            $table->index(
                ['status', 'detected_at'],
                'payment_issues_status_detected_idx'
            );

            $table->index(
                ['payment_id', 'detected_at'],
                'payment_issues_payment_detected_idx'
            );

            $table->index(
                ['provider', 'provider_transaction_id'],
                'payment_issues_provider_tx_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_issues');
    }
};
