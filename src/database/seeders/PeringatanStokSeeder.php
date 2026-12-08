<?php

namespace Database\Seeders;

use App\Models\Produk;
use App\Services\Inventory\SinkronkanPeringatanStok;
use Illuminate\Database\Seeder;

class PeringatanStokSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(SinkronkanPeringatanStok::class);

        // Sinkronkan peringatan berdasarkan produk
        // dan stok yang benar-benar ada di database.
        Produk::query()
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($produkList) use ($service) {
                foreach ($produkList as $produk) {
                    $service->jalankan($produk->id);
                }
            });
    }
}
