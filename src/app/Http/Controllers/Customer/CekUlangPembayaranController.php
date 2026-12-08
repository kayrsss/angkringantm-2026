<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Pembayaran\SinkronkanStatusMidtrans;
use Illuminate\Http\JsonResponse;
use Throwable;
use UnexpectedValueException;

class CekUlangPembayaranController extends Controller
{
    public function __invoke(
        string $nomor,
        SinkronkanStatusMidtrans $sinkronisasi
    ): JsonResponse {
        $pesanan = Pesanan::query()
            ->where('number', $nomor)
            ->firstOrFail();

        $pembayaran = $pesanan->riwayatPembayaran()
            ->orderByDesc('id')
            ->firstOrFail();

        if ($pembayaran->method !== Pembayaran::METODE_QRIS) {
            return response()->json([
                'message' => 'Metode pembayaran tidak sesuai.',
            ], 422);
        }

        try {
            $hasil = $sinkronisasi->jalankan($pembayaran);
        } catch (UnexpectedValueException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Identitas pembayaran tidak cocok.',
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' =>
                    'Midtrans belum dapat dihubungi. Coba lagi nanti.',
            ], 503);
        }

        if ($hasil === 'konflik') {
            return response()->json([
                'message' =>
                    'Status pembayaran perlu diperiksa kasir.',
            ], 409);
        }

        // Ambil status database terbaru setelah sinkronisasi.
        $pesanan->refresh();
        $pembayaran->refresh();

        return response()->json([
            'message' => $hasil === 'menunggu'
                ? 'Pembayaran belum dikonfirmasi Midtrans.'
                : 'Status pembayaran berhasil diperiksa.',

            'hasil' => $hasil,

            'status_pembayaran' => $pembayaran->status,

            'label_pembayaran' =>
                Pembayaran::labelStatus(
                    (string) $pembayaran->status
                ),

            'status_pesanan' => $pesanan->status,

            'label_pesanan' =>
                Pesanan::labelStatus(
                    (string) $pesanan->status
                ),

            'berhasil' =>
                $pembayaran->status === Pembayaran::BERHASIL
                && $pesanan->sudahDibayar(),

            'kedaluwarsa' =>
                $pembayaran->status === Pembayaran::KEDALUWARSA
                || $pesanan->status === Pesanan::KEDALUWARSA,

            'gagal' =>
                $pembayaran->status === Pembayaran::GAGAL
                || $pesanan->status === Pesanan::DIBATALKAN,
        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }
}
