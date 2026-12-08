<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class StokSeeder extends Seeder
{
    public function run(): void
    {
        $stokAwal = [
            // MAKANAN
            'Indomie Goreng' => 30,
            'Indomie Goreng + Telur' => 20,
            'Indomie Goreng + Kornet' => 20,
            'Indomie Goreng + Telur + Kornet' => 15,

            'Indomie Kuah' => 30,
            'Indomie Kuah + Telur' => 20,
            'Indomie Kuah + Kornet' => 20,
            'Indomie Kuah + Telur + Kornet' => 15,

            'Nasi Bakar' => 25,
            'Nasi Kucing' => 30,

            // MINUMAN
            'Kopi Hitam' => 30,
            'Teh Manis' => 30,
            'Es Teh Manis' => 30,
            'Nutrisari' => 25,
            'Tea Jus' => 25,
            'Good Day' => 25,
            'Es Jeruk' => 20,

            // SATE-SATEAN
            'Sate Usus' => 25,
            'Sate Telur Puyuh' => 25,
            'Sate Ati Ampela' => 20,
            'Sate Kikil' => 20,
            'Sate Dumpling' => 20,
            'Sate Kerang' => 20,
            'Sate Bakso Bakar' => 25,
        ];

        foreach ([
            'products',
            'stocks',
            'stock_movements',
        ] as $namaTabel) {
            if (! Schema::hasTable($namaTabel)) {
                throw new RuntimeException(
                    "Tabel '{$namaTabel}' belum tersedia."
                );
            }
        }

        DB::transaction(function () use ($stokAwal): void {
            foreach ($stokAwal as $namaProduk => $jumlahStok) {
                $produk = DB::table('products')
                    ->where('name', $namaProduk)
                    ->whereNull('deleted_at')
                    ->first();

                if (! $produk) {
                    throw new RuntimeException(
                        "Produk '{$namaProduk}' tidak ditemukan."
                    );
                }

                $stok = DB::table('stocks')
                    ->where('product_id', $produk->id)
                    ->lockForUpdate()
                    ->first();

                $sudahAdaRiwayat = DB::table('stock_movements')
                    ->where('product_id', $produk->id)
                    ->exists();

                // Jangan timpa stok yang sudah pernah
                // mengalami mutasi.
                if ($sudahAdaRiwayat) {
                    continue;
                }

                // Jangan timpa stok yang sudah terisi.
                if ($stok && (int) $stok->quantity !== 0) {
                    continue;
                }

                $jumlahSebelum = $stok
                    ? (int) $stok->quantity
                    : 0;

                $jumlahSesudah = $jumlahStok;
                $perubahan = $jumlahSesudah - $jumlahSebelum;

                if ($perubahan <= 0) {
                    continue;
                }

                $waktu = now();

                if ($stok) {
                    DB::table('stocks')
                        ->where('product_id', $produk->id)
                        ->update([
                            'quantity' => $jumlahSesudah,
                            'updated_at' => $waktu,
                        ]);
                } else {
                    DB::table('stocks')->insert([
                        'product_id' => $produk->id,
                        'quantity' => $jumlahSesudah,
                        'created_at' => $waktu,
                        'updated_at' => $waktu,
                    ]);
                }

                DB::table('stock_movements')->insert([
                    'product_id' => $produk->id,
                    'type' => 'adjustment',
                    'quantity_change' => $perubahan,
                    'quantity_before' => $jumlahSebelum,
                    'quantity_after' => $jumlahSesudah,
                    'reference_type' => null,
                    'reference_id' => null,
                    'reason' => 'Pengisian stok awal untuk demo.',
                    'created_by' => null,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ]);
            }
        });
    }
}
