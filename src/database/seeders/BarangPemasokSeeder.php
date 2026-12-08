<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BarangPemasokSeeder extends Seeder
{
    public function run(): void
    {
        // SKU, nama, satuan pembelian, isi kemasan,
        // satuan dasar, harga beli per kemasan.
        $barang = [
            ['ATM-SUP-001', 'Kopi Hitam Saset', 'Renceng', 10, 'Saset', 20000],
            ['ATM-SUP-002', 'Good Day', 'Renceng', 10, 'Saset', 25000],
            ['ATM-SUP-003', 'NutriSari', 'Renceng', 10, 'Saset', 20000],
            ['ATM-SUP-004', 'Tea Jus', 'Renceng', 10, 'Saset', 10000],
            ['ATM-SUP-005', 'Pop Ice', 'Renceng', 10, 'Saset', 20000],
            ['ATM-SUP-006', 'Air Mineral', 'Dus', 24, 'Botol', 48000],
            ['ATM-SUP-007', 'Teh Celup', 'Kotak', 1, 'Kotak', 8000],
            ['ATM-SUP-008', 'Gula Pasir', 'Kg', 1, 'Kg', 18000],
            ['ATM-SUP-009', 'Es Batu', 'Bungkus', 5, 'Kg', 15000],
            ['ATM-SUP-010', 'Jeruk Peras', 'Kg', 1, 'Kg', 20000],
            ['ATM-SUP-011', 'Indomie Goreng', 'Pak', 5, 'Bungkus', 20000],
            ['ATM-SUP-012', 'Indomie Kuah', 'Pak', 5, 'Bungkus', 20000],
            ['ATM-SUP-013', 'Gelas Plastik / Cup', 'Pak', 50, 'Pcs', 25000],
            ['ATM-SUP-014', 'Tutup Gelas', 'Pak', 50, 'Pcs', 10000],
            ['ATM-SUP-015', 'Sedotan', 'Pak', 100, 'Pcs', 10000],
            ['ATM-SUP-016', 'Kertas Nasi', 'Pak', 100, 'Lembar', 20000],
            ['ATM-SUP-017', 'Plastik Bungkus', 'Pak', 100, 'Pcs', 20000],
            ['ATM-SUP-018', 'Tisu Makan', 'Pak', 1, 'Pak', 7000],
            ['ATM-SUP-019', 'Kantong Sampah', 'Pak', 1, 'Pak', 10000],
            ['ATM-SUP-020', 'Gas LPG 3 Kg', 'Isi Ulang', 1, 'Tabung', 23000],
        ];

        // Hanya petakan barang dengan asumsi:
        // 1 saset = 1 porsi produk Customer.
        //
        // Barang operasional dan bahan bersama
        // tidak dipetakan secara otomatis.
        $pemetaan = [
            'ATM-SUP-002' => 'Good Day',
            'ATM-SUP-003' => 'Nutrisari',
            'ATM-SUP-004' => 'Tea Jus',
        ];

        foreach ([
            'suppliers',
            'supplier_items',
            'products',
            'restock_order_items',
        ] as $namaTabel) {
            if (! Schema::hasTable($namaTabel)) {
                throw new RuntimeException(
                    "Tabel '{$namaTabel}' belum tersedia."
                );
            }
        }

        foreach ([
            'name',
            'unit',
            'pack_quantity',
            'base_unit',
            'product_id',
        ] as $namaKolom) {
            if (! Schema::hasColumn('supplier_items', $namaKolom)) {
                throw new RuntimeException(
                    "Kolom supplier_items.{$namaKolom} belum tersedia."
                );
            }
        }

        DB::transaction(function () use (
            $barang,
            $pemetaan
        ): void {
            $supplierId = DB::table('suppliers')
                ->where('singleton_key', 1)
                ->value('id');

            if (! $supplierId) {
                throw new RuntimeException(
                    'Supplier utama belum tersedia.'
                );
            }

            // Cari ID produk berdasarkan nama menu.
            $produkTerhubung = [];

            foreach ($pemetaan as $sku => $namaProduk) {
                $ids = DB::table('products')
                    ->where('name', $namaProduk)
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->pluck('id');

                // Jangan memilih produk jika tidak ada
                // atau terdapat lebih dari satu kecocokan.
                if ($ids->count() !== 1) {
                    $this->command?->warn(
                        "Produk '{$namaProduk}' tidak ditemukan " .
                        'secara unik. Pemetaan dilewati.'
                    );

                    continue;
                }

                $produkTerhubung[$sku] = (int) $ids->first();
            }

            foreach ($barang as [
                $sku,
                $nama,
                $satuan,
                $isi,
                $satuanDasar,
                $hargaBeli
            ]) {
                $productId = $produkTerhubung[$sku] ?? null;

                // Periksa apakah barang sudah ada.
                $sudahAda = DB::table('supplier_items')
                    ->where('supplier_id', $supplierId)
                    ->where('supplier_sku', $sku)
                    ->first([
                        'id',
                        'product_id',
                    ]);

                if ($sudahAda !== null) {
                    // Pertahankan harga, nama, status,
                    // dan hubungan produk yang sudah
                    // pernah diatur Admin.
                    if (
                        $productId === null
                        || $sudahAda->product_id !== null
                    ) {
                        continue;
                    }

                    // Barang yang sudah digunakan dalam
                    // Restock Order tidak boleh diubah
                    // pemetaannya demi menjaga riwayat.
                    $pernahDipesan = DB::table(
                        'restock_order_items'
                    )
                        ->where(
                            'supplier_item_id',
                            $sudahAda->id
                        )
                        ->exists();

                    if ($pernahDipesan) {
                        $this->command?->warn(
                            "SKU {$sku} sudah pernah dipesan. " .
                            'Pemetaan dilewati agar riwayat tetap aman.'
                        );

                        continue;
                    }

                    // Hubungkan barang lama yang belum
                    // pernah masuk Restock Order.
                    DB::table('supplier_items')
                        ->where('id', $sudahAda->id)
                        ->whereNull('product_id')
                        ->update([
                            'product_id' => $productId,
                            'updated_at' => now(),
                        ]);

                    continue;
                }

                // Tambahkan barang baru jika SKU belum ada.
                DB::table('supplier_items')->insert([
                    'supplier_id' => $supplierId,
                    'product_id' => $productId,
                    'supplier_sku' => $sku,
                    'name' => $nama,
                    'unit' => $satuan,
                    'pack_quantity' => $isi,
                    'base_unit' => $satuanDasar,
                    'purchase_price' => $hargaBeli,
                    'notes' => 'Harga demo per kemasan pembelian.',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
