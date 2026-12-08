<?php

namespace App\Actions\Pesanan;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Pembayaran\SinkronkanStatusMidtrans;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class KedaluwarsakanPesanan
{
    public function __construct(
        private readonly SinkronkanStatusMidtrans $sinkronisasi
    ) {
    }

    public function jalankan(int $batas = 100): int
    {
        if ($batas < 1 || $batas > 1000) {
            throw new InvalidArgumentException(
                'Batas harus antara 1 sampai 1000.'
            );
        }

        /*
         * Cari pesanan yang sudah melewati
         * batas waktu pembayaran.
         *
         * Tidak langsung mengubah status karena
         * pembayaran mungkin sudah berhasil
         * di Midtrans tetapi webhook terlambat.
         */
        $ids = Pesanan::query()
            ->menungguPembayaran()
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', now())
            ->orderBy('id')
            ->limit($batas)
            ->pluck('id');

        $jumlahBerhasil = 0;

        foreach ($ids as $id) {
            /*
             * Ambil pembayaran paling baru
             * untuk menentukan apakah transaksi
             * sudah terhubung ke Midtrans.
             */
            $pesanan = Pesanan::query()
                ->whereKey($id)
                ->first();

            if (
                $pesanan === null
                || $pesanan->status !==
                    Pesanan::MENUNGGU_PEMBAYARAN
                || $pesanan->payment_expires_at === null
                || $pesanan->payment_expires_at->isFuture()
            ) {
                continue;
            }

            $pembayaranTerakhir = $pesanan
                ->riwayatPembayaran()
                ->orderByDesc('id')
                ->first();

            $terhubungGateway = $pembayaranTerakhir !== null
                && (
                    $pembayaranTerakhir->provider !== null
                    || $pembayaranTerakhir
                        ->provider_transaction_id !== null
                    || $pembayaranTerakhir->qr_string !== null
                    || $pembayaranTerakhir->qr_image_url !== null
                );

            /*
             * Jika pembayaran sudah terhubung
             * dengan gateway, jangan langsung
             * kedaluwarsakan secara lokal.
             *
             * Periksa status resmi Midtrans.
             */
            if ($terhubungGateway) {
                try {
                    $hasil = $this->sinkronisasi->jalankan(
                        $pembayaranTerakhir
                    );

                    /*
                     * SinkronkanStatusMidtrans akan
                     * memperbarui pembayaran dan pesanan
                     * dalam database transaction.
                     *
                     * Jika settlement:
                     *   Pesanan menjadi Dibuat.
                     *
                     * Jika expire:
                     *   Pesanan menjadi Kedaluwarsa.
                     *
                     * Jika pending:
                     *   Pesanan tetap menunggu.
                     */
                    if ($hasil === 'diperbarui') {
                        $sudahKedaluwarsa = Pesanan::query()
                            ->whereKey($id)
                            ->where(
                                'status',
                                Pesanan::KEDALUWARSA
                            )
                            ->exists();

                        if ($sudahKedaluwarsa) {
                            $jumlahBerhasil++;
                        }
                    }
                } catch (Throwable $exception) {
                    /*
                     * Jika Midtrans tidak dapat
                     * dihubungi, jangan melepaskan
                     * reservasi stok berdasarkan
                     * asumsi waktu lokal.
                     *
                     * Simpan error di log Laravel.
                     * Pesanan tetap dapat diperiksa
                     * pada eksekusi scheduler berikutnya.
                     */
                    report($exception);
                }

                continue;
            }

            /*
             * Pembayaran yang belum terhubung
             * ke gateway dapat dikedaluwarsakan
             * secara lokal.
             *
             * Tetap gunakan database transaction
             * dan lock untuk menghindari race condition.
             */
            $berhasil = DB::transaction(
                function () use ($id): bool {
                    $pesanan = Pesanan::query()
                        ->whereKey($id)
                        ->lockForUpdate()
                        ->first();

                    if (
                        $pesanan === null
                        || $pesanan->status !==
                            Pesanan::MENUNGGU_PEMBAYARAN
                    ) {
                        return false;
                    }

                    if (
                        $pesanan->payment_expires_at === null
                        || $pesanan->payment_expires_at
                            ->greaterThan(now())
                    ) {
                        return false;
                    }

                    $pembayarans = $pesanan
                        ->riwayatPembayaran()
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    /*
                     * Periksa ulang semua pembayaran.
                     *
                     * Jangan membatalkan pesanan jika
                     * terdapat pembayaran berhasil
                     * atau pembayaran yang sudah
                     * terhubung dengan Midtrans.
                     */
                    foreach ($pembayarans as $pembayaran) {
                        if (
                            $pembayaran->status ===
                                Pembayaran::BERHASIL
                            || $pembayaran->provider !== null
                            || $pembayaran
                                ->provider_transaction_id !== null
                            || $pembayaran->qr_string !== null
                            || $pembayaran->qr_image_url !== null
                        ) {
                            return false;
                        }
                    }

                    /*
                     * Kedaluwarsakan pembayaran lokal
                     * yang masih menunggu.
                     */
                    foreach ($pembayarans as $pembayaran) {
                        if (
                            $pembayaran->status ===
                            Pembayaran::MENUNGGU
                        ) {
                            $pembayaran->status =
                                Pembayaran::KEDALUWARSA;

                            $pembayaran->save();
                        }
                    }

                    /*
                     * Sesuai PRD Opsi B:
                     *
                     * Reservasi stok tidak perlu
                     * dikurangi secara manual.
                     *
                     * KetersediaanStok hanya menghitung
                     * pesanan dengan status aktif.
                     *
                     * Ketika status menjadi Kedaluwarsa,
                     * reservasi otomatis tidak dihitung.
                     *
                     * Stok fisik tidak berubah.
                     */
                    $pesanan->status =
                        Pesanan::KEDALUWARSA;

                    $pesanan->save();

                    return true;
                },
                3
            );

            if ($berhasil) {
                $jumlahBerhasil++;
            }
        }

        return $jumlahBerhasil;
    }
}
