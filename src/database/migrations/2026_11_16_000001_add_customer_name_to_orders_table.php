<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan nama pelanggan pada tabel orders.
     *
     * Nullable agar pesanan lama yang belum
     * memiliki nama tetap dapat dibaca.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('customer_name', 50)
                ->nullable()
                ->after('number');
        });
    }

    /**
     * Mengembalikan struktur tabel jika
     * migration di-rollback.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('customer_name');
        });
    }
};
