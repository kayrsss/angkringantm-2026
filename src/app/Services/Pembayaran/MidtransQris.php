<?php

namespace App\Services\Pembayaran;

use App\Services\Pembayaran\Exceptions\NominalMidtransTidakSesuaiException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransQris
{
    /**
     * Server Key digunakan untuk autentikasi
     * permintaan API Midtrans.
     */
    private function serverKey(): string
    {
        $key = trim(
            (string) config('midtrans.server_key', '')
        );

        if ($key === '') {
            throw new RuntimeException(
                'MIDTRANS_SERVER_KEY belum diatur ' .
                'pada konfigurasi aplikasi.'
            );
        }

        return $key;
    }

    /**
     * Kunci untuk verifikasi signature.
     *
     * Mendukung Signature Secret Key terpisah.
     *
     * Jika belum dikonfigurasi, gunakan Server Key
     * untuk kompatibilitas konfigurasi lama.
     *
     * Konfigurasi baru dengan kunci terpisah harus
     * mengisi midtrans.signature_secret_key.
     */
    private function signatureSecretKey(): string
    {
        $key = trim(
            (string) config(
                'midtrans.signature_secret_key',
                ''
            )
        );

        return $key !== ''
            ? $key
            : $this->serverKey();
    }

    /**
     * URL Midtrans berdasarkan environment.
     */
    private function baseUrl(): string
    {
        return (bool) config(
            'midtrans.is_production',
            false
        )
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * HTTP Client untuk API Midtrans.
     */
    private function http(): PendingRequest
    {
        return Http::withBasicAuth(
            $this->serverKey(),
            ''
        )
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    /**
     * Membandingkan nominal Midtrans
     * dengan nominal database.
     *
     * Contoh valid:
     * 4000
     * 4000.0
     * 4000.00
     * 25000.00
     *
     * Contoh tidak valid:
     * 4000.50
     * -4000
     * 4,000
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

        if (! preg_match(
            '/\A[0-9]+(?:\.0+)?\z/',
            $teks
        )) {
            return false;
        }

        $angkaUtuh = explode(
            '.',
            $teks,
            2
        )[0];

        $angka = ltrim(
            $angkaUtuh,
            '0'
        );

        $angkaNormal = $angka === ''
            ? '0'
            : $angka;

        return $angkaNormal === (string) $nominal;
    }

    /**
     * Memvalidasi referensi pembayaran
     * sebelum digunakan pada URL API.
     *
     * Referensi aplikasi menggunakan
     * format PAY- diikuti ULID.
     */
    private function referensiValid(
        string $referensi
    ): bool {
        return (bool) preg_match(
            '/\A[A-Za-z0-9_-]{1,50}\z/',
            $referensi
        );
    }

    /**
     * Membuat QRIS dinamis menggunakan
     * Midtrans Core API.
     *
     * Sesuai alur aplikasi:
     * - Satu pembayaran untuk satu pesanan.
     * - Nominal dari database Laravel.
     * - QRIS berlaku selama 15 menit
     *   sejak waktu pesanan dibuat.
     */
    public function buatQris(
        string $referensi,
        int $nominal,
        DateTimeInterface $waktuPesanan
    ): array {
        if (
            ! $this->referensiValid($referensi)
            || $nominal < 1
        ) {
            throw new RuntimeException(
                'Referensi atau nominal ' .
                'pembayaran tidak valid.'
            );
        }

        /*
         * Waktu QRIS menggunakan WIB.
         */
        $waktu = DateTimeImmutable::createFromInterface(
            $waktuPesanan
        )
            ->setTimezone(
                new DateTimeZone('Asia/Jakarta')
            )
            ->format('Y-m-d H:i:s O');

        /*
         * Kirim permintaan pembuatan QRIS.
         */
        $response = $this->http()->post(
            $this->baseUrl() . '/v2/charge',
            [
                'payment_type' => 'qris',

                'transaction_details' => [
                    'order_id' => $referensi,
                    'gross_amount' => $nominal,
                ],

                'qris' => [
                    'acquirer' => (string) config(
                        'midtrans.qris_acquirer',
                        'gopay'
                    ),
                ],

                'custom_expiry' => [
                    'order_time' => $waktu,
                    'expiry_duration' => 15,
                    'unit' => 'minute',
                ],
            ]
        );

        if (! $response->successful()) {
            throw new RuntimeException(
                'Midtrans tidak berhasil membuat QRIS ' .
                '(HTTP ' . $response->status() . ').'
            );
        }

        $data = $response->json();

        /*
         * Pastikan respons QRIS sesuai
         * dengan referensi dan nominal lokal.
         *
         * QRIS yang baru dibuat harus
         * berstatus pending.
         */
        if (
            ! is_array($data)
            || (string) ($data['status_code'] ?? '') !== '201'
            || ($data['transaction_status'] ?? null) !== 'pending'
            || ($data['payment_type'] ?? null) !== 'qris'
            || ($data['order_id'] ?? null) !== $referensi
            || ! $this->nominalSesuai(
                $data['gross_amount'] ?? null,
                $nominal
            )
            || (
                isset($data['currency'])
                && $data['currency'] !== 'IDR'
            )
        ) {
            throw new RuntimeException(
                'Respons pembuatan QRIS Midtrans ' .
                'tidak sesuai transaksi.'
            );
        }

        /*
         * Ambil URL gambar QRIS dari
         * actions Midtrans.
         */
        $daftarAksi = $data['actions'] ?? [];

        if (! is_array($daftarAksi)) {
            throw new RuntimeException(
                'Daftar aksi QRIS Midtrans tidak valid.'
            );
        }

        $urlQr = null;

        foreach ($daftarAksi as $aksi) {
            if (
                is_array($aksi)
                && ($aksi['name'] ?? null)
                    === 'generate-qr-code'
                && is_string($aksi['url'] ?? null)
            ) {
                $urlQr = $aksi['url'];

                break;
            }
        }

        /*
         * QRIS hanya boleh berasal dari
         * endpoint HTTPS Midtrans.
         */
        $skema = is_string($urlQr)
            ? parse_url(
                $urlQr,
                PHP_URL_SCHEME
            )
            : null;

        $host = is_string($urlQr)
            ? strtolower(
                (string) parse_url(
                    $urlQr,
                    PHP_URL_HOST
                )
            )
            : '';

        $idTransaksi = $data['transaction_id'] ?? null;

        if (
            ! is_string($urlQr)
            || $skema !== 'https'
            || ! in_array(
                $host,
                [
                    'api.midtrans.com',
                    'api.sandbox.midtrans.com',
                ],
                true
            )
            || ! is_string($idTransaksi)
            || trim($idTransaksi) === ''
        ) {
            throw new RuntimeException(
                'Respons Midtrans tidak memiliki ' .
                'URL QRIS atau identitas transaksi yang valid.'
            );
        }

        /*
         * Status pembayaran belum dinyatakan berhasil.
         *
         * Proses ini hanya mengembalikan
         * identitas dan QRIS yang diterbitkan.
         */
        return [
            'provider' => 'midtrans',

            'provider_transaction_id' =>
                $idTransaksi,

            'qr_image_url' =>
                $urlQr,

            'qr_string' =>
                is_string($data['qr_string'] ?? null)
                    ? $data['qr_string']
                    : null,
        ];
    }

    /**
     * Memeriksa status transaksi langsung
     * melalui API resmi Midtrans.
     *
     * Method ini tidak mengubah database.
     *
     * Perubahan status dilakukan oleh
     * SinkronkanStatusMidtrans.
     */
    public function periksaStatus(
        string $referensi,
        int $nominal
    ): array {
        if (
            ! $this->referensiValid($referensi)
            || $nominal < 1
        ) {
            throw new RuntimeException(
                'Referensi atau nominal ' .
                'pembayaran tidak valid.'
            );
        }

        /*
         * Ambil status berdasarkan
         * referensi pembayaran.
         */
        $response = $this->http()->get(
            $this->baseUrl()
            . '/v2/'
            . rawurlencode($referensi)
            . '/status'
        );

        if (! $response->successful()) {
            throw new RuntimeException(
                'Pemeriksaan pembayaran Midtrans gagal ' .
                '(HTTP ' . $response->status() . ').'
            );
        }

        $data = $response->json();

        /*
         * Pastikan respons status berasal
         * dari transaksi yang benar.
         */
        if (
            ! is_array($data)
            || ($data['order_id'] ?? null) !== $referensi
            || ($data['payment_type'] ?? null) !== 'qris'
            || (
                isset($data['currency'])
                && $data['currency'] !== 'IDR'
            )
        ) {
            throw new RuntimeException(
                'Respons status Midtrans tidak cocok ' .
                'dengan pembayaran.'
            );
        }

        if (! $this->nominalSesuai(
            $data['gross_amount'] ?? null,
            $nominal
        )) {
            throw new NominalMidtransTidakSesuaiException(
                expectedAmount: $nominal,
                reportedAmount: $data['gross_amount'] ?? null,
                transactionId: is_string($data['transaction_id'] ?? null)
                    ? $data['transaction_id']
                    : null
            );
        }

        /*
         * SinkronkanStatusMidtrans akan menentukan:
         *
         * - settlement  -> berhasil
         * - pending     -> menunggu
         * - expire      -> kedaluwarsa
         * - deny/cancel -> gagal
         */
        return $data;
    }

    /**
     * Memverifikasi signature notifikasi
     * yang dikirim oleh Midtrans.
     *
     * Formula:
     *
     * SHA512(
     *     order_id
     *     + status_code
     *     + gross_amount
     *     + Signature Secret Key
     * )
     *
     * Konfigurasi lama yang belum memiliki
     * Signature Secret Key terpisah tetap
     * memakai Server Key.
     */
    public function verifikasiSignature(
        array $notifikasi
    ): bool {
        /*
         * Semua komponen signature
         * harus berupa string.
         */
        foreach ([
            'order_id',
            'status_code',
            'gross_amount',
            'signature_key',
        ] as $kunci) {
            if (
                ! is_string(
                    $notifikasi[$kunci] ?? null
                )
            ) {
                return false;
            }
        }

        /*
         * Signature SHA512 dalam heksadesimal
         * memiliki panjang 128 karakter.
         */
        $signature = strtolower(
            $notifikasi['signature_key']
        );

        if (! preg_match(
            '/\A[a-f0-9]{128}\z/',
            $signature
        )) {
            return false;
        }

        /*
         * Hitung signature yang diharapkan.
         */
        $seharusnya = hash(
            'sha512',
            $notifikasi['order_id']
            . $notifikasi['status_code']
            . $notifikasi['gross_amount']
            . $this->signatureSecretKey()
        );

        /*
         * Gunakan hash_equals untuk
         * perbandingan yang aman.
         */
        return hash_equals(
            $seharusnya,
            $signature
        );
    }
}
