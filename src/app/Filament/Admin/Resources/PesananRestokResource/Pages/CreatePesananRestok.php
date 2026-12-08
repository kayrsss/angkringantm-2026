<?php

namespace App\Filament\Admin\Resources\PesananRestokResource\Pages;

use App\Actions\Restok\BuatPesananRestok;
use App\Filament\Admin\Resources\PesananRestokResource;
use App\Models\BarangPemasok;
use App\Models\Produk;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePesananRestok extends CreateRecord
{
    protected static string $resource =
        PesananRestokResource::class;

    protected static bool $canCreateAnother = false;

    protected function afterFill(): void
    {
        // Link dari Low Stock bisa memakai
        // parameter ?product_id=123.
        //
        // Tanpa parameter, semua produk yang
        // stoknya menipis akan disarankan.

        $parameterProduk = request()->query('product_id');

        $productId = null;

        if (
            is_string($parameterProduk)
            && ctype_digit($parameterProduk)
            && (int) $parameterProduk > 0
        ) {
            $productId = (int) $parameterProduk;
        }

        // Cari produk aktif dengan stok
        // yang mencapai batas minimum.
        $produkMenipis = Produk::query()
            ->availableForMenu()
            ->with('stok')
            ->when(
                $productId !== null,
                fn ($query) => $query->whereKey($productId)
            )
            ->get()
            ->filter(
                fn (Produk $produk): bool =>
                    (int) ($produk->stok?->quantity ?? 0)
                    <= (int) $produk->min_stock
            )
            ->keyBy('id');

        if ($produkMenipis->isEmpty()) {
            return;
        }

        // Ambil barang Supplier yang aktif
        // dan sudah terhubung ke produk.
        $barangDisarankan = BarangPemasok::query()
            ->dapatDirestok()
            ->whereNotNull('product_id')
            ->whereIn(
                'product_id',
                $produkMenipis->keys()->all()
            )
            ->orderBy('id')
            ->get()
            ->unique('product_id')
            ->take(20)
            ->map(
                function (BarangPemasok $barang) use (
                    $produkMenipis
                ): array {
                    $produk = $produkMenipis->get(
                        (int) $barang->product_id
                    );

                    $stokSekarang = max(
                        0,
                        (int) ($produk->stok?->quantity ?? 0)
                    );

                    // Hitung kebutuhan agar stok
                    // kembali di atas batas minimum.
                    $kekurangan = max(
                        1,
                        (int) $produk->min_stock
                            + 1
                            - $stokSekarang
                    );

                    // Konversi kebutuhan stok
                    // menjadi jumlah kemasan Supplier.
                    $isiKemasan = max(
                        1,
                        (int) $barang->pack_quantity
                    );

                    $jumlahKemasan = min(
                        10000,
                        intdiv(
                            $kekurangan + $isiKemasan - 1,
                            $isiKemasan
                        )
                    );

                    return [
                        'supplier_item_id' =>
                            (int) $barang->id,

                        'quantity' => $jumlahKemasan,
                    ];
                }
            )
            ->values()
            ->all();

        if ($barangDisarankan === []) {
            return;
        }

        // Isi form dengan rekomendasi.
        // Belum membuat transaksi apa pun.
        $this->form->fill([
            'notes' => null,
            'items' => $barangDisarankan,
        ]);
    }

    protected function handleRecordCreation(
        array $data
    ): Model {
        $pengguna = auth()->user();

        abort_unless(
            $pengguna instanceof User,
            403
        );

        return app(BuatPesananRestok::class)->jalankan(
            $data,
            $pengguna
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pesanan restok berhasil diajukan.';
    }
}
