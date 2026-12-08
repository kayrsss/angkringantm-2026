<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class RiwayatPengirimanSeeder extends Seeder
{
    public function run(): void
    {
        // Riwayat pengiriman adalah data transaksi.
        //
        // Data akan dicatat secara otomatis ketika
        // status Pesanan Restok berubah.
        //
        // Seeder tidak membuat riwayat fiktif.
    }
}
