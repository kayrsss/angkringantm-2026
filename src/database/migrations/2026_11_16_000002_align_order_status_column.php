<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            throw new \RuntimeException(
                'Tabel orders belum tersedia.'
            );
        }

        if (! Schema::hasColumn('orders', 'status')) {
            throw new \RuntimeException(
                'Kolom orders.status belum tersedia.'
            );
        }

        $driver = DB::getDriverName();

        // Laravel dapat menggunakan driver mysql
        // maupun mariadb untuk database MariaDB.
        if (! in_array($driver, [
            'mysql',
            'mariadb',
        ], true)) {
            throw new \RuntimeException(
                'Driver database tidak sesuai. ' .
                'Driver saat ini: ' . $driver .
                '. Diperlukan mysql atau mariadb.'
            );
        }

        $kolom = DB::selectOne(
            "
            SELECT
                DATA_TYPE AS data_type,
                CHARACTER_MAXIMUM_LENGTH AS max_length
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'orders'
              AND COLUMN_NAME = 'status'
            LIMIT 1
            "
        );

        if ($kolom === null) {
            throw new \RuntimeException(
                'Informasi kolom orders.status tidak ditemukan.'
            );
        }

        $tipe = strtolower(
            (string) $kolom->data_type
        );

        // Jika kolom sudah VARCHAR(40) atau lebih,
        // perubahan tidak diperlukan.
        if (
            $tipe === 'varchar'
            && (int) $kolom->max_length >= 40
        ) {
            return;
        }

        if (! in_array($tipe, [
            'enum',
            'varchar',
            'char',
        ], true)) {
            throw new \RuntimeException(
                'Tipe kolom orders.status tidak dikenali: ' .
                $tipe
            );
        }

        // Menyesuaikan database dengan state machine PRD.
        // Status lama tetap dapat dibaca.

        DB::statement(
            "ALTER TABLE `orders`
             MODIFY COLUMN `status`
             VARCHAR(40) NOT NULL
             DEFAULT 'menunggu_pembayaran'"
        );
    }

    public function down(): void
    {
        // Tidak otomatis dikembalikan menjadi ENUM.
        // Ini mencegah hilangnya kompatibilitas
        // dengan status pesanan baru.
    }
};
