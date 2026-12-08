<?php

namespace App\Services\Inventory;

use App\Models\PeringatanStok;
use App\Models\Produk;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;

class SinkronkanPeringatanStok
{
    public function jalankan(int $productId): void
    {
        DB::transaction(function () use ($productId): void {
            // Kunci produk agar pemeriksaan peringatan
            // untuk produk yang sama tidak berjalan bersamaan.
            $produk = Produk::withTrashed()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if ($produk === null) {
                return;
            }

            $stokFisik = (int) (
                Stok::query()
                    ->where('product_id', $productId)
                    ->value('quantity') ?? 0
            );

            $stokMinimum = (int) $produk->min_stock;

            // Produk aktif dengan stok fisik kurang dari
            // atau sama dengan batas minimum perlu peringatan.
            $perluPeringatan = ! $produk->trashed()
                && (bool) $produk->is_active
                && $stokFisik <= $stokMinimum;

            $peringatanAktif = PeringatanStok::query()
                ->where('product_id', $productId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($perluPeringatan) {
                // Perbarui kondisi terakhir apabila
                // peringatan aktif sudah tersedia.
                if ($peringatanAktif !== null) {
                    if (
                        $peringatanAktif->stock_quantity !== $stokFisik
                        || $peringatanAktif->minimum_quantity !== $stokMinimum
                    ) {
                        $peringatanAktif->update([
                            'stock_quantity' => $stokFisik,
                            'minimum_quantity' => $stokMinimum,
                        ]);
                    }

                    return;
                }

                // Buat peringatan baru apabila belum ada
                // peringatan aktif untuk produk ini.
                PeringatanStok::create([
                    'product_id' => $productId,
                    'stock_quantity' => $stokFisik,
                    'minimum_quantity' => $stokMinimum,
                    'status' => 'active',
                    'detected_at' => now(),
                    'resolved_at' => null,
                ]);

                return;
            }

            // Jika stok sudah normal atau produknya tidak aktif,
            // tutup peringatan yang masih aktif.
            if ($peringatanAktif !== null) {
                $peringatanAktif->update([
                    'stock_quantity' => $stokFisik,
                    'minimum_quantity' => $stokMinimum,
                    'status' => 'resolved',
                    'resolved_at' => now(),
                ]);
            }
        }, 3);
    }
}
