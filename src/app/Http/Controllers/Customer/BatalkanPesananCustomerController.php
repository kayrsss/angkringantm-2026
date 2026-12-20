<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\RiwayatAktivitas;
use App\Services\Pembayaran\BatalkanTransaksiMidtrans;
use App\Services\Pembayaran\SinkronkanStatusMidtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class BatalkanPesananCustomerController extends Controller
{
    public function __invoke(
        Request $request,
        BatalkanTransaksiMidtrans $pembatalan,
        SinkronkanStatusMidtrans $sinkronisasi,
        string $nomor
    ): JsonResponse {
        /*
         * 1. Ambil pesanan dan verifikasi session Customer.
         */
        $pesanan = Pesanan::query()
            ->where('number', $nomor)
            ->firstOrFail();

        $kunciSession = 'pembatalan_customer.' . $nomor;

        $idSession = $request->session()->get($kunciSession);

        abort_unless(
            is_int($idSession)
            && $idSession === (int) $pesanan->getKey(),
            403,
            'Kamu tidak memiliki akses untuk membatalkan pesanan ini.'
        );

        /*
         * 2. Gunakan pembayaran terbaru.
         */
        $pembayaran = $pesanan
            ->riwayatPembayaran()
            ->orderByDesc('id')
            ->firstOrFail();

        if (
            $pesanan->status !== Pesanan::MENUNGGU_PEMBAYARAN
            || $pembayaran->status !== Pembayaran::MENUNGGU
        ) {
            return response()->json([
                'message' => 'Status pesanan sudah berubah.',
                'berhasil' => false,
            ], 409);
        }

        /*
         * 3. Minta Midtrans menghentikan transaksi.
         *
         * Hasil:
         * cancel, expire, atau sudah_terminal.
         */
        $hasilPembatalan = null;

        try {
            $hasilPembatalan = $pembatalan->jalankan(
                $pembayaran
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        /*
         * 4. Selalu verifikasi status resmi Midtrans.
         */
        try {
            $sinkronisasi->jalankan($pembayaran);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' =>
                    'Status pembayaran belum dapat diverifikasi. '
                    . 'Silakan cek ulang pembayaran.',
                'berhasil' => false,
            ], 503);
        }

        /*
         * 5. Jika fallback Expire berhasil karena
         * permintaan Customer, catat pesanan
         * sebagai Dibatalkan.
         *
         * Pembayaran tetap Kedaluwarsa karena
         * itulah status sebenarnya di Midtrans.
         *
         * Perubahan status terminal lokal ini
         * hanya berlaku untuk hasil fallback
         * yang terkonfirmasi pada request ini.
         */
        if ($hasilPembatalan === 'expire') {
            try {
                DB::transaction(function () use (
                    $pesanan,
                    $pembayaran,
                    $nomor
                ): void {
                    $pesananTerkunci = Pesanan::query()
                        ->whereKey($pesanan->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    $bayarTerkunci = Pembayaran::query()
                        ->whereKey($pembayaran->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    /*
                     * Pastikan transaksi yang
                     * akan diperbarui masih sama.
                     */
                    $idPembayaranTerakhir = Pembayaran::query()
                        ->where('order_id', $pesananTerkunci->id)
                        ->orderByDesc('id')
                        ->value('id');

                    $adaPembayaranBerhasil = Pembayaran::query()
                        ->where('order_id', $pesananTerkunci->id)
                        ->where('status', Pembayaran::BERHASIL)
                        ->exists();

                    if (
                        $pesananTerkunci->number !== $nomor
                        || (int) $bayarTerkunci->order_id
                            !== (int) $pesananTerkunci->id
                        || (int) $idPembayaranTerakhir
                            !== (int) $bayarTerkunci->id
                        || $bayarTerkunci->reference
                            !== $pembayaran->reference
                        || $bayarTerkunci->provider_transaction_id
                            !== $pembayaran->provider_transaction_id
                        || $bayarTerkunci->provider !== 'midtrans'
                        || (int) $bayarTerkunci->amount
                            !== (int) $pesananTerkunci->total_amount
                        || $bayarTerkunci->status
                            !== Pembayaran::KEDALUWARSA
                        || $pesananTerkunci->status
                            !== Pesanan::KEDALUWARSA
                        || $pesananTerkunci->paid_at !== null
                        || $bayarTerkunci->paid_at !== null
                        || $adaPembayaranBerhasil
                    ) {
                        return;
                    }

                    /*
                     * Midtrans sudah diverifikasi Expire.
                     * Alasan berakhirnya pesanan adalah
                     * pembatalan yang diminta Customer.
                     */
                    $pesananTerkunci->update([
                        'status' => Pesanan::DIBATALKAN,
                        'cancelled_at' => now(),
                    ]);

                    /*
                     * Status pembayaran tidak diubah.
                     * Catat alasan teknisnya.
                     */
                    $bayarTerkunci->update([
                        'failure_reason' =>
                            'Pembatalan oleh Customer '
                            . 'melalui Midtrans Expire.',
                    ]);

                    /*
                     * Simpan riwayat agar dapat
                     * dibedakan dari expiry otomatis.
                     */
                    RiwayatAktivitas::create([
                        'user_id' => null,
                        'action' =>
                            'customer_cancel_via_midtrans_expire',
                        'entity_type' => 'order',
                        'entity_id' => $pesananTerkunci->id,
                        'before' => [
                            'order_status' =>
                                Pesanan::KEDALUWARSA,
                            'payment_status' =>
                                Pembayaran::KEDALUWARSA,
                        ],
                        'after' => [
                            'order_status' =>
                                Pesanan::DIBATALKAN,
                            'payment_status' =>
                                Pembayaran::KEDALUWARSA,
                            'payment_reference' =>
                                $bayarTerkunci->reference,
                            'reason' =>
                                'customer_cancel_fallback_expire',
                        ],
                        'ip_address' => request()->ip(),
                    ]);
                }, 3);
            } catch (Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' =>
                        'Transaksi sudah dihentikan Midtrans, '
                        . 'tetapi status pesanan belum berhasil '
                        . 'diperbarui. Silakan cek ulang.',
                    'berhasil' => false,
                ], 503);
            }
        }

        /*
         * 6. Baca ulang status database.
         */
        $pesanan->refresh();
        $pembayaran->refresh();

        /*
         * 7. Pesanan berhasil dibatalkan.
         *
         * Pembayaran bisa Gagal (Cancel)
         * atau Kedaluwarsa (fallback Expire).
         */
        if (
            $pesanan->status === Pesanan::DIBATALKAN
            && in_array(
                $pembayaran->status,
                [
                    Pembayaran::GAGAL,
                    Pembayaran::KEDALUWARSA,
                ],
                true
            )
        ) {
            $request->session()->forget($kunciSession);

            return response()->json([
                'message' =>
                    'Pesanan berhasil dibatalkan. '
                    . 'Reservasi stok telah dilepaskan.',
                'status_pesanan' => Pesanan::DIBATALKAN,
                'status_pembayaran' => $pembayaran->status,
                'berhasil' => true,
            ]);
        }

        /*
         * 8. Transaksi kedaluwarsa secara alami
         * atau sudah terminal sebelum fallback.
         */
        if (
            $pesanan->status === Pesanan::KEDALUWARSA
            && $pembayaran->status === Pembayaran::KEDALUWARSA
        ) {
            $request->session()->forget($kunciSession);

            return response()->json([
                'message' => 'QRIS sudah kedaluwarsa.',
                'status_pesanan' => Pesanan::KEDALUWARSA,
                'status_pembayaran' => Pembayaran::KEDALUWARSA,
                'berhasil' => true,
            ]);
        }

        /*
         * 9. Pembayaran berhasil.
         * Jangan membatalkan pesanan.
         */
        if (
            $pembayaran->status === Pembayaran::BERHASIL
            || $pesanan->sudahDibayar()
        ) {
            return response()->json([
                'message' =>
                    'Pembayaran sudah berhasil. '
                    . 'Pesanan tidak dapat dibatalkan.',
                'berhasil' => false,
            ], 409);
        }

        /*
         * 10. Midtrans belum mengonfirmasi
         * hasil akhir pembatalan.
         */
        return response()->json([
            'message' =>
                'Pembatalan belum dikonfirmasi Midtrans. '
                . 'Silakan cek ulang pembayaran.',
            'berhasil' => false,
        ], $hasilPembatalan === null ? 503 : 202);
    }
}
