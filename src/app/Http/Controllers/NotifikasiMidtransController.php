<?php

namespace App\Http\Controllers;

use App\Models\KendalaPembayaran;
use App\Models\Pembayaran;
use App\Models\RiwayatPemberitahuanPembayaran;
use App\Services\Pembayaran\CatatKendalaPembayaran;
use App\Services\Pembayaran\CatatWebhookMidtrans;
use App\Services\Pembayaran\MidtransQris;
use App\Services\Pembayaran\SinkronkanStatusMidtrans;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;
use UnexpectedValueException;

class NotifikasiMidtransController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransQris $midtrans,
        SinkronkanStatusMidtrans $sinkronisasi,
        CatatWebhookMidtrans $catatWebhook,
        CatatKendalaPembayaran $catatKendala
    ): JsonResponse {
        /*
         * Ambil payload notifikasi dari Midtrans.
         */
        $rawContent = (string) $request->getContent();
        $data = $request->json()->all();

        if (! is_array($data)) {
            return response()->json([
                'message' => 'Payload tidak valid.',
            ], 400);
        }

        $referensi = $data['order_id'] ?? null;

        $idTransaksiPayload = is_string($data['transaction_id'] ?? null)
            ? trim($data['transaction_id'])
            : null;

        if ($idTransaksiPayload === '') {
            $idTransaksiPayload = null;
        }

        /*
         * Verifikasi signature Midtrans.
         *
         * Notifikasi yang tidak memiliki signature
         * valid tidak boleh mengubah pembayaran
         * maupun status pesanan.
         */
        try {
            $signatureValid = $midtrans->verifikasiSignature($data);
        } catch (Throwable $exception) {
            report($exception);

            $eventKey = $catatWebhook->buatEventKey(
                $data,
                $rawContent,
                null
            );

            $registrasi = $catatWebhook->mulaiPemrosesan(
                $data,
                $rawContent,
                $eventKey,
                null,
                null
            );

            if ($registrasi['status'] !== 'sudah_selesai') {
                $klaimWaktu = $registrasi['event']->updated_at;

                $this->catatKendalaAman($catatKendala, [
                    'issue_type' => KendalaPembayaran::GANGGUAN_GATEWAY,
                    'webhook_event_id' => $registrasi['event']->id,
                    'provider' => 'midtrans',
                    'description' =>
                        'Verifikasi signature webhook Midtrans gagal dijalankan ' .
                        'karena konfigurasi atau gangguan internal.',
                ]);

                $catatWebhook->tandaiGagal(
                    $registrasi['event'],
                    'Verifikasi signature webhook Midtrans belum tersedia.',
                    $klaimWaktu
                );
            }

            return response()->json([
                'message' => 'Verifikasi belum tersedia.',
            ], 503);
        }

        $eventKey = $catatWebhook->buatEventKey(
            $data,
            $rawContent,
            $signatureValid
        );

        $pembayaran = null;

        if (
            $signatureValid
            && is_string($referensi)
            && $referensi !== ''
        ) {
            $pembayaran = Pembayaran::query()
                ->where('reference', $referensi)
                ->first();
        }

        try {
            return Cache::lock(
                'webhook:midtrans:' . $eventKey,
                45
            )->block(5, function () use (
                $data,
                $rawContent,
                $eventKey,
                $signatureValid,
                $referensi,
                $idTransaksiPayload,
                $pembayaran,
                $sinkronisasi,
                $catatWebhook,
                $catatKendala
            ): JsonResponse {
                $registrasi = $catatWebhook->mulaiPemrosesan(
                    $data,
                    $rawContent,
                    $eventKey,
                    $signatureValid,
                    $pembayaran?->id
                );

                if ($registrasi['status'] === 'sedang_diproses') {
                    return response()->json([
                        'message' => 'Notifikasi identik sedang diproses.',
                    ], 503);
                }

                $event = $registrasi['event'];
                $klaimWaktu = $event->updated_at;

                $sudahSelesaiSebelumnya =
                    $registrasi['status'] === 'sudah_selesai';

                if (! $signatureValid) {
                    if (! $sudahSelesaiSebelumnya) {
                        $this->catatKendalaAman($catatKendala, [
                            'issue_type' =>
                                KendalaPembayaran::TANDA_TANGAN_TIDAK_VALID,
                            'webhook_event_id' => $event->id,
                            'provider' => 'midtrans',
                            'description' =>
                                'Webhook Midtrans ditolak karena signature ' .
                                'tidak valid.',
                        ]);

                        $catatWebhook->tandaiDiabaikan(
                            $event,
                            'Signature webhook Midtrans tidak valid.',
                            $klaimWaktu
                        );
                    }

                    return response()->json([
                        'message' => 'Signature tidak valid.',
                    ], 403);
                }

                if (
                    ! is_string($referensi)
                    || $referensi === ''
                ) {
                    if (! $sudahSelesaiSebelumnya) {
                        $this->catatKendalaAman($catatKendala, [
                            'issue_type' =>
                                KendalaPembayaran::PEMBAYARAN_TIDAK_DITEMUKAN,
                            'webhook_event_id' => $event->id,
                            'provider' => 'midtrans',
                            'provider_transaction_id' => $idTransaksiPayload,
                            'reported_amount' => $data['gross_amount'] ?? null,
                            'description' =>
                                'Webhook Midtrans tidak menyertakan order_id ' .
                                'referensi pembayaran yang valid.',
                        ]);

                        $catatWebhook->tandaiDiabaikan(
                            $event,
                            'Referensi pembayaran tidak valid.',
                            $klaimWaktu
                        );
                    }

                    return response()->json([
                        'message' => 'Referensi tidak valid.',
                    ], 422);
                }

                if ($pembayaran === null) {
                    if (! $sudahSelesaiSebelumnya) {
                        $this->catatKendalaAman($catatKendala, [
                            'issue_type' =>
                                KendalaPembayaran::PEMBAYARAN_TIDAK_DITEMUKAN,
                            'webhook_event_id' => $event->id,
                            'provider' => 'midtrans',
                            'provider_transaction_id' => $idTransaksiPayload,
                            'reported_amount' => $data['gross_amount'] ?? null,
                            'description' =>
                                'Pembayaran dengan referensi ' . $referensi .
                                ' tidak ditemukan dalam database.',
                        ]);

                        $catatWebhook->tandaiDiabaikan(
                            $event,
                            'Pembayaran tidak ditemukan.',
                            $klaimWaktu
                        );
                    }

                    return response()->json([
                        'message' => 'Pembayaran tidak ditemukan.',
                    ], 404);
                }

                /*
                 * Periksa data pembayaran.
                 *
                 * Sandbox:
                 * - Mendukung QRIS lama dan GoPay Deeplink.
                 *
                 * Production:
                 * - Tetap menggunakan QRIS.
                 *
                 * Nominal harus sama dengan database.
                 * Mata uang harus IDR jika dikirim.
                 */
                $nominalCocok = $this->nominalSesuai(
                    $data['gross_amount'] ?? null,
                    (int) $pembayaran->amount
                );

                /*
                 * Tentukan metode yang diizinkan
                 * berdasarkan environment Midtrans.
                 */
                $jenisDiizinkan = (bool) config(
                    'midtrans.is_production',
                    false
                )
                    ? ['qris']
                    : ['qris', 'gopay'];

                $metodeDanMataUangCocok =
                    in_array(
                        $data['payment_type'] ?? null,
                        $jenisDiizinkan,
                        true
                    )
                    && (
                        ! isset($data['currency'])
                        || $data['currency'] === 'IDR'
                    );

                if (! $nominalCocok || ! $metodeDanMataUangCocok) {
                    if (! $sudahSelesaiSebelumnya) {
                        if (! $nominalCocok) {
                            $this->catatKendalaAman($catatKendala, [
                                'issue_type' =>
                                    KendalaPembayaran::NOMINAL_TIDAK_SESUAI,
                                'order_id' => $pembayaran->order_id,
                                'payment_id' => $pembayaran->id,
                                'webhook_event_id' => $event->id,
                                'provider' => 'midtrans',
                                'provider_transaction_id' => $idTransaksiPayload,
                                'expected_amount' => (int) $pembayaran->amount,
                                'reported_amount' =>
                                    $data['gross_amount'] ?? null,
                                'description' =>
                                    'Nominal webhook Midtrans untuk ' .
                                    $pembayaran->reference .
                                    ' tidak sesuai dengan nominal tagihan.',
                            ]);
                        } else {
                            $this->catatKendalaAman($catatKendala, [
                                'issue_type' =>
                                    KendalaPembayaran::KONFLIK_STATUS,
                                'order_id' => $pembayaran->order_id,
                                'payment_id' => $pembayaran->id,
                                'webhook_event_id' => $event->id,
                                'provider' => 'midtrans',
                                'provider_transaction_id' => $idTransaksiPayload,
                                'expected_amount' => (int) $pembayaran->amount,
                                'reported_amount' =>
                                    $data['gross_amount'] ?? null,
                                'description' =>
                                    'Metode atau mata uang pada webhook Midtrans ' .
                                    'untuk ' . $pembayaran->reference .
                                    ' tidak sesuai dengan konfigurasi pembayaran.',
                            ]);
                        }

                        $catatWebhook->tandaiDiabaikan(
                            $event,
                            'Data pembayaran tidak cocok.',
                            $klaimWaktu
                        );
                    }

                    return response()->json([
                        'message' => 'Data pembayaran tidak cocok.',
                    ], 422);
                }

                if ($sudahSelesaiSebelumnya) {
                    if (
                        $event->processing_status ===
                        RiwayatPemberitahuanPembayaran::DIABAIKAN
                    ) {
                        return response()->json([
                            'message' => 'Identitas pembayaran tidak cocok.',
                        ], 422);
                    }

                    return response()->json([
                        'message' => 'Notifikasi diterima.',
                        'hasil' => 'sudah_diproses',
                    ]);
                }

                /*
                 * Sinkronisasi status menggunakan service.
                 *
                 * Service bertanggung jawab memeriksa
                 * status resmi pembayaran Midtrans
                 * dan memperbarui data secara aman.
                 *
                 * Redirect atau callback GoPay bukan
                 * bukti pembayaran berhasil.
                 */
                try {
                    $hasil = $sinkronisasi->jalankan(
                        $pembayaran,
                        $idTransaksiPayload,
                        $event->id
                    );
                } catch (UnexpectedValueException $exception) {
                    report($exception);

                    $catatWebhook->tandaiDiabaikan(
                        $event,
                        'Identitas atau nominal pembayaran tidak cocok saat sinkronisasi.',
                        $klaimWaktu
                    );

                    return response()->json([
                        'message' => 'Identitas pembayaran tidak cocok.',
                    ], 422);
                } catch (Throwable $exception) {
                    report($exception);

                    $catatWebhook->tandaiGagal(
                        $event,
                        'Gagal menyinkronkan status pembayaran dengan API Midtrans.',
                        $klaimWaktu
                    );

                    return response()->json([
                        'message' => 'Status belum dapat disinkronkan.',
                    ], 503);
                }

                /*
                 * Status yang mengalami konflik
                 * tidak dianggap berhasil.
                 *
                 * Tetap ditandai GAGAL agar
                 * rekonsiliasi lanjutan tidak terblokir
                 * sambil menjaga deduplikasi kendala.
                 */
                if ($hasil === 'konflik') {
                    $catatWebhook->tandaiGagal(
                        $event,
                        'Status membutuhkan pemeriksaan Admin.',
                        $klaimWaktu
                    );

                    return response()->json([
                        'message' =>
                            'Status membutuhkan pemeriksaan Admin.',
                    ], 409);
                }

                if ($hasil === 'menunggu') {
                    $catatWebhook->tandaiMenunggu(
                        $event,
                        $klaimWaktu
                    );
                } else {
                    $catatWebhook->tandaiDiproses(
                        $event,
                        null,
                        $klaimWaktu
                    );
                }

                /*
                 * Notifikasi selesai diproses.
                 */
                return response()->json([
                    'message' => 'Notifikasi diterima.',
                    'hasil' => $hasil,
                ]);
            });
        } catch (LockTimeoutException) {
            return response()->json([
                'message' => 'Notifikasi identik sedang diproses.',
            ], 503);
        }
    }

    /*
     * Memastikan nominal Midtrans sama
     * dengan nominal dalam database.
     *
     * Contoh nominal yang diterima:
     *
     * 4000
     * 4000.0
     * 4000.00
     * 11000.00
     *
     * Contoh yang ditolak:
     *
     * 4000.50
     * -4000
     * 4,000
     * nilai yang bukan angka
     */
    private function nominalSesuai(
        mixed $nilai,
        int $nominal
    ): bool {
        if (
            ! is_string($nilai)
            && ! is_int($nilai)
        ) {
            return false;
        }

        $teks = (string) $nilai;

        /*
         * Hanya menerima bilangan bulat
         * atau pecahan desimal bernilai nol.
         *
         * Tidak menggunakan float untuk
         * menghindari masalah presisi nominal.
         */
        if (! preg_match(
            '/\A[0-9]+(?:\.0+)?\z/',
            $teks
        )) {
            return false;
        }

        /*
         * Ambil bagian bilangan bulat.
         */
        $bagianBulat = explode(
            '.',
            $teks,
            2
        )[0];

        /*
         * Hilangkan nol di depan agar
         * perbandingan nominal konsisten.
         */
        $angka = ltrim(
            $bagianBulat,
            '0'
        );

        $nominalDiterima = $angka === ''
            ? '0'
            : $angka;

        /*
         * Bandingkan nominal sebagai string
         * tanpa pembulatan angka desimal.
         */
        return $nominalDiterima === (string) $nominal;
    }

    private function catatKendalaAman(
        CatatKendalaPembayaran $catatKendala,
        array $data
    ): void {
        try {
            $catatKendala->catat($data);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}