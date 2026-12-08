<?php

namespace App\Services\Laporan;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RincianPesanan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class LaporanPenjualan
{
    /**
     * Menghitung laporan penjualan berdasarkan periode pembayaran.
     *
     * Filter kategori dan produk bersifat opsional.
     *
     * Hanya pesanan selesai dengan pembayaran berhasil
     * yang dihitung.
     */
    public function hitung(
        CarbonInterface $tanggalMulai,
        CarbonInterface $tanggalSelesai,
        ?int $kategoriId = null,
        ?int $produkId = null
    ): array {
        $timezone = (string) config(
            'app.timezone',
            'UTC'
        );

        $mulai = CarbonImmutable::instance(
            $tanggalMulai
        )->setTimezone($timezone);

        $selesai = CarbonImmutable::instance(
            $tanggalSelesai
        )->setTimezone($timezone);

        if ($mulai->greaterThan($selesai)) {
            throw new InvalidArgumentException(
                'Tanggal mulai tidak boleh melebihi tanggal selesai.'
            );
        }

        $awalPeriode = $mulai->format('Y-m-d H:i:s');
        $akhirPeriode = $selesai->format('Y-m-d H:i:s');

        /*
         * Query pesanan yang memenuhi syarat laporan.
         */
        $pesananValid = $this->filterPesananValid(
            Pesanan::query(),
            $awalPeriode,
            $akhirPeriode
        );

        /*
         * Ambil rincian dari pesanan yang valid.
         *
         * Riwayat produk menggunakan data order_items,
         * termasuk harga dan nama saat transaksi.
         */
        $rincianValid = RincianPesanan::query()
            ->whereHas(
                'pesanan',
                function (Builder $query) use (
                    $awalPeriode,
                    $akhirPeriode
                ): void {
                    $this->filterPesananValid(
                        $query,
                        $awalPeriode,
                        $akhirPeriode
                    );
                }
            );

        /*
         * Filter kategori menggunakan category_id pada
         * produk, termasuk produk yang soft deleted.
         */
        if ($kategoriId !== null) {
            $rincianValid->whereIn(
                'product_id',
                Produk::withTrashed()
                    ->where(
                        'category_id',
                        $kategoriId
                    )
                    ->select('id')
            );
        }

        /*
         * Filter produk berdasarkan product_id.
         */
        if ($produkId !== null) {
            $rincianValid->where(
                'product_id',
                $produkId
            );
        }

        $menggunakanFilterProduk =
            $kategoriId !== null
            || $produkId !== null;

        /*
         * Tanpa filter produk:
         * omzet berasal dari total_amount pesanan.
         *
         * Dengan filter kategori/produk:
         * omzet hanya berasal dari item yang sesuai.
         */
        if ($menggunakanFilterProduk) {
            $jumlahPesanan = (int) (
                clone $rincianValid
            )
                ->distinct('order_id')
                ->count('order_id');

            $totalOmzet = (int) (
                clone $rincianValid
            )->sum('line_total');
        } else {
            $jumlahPesanan = (int) (
                clone $pesananValid
            )->count();

            $totalOmzet = (int) (
                clone $pesananValid
            )->sum('total_amount');
        }

        $rataRataPesanan = $jumlahPesanan > 0
            ? round(
                $totalOmzet / $jumlahPesanan,
                2
            )
            : 0;

        /*
         * Produk terlaris berdasarkan jumlah unit
         * yang terjual pada periode dan filter.
         */
        $produkTerlaris = (
            clone $rincianValid
        )
            ->select([
                'product_id',
                'product_name',
            ])
            ->selectRaw(
                'SUM(quantity) AS jumlah_terjual'
            )
            ->selectRaw(
                'SUM(line_total) AS total_penjualan'
            )
            ->groupBy(
                'product_id',
                'product_name'
            )
            ->orderByDesc('jumlah_terjual')
            ->limit(10)
            ->get()
            ->map(
                function (RincianPesanan $item): array {
                    return [
                        'product_id' =>
                            (int) $item->product_id,

                        'nama_produk' =>
                            (string) $item->product_name,

                        'jumlah_terjual' =>
                            (int) $item->jumlah_terjual,

                        'total_penjualan' =>
                            (int) $item->total_penjualan,
                    ];
                }
            )
            ->all();

        return [
            'total_omzet' => $totalOmzet,

            'jumlah_pesanan' => $jumlahPesanan,

            'rata_rata_pesanan' => $rataRataPesanan,

            'produk_terlaris' => $produkTerlaris,
        ];
    }

    /**
     * Aturan transaksi sah untuk laporan:
     *
     * 1. Pesanan berstatus selesai.
     * 2. Memiliki pembayaran berhasil.
     * 3. Waktu pembayaran berada dalam periode.
     */
    private function filterPesananValid(
        Builder $query,
        string $awalPeriode,
        string $akhirPeriode
    ): Builder {
        return $query
            ->where(
                'status',
                Pesanan::SELESAI
            )
            ->whereHas(
                'riwayatPembayaran',
                function (Builder $pembayaran) use (
                    $awalPeriode,
                    $akhirPeriode
                ): void {
                    $pembayaran
                        ->where(
                            'status',
                            Pembayaran::BERHASIL
                        )
                        ->whereNotNull('paid_at')
                        ->whereBetween(
                            'paid_at',
                            [
                                $awalPeriode,
                                $akhirPeriode,
                            ]
                        );
                }
            );
    }
}
