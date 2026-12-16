<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatAktivitas;
use App\Models\Stok;
use App\Services\Pembayaran\MidtransQris;
use App\Services\Pembayaran\SinkronkanStatusMidtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class BuatUlangQrisController extends Controller
{
    public function __invoke(
        Request $request,
        string $nomor,
        SinkronkanStatusMidtrans $sinkronisasi,
        MidtransQris $midtrans
    ): JsonResponse|RedirectResponse {
        $pesanan = Pesanan::query()
            ->where('number', $nomor)
            ->firstOrFail();

        $pembayaranTerakhir = $pesanan
            ->riwayatPembayaran()
            ->orderByDesc('id')
            ->firstOrFail();

        if ($pembayaranTerakhir->method !== Pembayaran::METODE_QRIS) {
            return $this->gagal(
                'Metode pembayaran pesanan tidak sesuai.',
                422
            );
        }

        // Jika QR masih aktif, Customer tidak boleh
        // membuat QRIS kedua.
        if (
            $pesanan->status === Pesanan::MENUNGGU_PEMBAYARAN
            && $pembayaranTerakhir->status === Pembayaran::MENUNGGU
        ) {
            if ($pembayaranTerakhir->expires_at?->isFuture()) {
                return $this->gagal(
                    'QRIS masih aktif. Gunakan QRIS yang tersedia.',
                    409
                );
            }

            // Countdown habis tidak otomatis berarti
            // pembayaran telah kedaluwarsa di Midtrans.
            try {
                $hasil = $sinkronisasi->jalankan(
                    $pembayaranTerakhir
                );
            } catch (Throwable $exception) {
                report($exception);

                return $this->gagal(
                    'Belum dapat memastikan status dari Midtrans. ' .
                    'Coba Cek Ulang Pembayaran terlebih dahulu.',
                    503
                );
            }

            if ($hasil === 'konflik') {
                return $this->gagal(
                    'Status pembayaran perlu diperiksa kasir.',
                    409
                );
            }

            $pesanan->refresh();
            $pembayaranTerakhir->refresh();
        }

        if (
            $pesanan->status !== Pesanan::KEDALUWARSA
            || $pembayaranTerakhir->status !== Pembayaran::KEDALUWARSA
        ) {
            return $this->gagal(
                'QRIS baru belum dapat diterbitkan. ' .
                'Pastikan pembayaran sebelumnya benar-benar kedaluwarsa.',
                409
            );
        }

        try {
            $pembayaranBaru = DB::transaction(function () use (
                $pesanan
            ): Pembayaran {
                $rincian = $pesanan->rincian()
                    ->get([
                        'product_id',
                        'quantity',
                    ]);

                if ($rincian->isEmpty()) {
                    throw ValidationException::withMessages([
                        'payment' => 'Rincian pesanan tidak ditemukan.',
                    ]);
                }

                $jumlahPerProduk = $rincian
                    ->groupBy('product_id')
                    ->map(
                        fn ($baris): int =>
                            (int) $baris->sum('quantity')
                    );

                $productIds = $jumlahPerProduk
                    ->keys()
                    ->map(fn ($id): int => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                if (
                    empty($productIds)
                    || in_array(0, $productIds, true)
                ) {
                    throw ValidationException::withMessages([
                        'payment' => 'Produk pesanan tidak valid.',
                    ]);
                }

                // Lock produk dan stok untuk mencegah
                // dua Customer mengambil stok yang sama.
                $produk = Produk::query()
                    ->availableForMenu()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($produk->count() !== count($productIds)) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            'Ada menu yang sudah tidak tersedia.',
                    ]);
                }

                $stok = Stok::query()
                    ->whereIn('product_id', $productIds)
                    ->orderBy('product_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                $statusReservasi = [
                    Pesanan::MENUNGGU_PEMBAYARAN,
                    Pesanan::DIBUAT,
                    Pesanan::DITERIMA,
                    Pesanan::DIPROSES,
                    Pesanan::DIBAYAR,
                    Pesanan::SIAP_DIANTAR,
                ];

                $reservasi = DB::table('order_items')
                    ->join(
                        'orders',
                        'orders.id',
                        '=',
                        'order_items.order_id'
                    )
                    ->whereIn(
                        'order_items.product_id',
                        $productIds
                    )
                    ->whereIn(
                        'orders.status',
                        $statusReservasi
                    )
                    ->select([
                        'order_items.product_id',
                        'order_items.quantity',
                    ])
                    ->get()
                    ->groupBy('product_id')
                    ->map(
                        fn ($baris): int =>
                            (int) $baris->sum('quantity')
                    );

                // Baca ulang status setelah mendapatkan lock.
                // Ini mencegah request ganda membuat
                // dua QRIS baru.
                $pesananTerkunci = Pesanan::query()
                    ->whereKey($pesanan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $pembayaranLama = $pesananTerkunci
                    ->riwayatPembayaran()
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $pesananTerkunci->status !== Pesanan::KEDALUWARSA
                    || $pembayaranLama->status !== Pembayaran::KEDALUWARSA
                ) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            'Status pesanan telah berubah. Muat ulang halaman.',
                    ]);
                }

                if (
                    $pesananTerkunci->riwayatPembayaran()
                        ->where('status', Pembayaran::BERHASIL)
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            'Sudah terdapat pembayaran berhasil untuk pesanan ini.',
                    ]);
                }

                foreach ($jumlahPerProduk as $productId => $jumlah) {
                    $stokFisik = (int) (
                        $stok->get((int) $productId)?->quantity ?? 0
                    );

                    $jumlahDipesan = (int) $reservasi->get(
                        $productId,
                        0
                    );

                    $tersedia = max(
                        0,
                        $stokFisik - $jumlahDipesan
                    );

                    if ($jumlah < 1 || $jumlah > $tersedia) {
                        throw ValidationException::withMessages([
                            'payment' =>
                                'Stok untuk menu #' . $productId .
                                ' tidak mencukupi. Tersedia: ' .
                                $tersedia . '.',
                        ]);
                    }
                }

                $waktuKedaluwarsa = now()->addMinutes(15);

                // Referensi Midtrans HARUS berbeda
                // dari percobaan pembayaran sebelumnya.
                $pembayaranBaru = $pesananTerkunci
                    ->riwayatPembayaran()
                    ->create([
                        'reference' =>
                            'PAY-' . (string) Str::ulid(),

                        'method' => Pembayaran::METODE_QRIS,
                        'status' => Pembayaran::MENUNGGU,
                        'amount' =>
                            (int) $pesananTerkunci->total_amount,
                        'currency' => 'IDR',
                        'expires_at' => $waktuKedaluwarsa,
                    ]);

                // Pesanan yang tadi expired kembali
                // menunggu pembayaran untuk percobaan baru.
                // Tahapan Admin tetap hanya:
                // Dibuat -> Diterima -> Diproses -> Selesai.
                $pesananTerkunci->update([
                    'status' => Pesanan::MENUNGGU_PEMBAYARAN,
                    'payment_expires_at' => $waktuKedaluwarsa,
                ]);

                RiwayatAktivitas::create([
                    'user_id' => null,
                    'action' => 'payment_retry',
                    'entity_type' => 'order',
                    'entity_id' => $pesananTerkunci->id,
                    'before' => [
                        'status' => Pesanan::KEDALUWARSA,
                        'payment_reference' =>
                            $pembayaranLama->reference,
                    ],
                    'after' => [
                        'status' =>
                            Pesanan::MENUNGGU_PEMBAYARAN,
                        'payment_reference' =>
                            $pembayaranBaru->reference,
                    ],
                    'ip_address' => request()->ip(),
                ]);

                return $pembayaranBaru;
            }, 3);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->gagal(
                'QRIS baru belum dapat dipersiapkan. Coba lagi nanti.',
                503
            );
        }

        /*
         * Hubungi Midtrans di luar transaksi database.
         *
         * Sandbox menghasilkan QRIS dan Deeplink baru.
         * Production tetap menggunakan QRIS.
         */
        try {
            /*
             * Callback mengarahkan Customer kembali
             * ke halaman pembayaran setelah simulasi.
             *
             * Callback bukan bukti pembayaran berhasil.
             */
            $urlPembayaran = route(
                'customer.pembayaran',
                [
                    'nomor' => $pesanan->number,
                ]
            );

            $hasilQris = $midtrans->buatQris(
                (string) $pembayaranBaru->reference,
                (int) $pembayaranBaru->amount,
                $pembayaranBaru->created_at,
                $urlPembayaran
            );

            DB::transaction(function () use (
                $pembayaranBaru,
                $hasilQris
            ): void {
                $pembayaran = Pembayaran::query()
                    ->whereKey($pembayaranBaru->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                /*
                 * Simpan QRIS dan Deeplink baru.
                 *
                 * Status tetap menunggu sampai
                 * pembayaran diverifikasi Midtrans.
                 */
                $pembayaran->update([
                    'provider' =>
                        $hasilQris['provider'],

                    'provider_transaction_id' =>
                        $hasilQris['provider_transaction_id'],

                    'qr_image_url' =>
                        $hasilQris['qr_image_url'],

                    'deeplink_url' =>
                        $hasilQris['deeplink_url'] ?? null,

                    'qr_string' =>
                        $hasilQris['qr_string'],
                ]);
            }, 3);
        } catch (Throwable $exception) {
            report($exception);

            // Jangan membuat transaksi pengganti otomatis.
            // Midtrans mungkin sudah menerima charge
            // meskipun respons jaringan gagal.
            return $this->gagal(
                'Percobaan pembayaran baru sudah tercatat, ' .
                'tetapi penerbitan QRIS belum dapat dipastikan. ' .
                'Jangan checkout lagi. Hubungi kasir dengan ' .
                'nomor pesanan ' . $pesanan->number . '.',
                503
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'QRIS baru berhasil dibuat.',
                'nomor_pesanan' => $pesanan->number,
                'payment_url' => $urlPembayaran,
                'expires_at' =>
                    $pembayaranBaru->expires_at?->toIso8601String(),
            ], 201);
        }

        return redirect()->to($urlPembayaran);
    }

    private function gagal(
        string $pesan,
        int $status
    ): JsonResponse {
        return response()->json([
            'message' => $pesan,
        ], $status);
    }
}