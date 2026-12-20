<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan hash token akses struk Customer.
     *
     * Nullable agar pesanan lama tetap kompatibel.
     * Unique agar setiap pesanan memiliki token berbeda.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->char('receipt_access_token_hash', 64)
                ->nullable()
                ->unique();
        });
    }

    /**
     * Mengembalikan struktur tabel seperti semula.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique([
                'receipt_access_token_hash',
            ]);

            $table->dropColumn(
                'receipt_access_token_hash'
            );
        });
    }
};
