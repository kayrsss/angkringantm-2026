<?php

namespace App\Services\Pembayaran;

use App\Models\Pembayaran;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class BatalkanTransaksiMidtrans
{
    public function __construct(
        private readonly MidtransQris $midtrans
    ) {
    }

    /**
     * Meminta Midtrans menghentikan transaksi QRIS
     * yang masih menunggu pembayaran.
     *
     * Hasil:
     * - cancel          : API Cancel berhasil.
     * - expire          : Fallback API Expire berhasil.
     * - sudah_terminal  : Transaksi sudah selesai di Midtrans.
     *
     * Service ini tidak mengubah database atau stok.
     */
    public function jalankan(Pembayaran $pembayaran): string
    {
        /*
         * STEP 1:
         * Validasi pembayaran lokal.
         */
        if (
            $pembayaran->method !== Pembayaran::METODE_QRIS
            || $pembayaran->status !== Pembayaran::MENUNGGU
            || $pembayaran->provider !== 'midtrans'
            || $pembayaran->currency !== 'IDR'
            || (int) $pembayaran->amount < 1
        ) {
            throw new RuntimeException(
                'Pembayaran tidak memenuhi syarat pembatalan.'
            );
        }

        $referensi = (string) $pembayaran->reference;

        if (! preg_match(
            '/\A[A-Za-z0-9_-]{1,50}\z/',
            $referensi
        )) {
            throw new RuntimeException(
                'Referensi pembayaran tidak valid.'
            );
        }

        $idTransaksi = trim(
            (string) $pembayaran->provider_transaction_id
        );

        if ($idTransaksi === '') {
            throw new RuntimeException(
                'Identitas transaksi Midtrans belum tersedia.'
            );
        }

        /*
         * STEP 2:
         * Ambil konfigurasi Midtrans.
         */
        $serverKey = trim(
            (string) config('midtrans.server_key', '')
        );

        if ($serverKey === '') {
            throw new RuntimeException(
                'Konfigurasi Midtrans belum tersedia.'
            );
        }

        $production = (bool) config(
            'midtrans.is_production',
            false
        );

        $baseUrl = $production
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        /*
         * STEP 3:
         * Coba pembatalan melalui API Cancel.
         */
        $response = Http::withBasicAuth(
            $serverKey,
            ''
        )
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20)
            ->post(
                $baseUrl
                . '/v2/'
                . rawurlencode($idTransaksi)
                . '/cancel'
            );

        /*
         * Jika API Cancel berhasil,
         * verifikasi respons Midtrans.
         */
        if ($response->successful()) {
            $hasil = $response->json();

            if (
                ! is_array($hasil)
                || (string) ($hasil['status_code'] ?? '') !== '200'
                || ($hasil['transaction_status'] ?? null) !== 'cancel'
                || ($hasil['order_id'] ?? null) !== $referensi
                || ($hasil['transaction_id'] ?? null) !== $idTransaksi
            ) {
                throw new RuntimeException(
                    'Respons pembatalan Midtrans tidak valid.'
                );
            }

            return 'cancel';
        }

        /*
         * STEP 4:
         * Catat kegagalan Cancel.
         *
         * Jangan menyimpan Server Key
         * atau kredensial pembayaran.
         */
        $data = $response->json();

        Log::warning(
            'MIDTRANS_CANCEL_DIAGNOSTIC',
            [
                'http_status' => $response->status(),

                'status_code' => is_array($data)
                    ? ($data['status_code'] ?? null)
                    : null,

                'status_message' => is_array($data)
                    && is_string($data['status_message'] ?? null)
                        ? substr($data['status_message'], 0, 300)
                        : null,
            ]
        );

        /*
         * Fallback hanya untuk HTTP 500.
         *
         * HTTP 403, 404, atau error lainnya
         * tidak otomatis menjalankan Expire.
         */
        if ($response->status() !== 500) {
            throw new RuntimeException(
                'Midtrans menolak pembatalan (HTTP '
                . $response->status() . ').'
            );
        }

        /*
         * STEP 5:
         * Periksa status resmi Midtrans
         * sebelum menjalankan fallback.
         */
        $status = $this->midtrans->periksaStatus(
            $referensi,
            (int) $pembayaran->amount
        );

        /*
         * Verifikasi identitas transaksi.
         */
        if (
            ($status['order_id'] ?? null) !== $referensi
            || ($status['transaction_id'] ?? null) !== $idTransaksi
            || (
                isset($status['currency'])
                && $status['currency'] !== 'IDR'
            )
        ) {
            throw new RuntimeException(
                'Identitas transaksi Midtrans tidak cocok.'
            );
        }

        $statusResmi = $status['transaction_status'] ?? null;

        /*
         * Jika transaksi sudah selesai,
         * jangan kirim perintah Expire.
         *
         * Status akhir akan ditangani
         * oleh service sinkronisasi.
         */
        if (in_array(
            $statusResmi,
            [
                'settlement',
                'cancel',
                'expire',
                'deny',
                'failure',
            ],
            true
        )) {
            return 'sudah_terminal';
        }

        /*
         * Fallback hanya untuk transaksi pending.
         */
        if ($statusResmi !== 'pending') {
            throw new RuntimeException(
                'Status transaksi tidak memenuhi syarat Expire.'
            );
        }

        /*
         * STEP 6:
         * Jalankan API Expire sebagai fallback.
         */
        $expireResponse = Http::withBasicAuth(
            $serverKey,
            ''
        )
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20)
            ->post(
                $baseUrl
                . '/v2/'
                . rawurlencode($idTransaksi)
                . '/expire'
            );

        /*
         * Catat jika fallback gagal.
         */
        if (! $expireResponse->successful()) {
            $expireData = $expireResponse->json();

            Log::warning(
                'MIDTRANS_EXPIRE_FALLBACK_DIAGNOSTIC',
                [
                    'http_status' => $expireResponse->status(),

                    'status_code' => is_array($expireData)
                        ? ($expireData['status_code'] ?? null)
                        : null,

                    'status_message' => is_array($expireData)
                        && is_string(
                            $expireData['status_message'] ?? null
                        )
                            ? substr(
                                $expireData['status_message'],
                                0,
                                300
                            )
                            : null,
                ]
            );

            throw new RuntimeException(
                'Fallback Expire belum berhasil (HTTP '
                . $expireResponse->status() . ').'
            );
        }

        /*
         * STEP 7:
         * Verifikasi respons API Expire.
         */
        $hasilExpire = $expireResponse->json();

        if (
            ! is_array($hasilExpire)
            || ($hasilExpire['transaction_status'] ?? null) !== 'expire'
            || ($hasilExpire['order_id'] ?? null) !== $referensi
            || ($hasilExpire['transaction_id'] ?? null) !== $idTransaksi
        ) {
            throw new RuntimeException(
                'Respons Expire Midtrans belum dapat diverifikasi.'
            );
        }

        /*
         * Fallback Expire berhasil.
         *
         * Database belum diubah.
         * Controller harus melakukan sinkronisasi
         * status resmi Midtrans terlebih dahulu.
         */
        return 'expire';
    }
}
