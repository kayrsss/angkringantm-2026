<?php

namespace Database\Seeders;

use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class VarianNasiSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Pastikan tabel varian sudah tersedia.
         */
        if (! Schema::hasTable('product_variants')) {
            throw new RuntimeException(
                'Tabel product_variants belum tersedia.'
            );
        }

        /*
         * Kedua produk menggunakan pilihan
         * lauk yang sama.
         */
        $daftarProduk = [
            'Nasi Kucing',
            'Nasi Bakar',
        ];

        /*
         * Lima varian final Angkringan Teras Malam.
         */
        $daftarVarian = [
            'Tempe Orek',
            'Teri Sambal Kemangi',
            'Tongkol Suwir',
            'Ayam Suwir',
            'Cakalang Suwir Kemangi',
        ];

        /*
         * Seluruh perubahan dilakukan dalam
         * satu transaksi database.
         *
         * Jika terjadi kesalahan, semua
         * perubahan dalam transaksi dibatalkan.
         */
        DB::transaction(function () use (
            $daftarProduk,
            $daftarVarian
        ): void {
            foreach ($daftarProduk as $namaProduk) {

                $produk = Produk::query()
                    ->where('name', $namaProduk)
                    ->lockForUpdate()
                    ->first();

                if ($produk === null) {
                    throw new RuntimeException(
                        'Produk "' . $namaProduk
                        . '" tidak ditemukan.'
                    );
                }

                /*
                 * Penyesuaian nama varian lama:
                 *
                 * Teri Balado
                 * menjadi
                 * Teri Sambal Kemangi.
                 *
                 * ID, harga khusus, dan status
                 * varian lama tetap dipertahankan.
                 */
                $varianLama = VarianProduk::query()
                    ->where('product_id', $produk->id)
                    ->where('name', 'Teri Balado')
                    ->lockForUpdate()
                    ->first();

                $varianPengganti = VarianProduk::query()
                    ->where('product_id', $produk->id)
                    ->where('name', 'Teri Sambal Kemangi')
                    ->lockForUpdate()
                    ->first();

                /*
                 * Jangan mengubah data otomatis
                 * apabila kedua nama sudah ada.
                 *
                 * Kondisi tersebut harus diperiksa
                 * supaya tidak menghapus atau
                 * menimpa varian yang sudah digunakan.
                 */
                if (
                    $varianLama !== null
                    && $varianPengganti !== null
                ) {
                    throw new RuntimeException(
                        'Produk "' . $namaProduk
                        . '" memiliki varian Teri Balado '
                        . 'dan Teri Sambal Kemangi sekaligus. '
                        . 'Periksa kedua varian sebelum '
                        . 'menjalankan seeder kembali.'
                    );
                }

                if ($varianLama !== null) {
                    $varianLama->update([
                        'name' => 'Teri Sambal Kemangi',
                    ]);
                }

                /*
                 * Tambahkan kelima varian final.
                 *
                 * firstOrCreate mencegah duplikasi
                 * berdasarkan product_id dan name.
                 *
                 * Varian yang sudah ada tidak
                 * ditimpa harga khusus atau statusnya.
                 */
                foreach (
                    $daftarVarian as $urutan => $namaVarian
                ) {
                    VarianProduk::query()
                        ->firstOrCreate(
                            [
                                'product_id' => $produk->id,
                                'name' => $namaVarian,
                            ],
                            [
                                'price_override' => null,
                                'sort_order' => $urutan + 1,
                                'is_active' => true,
                            ]
                        );
                }
            }
        });
    }
}