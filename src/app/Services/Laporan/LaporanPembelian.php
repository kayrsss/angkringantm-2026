<?php

namespace App\Services\Laporan;

use App\Models\PenerimaanBarang;
use App\Models\PesananRestok;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use LogicException;

class LaporanPembelian
{
    /**
     * Menghitung laporan pembelian berdasarkan periode.
     *
     * Nilai pesanan dan nilai barang diterima
     * dihitung secara terpisah.
     *
     * Nilai barang diterima bukan bukti bahwa
     * pembayaran kepada Supplier sudah dilakukan.
     */
    public function hitung(
        CarbonImmutable $mulai,
        CarbonImmutable $selesai,
        ?int $supplierId = null
    ): array {
        if ($mulai->greaterThan($selesai)) {
            throw new InvalidArgumentException(
                'Tanggal mulai tidak boleh melebihi tanggal selesai.'
            );
        }

        if ($supplierId !== null && $supplierId < 1) {
            throw new InvalidArgumentException(
                'Supplier tidak valid.'
            );
        }

        /*
         * Ambil pesanan restok berdasarkan
         * tanggal pengajuan.
         */
        $queryPesanan = PesananRestok::query()
            ->with('pemasok')
            ->whereNotNull('submitted_at')
            ->whereBetween('submitted_at', [
                $mulai,
                $selesai,
            ]);

        if ($supplierId !== null) {
            $queryPesanan->where(
                'supplier_id',
                $supplierId
            );
        }

        $pesanan = $queryPesanan
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        /*
         * Ambil dokumen penerimaan berdasarkan
         * tanggal barang benar-benar diterima.
         *
         * Pesanan lama yang barangnya baru tiba
         * dalam periode ini tetap dihitung.
         */
        $queryPenerimaan = PenerimaanBarang::query()
            ->with([
                'pesananRestok.pemasok',
                'rincian.rincianPesananRestok',
            ])
            ->whereBetween('received_at', [
                $mulai,
                $selesai,
            ]);

        if ($supplierId !== null) {
            $queryPenerimaan->whereHas(
                'pesananRestok',
                function (Builder $query) use (
                    $supplierId
                ): void {
                    $query->where(
                        'supplier_id',
                        $supplierId
                    );
                }
            );
        }

        $penerimaan = $queryPenerimaan
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->get();

        /*
         * Ringkasan nilai pesanan restok.
         *
         * Nilai seluruh pengajuan tetap dicatat.
         * Nilai aktif mengecualikan pesanan
         * yang ditolak atau dibatalkan.
         */
        $nilaiSeluruhPesanan = 0;
        $nilaiPesananAktif = 0;

        $daftarPesanan = [];

        foreach ($pesanan as $item) {
            $nominal = (int) $item->total_amount;

            $nilaiSeluruhPesanan += $nominal;

            $dibatalkanAtauDitolak = in_array(
                $item->status,
                [
                    PesananRestok::DITOLAK,
                    PesananRestok::DIBATALKAN,
                ],
                true
            );

            if (! $dibatalkanAtauDitolak) {
                $nilaiPesananAktif += $nominal;
            }

            $daftarPesanan[] = [
                'id' => (int) $item->id,

                'nomor' => (string) $item->number,

                'supplier_id' =>
                    (int) $item->supplier_id,

                'supplier' =>
                    (string) (
                        $item->pemasok?->name
                        ?? 'Supplier #' . $item->supplier_id
                    ),

                'tanggal' =>
                    $item->submitted_at?->toDateTimeString(),

                'status' => (string) $item->status,

                'label_status' =>
                    PesananRestok::labelStatus(
                        (string) $item->status
                    ),

                'nominal' => $nominal,

                'termasuk_nilai_aktif' =>
                    ! $dibatalkanAtauDitolak,
            ];
        }

        /*
         * Ringkasan penerimaan barang.
         *
         * Gunakan quantity pada goods_receipt_items,
         * bukan received_quantity kumulatif.
         */
        $nilaiBarangDiterima = 0;
        $jumlahKemasanDiterima = 0;

        $daftarPenerimaan = [];

        foreach ($penerimaan as $dokumen) {
            $pesananAsal = $dokumen->pesananRestok;

            if ($pesananAsal === null) {
                throw new LogicException(
                    'Penerimaan barang tidak memiliki pesanan restok.'
                );
            }

            $nilaiDokumen = 0;
            $jumlahKemasanDokumen = 0;
            $daftarBarang = [];

            foreach ($dokumen->rincian as $barang) {
                $rincianPesanan =
                    $barang->rincianPesananRestok;

                if ($rincianPesanan === null) {
                    throw new LogicException(
                        'Rincian penerimaan tidak memiliki ' .
                        'rincian pesanan restok.'
                    );
                }

                $jumlah = (int) $barang->quantity;

                $hargaSatuan =
                    (int) $rincianPesanan->unit_price;

                if ($jumlah < 1 || $hargaSatuan < 0) {
                    throw new LogicException(
                        'Data jumlah atau harga penerimaan tidak valid.'
                    );
                }

                /*
                 * Harga menggunakan snapshot
                 * saat pesanan restok dibuat.
                 */
                $subtotal = $jumlah * $hargaSatuan;

                $nilaiDokumen += $subtotal;

                $jumlahKemasanDokumen += $jumlah;

                $daftarBarang[] = [
                    'restock_order_item_id' =>
                        (int) $rincianPesanan->id,

                    'nama_barang' =>
                        (string) $rincianPesanan->product_name,

                    'supplier_sku' =>
                        $rincianPesanan->supplier_sku,

                    'jumlah_kemasan' => $jumlah,

                    'harga_satuan' => $hargaSatuan,

                    'subtotal' => $subtotal,
                ];
            }

            $nilaiBarangDiterima += $nilaiDokumen;

            $jumlahKemasanDiterima +=
                $jumlahKemasanDokumen;

            $daftarPenerimaan[] = [
                'id' => (int) $dokumen->id,

                'nomor' => (string) $dokumen->number,

                'tanggal' =>
                    $dokumen->received_at?->toDateTimeString(),

                'nomor_pesanan' =>
                    (string) $pesananAsal->number,

                'supplier_id' =>
                    (int) $pesananAsal->supplier_id,

                'supplier' =>
                    (string) (
                        $pesananAsal->pemasok?->name
                        ?? 'Supplier #' .
                            $pesananAsal->supplier_id
                    ),

                'jumlah_jenis_barang' =>
                    count($daftarBarang),

                'jumlah_kemasan' =>
                    $jumlahKemasanDokumen,

                'nilai_diterima' => $nilaiDokumen,

                'barang' => $daftarBarang,
            ];
        }

        /*
         * Hasil laporan digunakan oleh
         * halaman Filament Admin.
         *
         * Tidak ada perubahan database.
         */
        return [
            'periode' => [
                'mulai' => $mulai->format('Y-m-d'),
                'selesai' => $selesai->format('Y-m-d'),
                'supplier_id' => $supplierId,
            ],

            'ringkasan' => [
                'jumlah_pesanan' =>
                    count($daftarPesanan),

                'nilai_seluruh_pesanan' =>
                    $nilaiSeluruhPesanan,

                'nilai_pesanan_aktif' =>
                    $nilaiPesananAktif,

                'jumlah_penerimaan' =>
                    count($daftarPenerimaan),

                'jumlah_kemasan_diterima' =>
                    $jumlahKemasanDiterima,

                'nilai_barang_diterima' =>
                    $nilaiBarangDiterima,
            ],

            'pesanan' => $daftarPesanan,

            'penerimaan' => $daftarPenerimaan,
        ];
    }
}
