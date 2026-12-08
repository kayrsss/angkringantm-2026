<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PenerimaanBarangSeeder extends Seeder
{
    public function run(): void
    {
        // Penerimaan barang merupakan transaksi operasional.
        //
        // Data dibuat ketika Admin menerima barang
        // dari pesanan restok yang sudah dikirim.
        //
        // Tidak membuat data penerimaan fiktif.
    }
}
