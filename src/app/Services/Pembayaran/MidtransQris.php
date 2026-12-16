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
     * Menentukan mode Midtrans.
     */
    private function isProduction(): bool
    {
        return (bool) config(
            'midtrans.is_production',
            false
        );
    }

    /**
     * Server Key untuk autentikasi API Midtrans.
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
     * Kunci untuk verifikasi signature Midtrans.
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
     * URL API berdasarkan environment.
     */
    private function baseUrl(): string
    {
        return $this->isProduction()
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
     * Memvalidasi referensi pembayaran.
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
     * Memvalidasi URL HTTPS dari Midtrans.
     */
    private function urlHttpsValid(
        mixed $url,
        array $hostDiizinkan
    ): bool {
        if (
            ! is_string($url)
            || trim($url) === ''
            || ! filter_var($url, FILTER_VALIDATE_URL)
        ) {
            return false;
        }

        $bagian = parse_url($url);

        if (! is_array($bagian)) {
            return false;
        }

        return strtolower(
            $bagian['scheme'] ?? ''
        ) === 'https'
            && in_array(
                strtolower($bagian['host'] ?? ''),
                $hostDiizinkan,
                true
            )
            && ! isset($bagian['user'])
            && ! isset($bagian['pass'])
            && (
                ! isset($bagian['port'])
                || $bagian['port'] === 443
            );
    }

    /**
     * Membuat transaksi pembayaran Midtrans.
     *
     * Sandbox:
     * - Menggunakan GoPay Core API.
     * - Menghasilkan QRIS dan Deeplink simulator.
     *
     * Production:
     * - Mempertahankan metode QRIS sebelumnya.
     *
     * Kedua mode tetap menggunakan nominal
     * dari database Laravel.
     */
    public function buatQris(
        string $referensi,
        int $nominal,
        DateTimeInterface $waktuPesanan,
        ?string $callbackUrl = null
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

        $sandbox = ! $this->isProduction();

        /*
         * Sandbox menggunakan GoPay agar Midtrans
         * menyediakan QRIS dan Deeplink simulator
         * dalam transaksi yang sama.
         */
        $jenisPembayaran = $sandbox
            ? 'gopay'
            : 'qris';

        /*
         * Waktu transaksi menggunakan WIB.
         */
        $waktu = DateTimeImmutable::createFromInterface(
            $waktuPesanan
        )
            ->setTimezone(
                new DateTimeZone('Asia/Jakarta')
            )
            ->format('Y-m-d H:i:s O');

        /*
         * Payload utama transaksi.
         */
        $payload = [
            'payment_type' => $jenisPembayaran,

            'transaction_details' => [
                'order_id' => $referensi,
                'gross_amount' => $nominal,
            ],

            'custom_expiry' => [
                'order_time' => $waktu,
                'expiry_duration' => 15,
                'unit' => 'minute',
            ],
        ];

        /*
         * Konfigurasi khusus Sandbox.
         */
        if ($sandbox) {
            $payload['gopay'] = [
                'enable_callback' => false,
            ];

            /*
             * Callback digunakan untuk mengarahkan
             * pelanggan kembali ke halaman aplikasi.
             *
             * Callback bukan bukti pembayaran berhasil.
             */
            if (
                $callbackUrl !== null
                && trim($callbackUrl) !== ''
            ) {
                $skemaCallback = parse_url(
                    $callbackUrl,
                    PHP_URL_SCHEME
                );

                if (
                    ! filter_var(
                        $callbackUrl,
                        FILTER_VALIDATE_URL
                    )
                    || ! in_array(
                        $skemaCallback,
                        ['http', 'https'],
                        true
                    )
                ) {
                    throw new RuntimeException(
                        'URL callback pembayaran tidak valid.'
                    );
                }

                $payload['gopay'] = [
                    'enable_callback' => true,
                    'callback_url' => $callbackUrl,
                ];
            }
        } else {
            /*
             * Production tetap menggunakan
             * integrasi QRIS sebelumnya.
             */
            $payload['qris'] = [
                'acquirer' => (string) config(
                    'midtrans.qris_acquirer',
                    'gopay'
                ),
            ];
        }

        /*
         * Kirim permintaan transaksi ke Midtrans.
         */
        $response = $this->http()->post(
            $this->baseUrl() . '/v2/charge',
            $payload
        );

        if (! $response->successful()) {
            throw new RuntimeException(
                'Midtrans tidak berhasil membuat pembayaran ' .
                '(HTTP ' . $response->status() . ').'
            );
        }

        $data = $response->json();

        /*
         * Validasi respons transaksi.
         *
         * Pembayaran baru wajib berstatus pending.
         */
        if (
            ! is_array($data)
            || (string) ($data['status_code'] ?? '') !== '201'
            || ($data['transaction_status'] ?? null) !== 'pending'
            || ($data['payment_type'] ?? null) !== $jenisPembayaran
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
                'Respons pembuatan pembayaran Midtrans ' .
                'tidak sesuai transaksi.'
            );
        }

        /*
         * Ambil daftar action dari Midtrans.
         */
        $daftarAksi = $data['actions'] ?? [];

        if (! is_array($daftarAksi)) {
            throw new RuntimeException(
                'Daftar aksi Midtrans tidak valid.'
            );
        }

        $urlQr = null;
        $urlQrV2 = null;
        $urlDeeplink = null;

        foreach ($daftarAksi as $aksi) {
            if (
                ! is_array($aksi)
                || ! is_string($aksi['url'] ?? null)
            ) {
                continue;
            }

            $namaAksi = $aksi['name'] ?? null;

            switch ($namaAksi) {
                case 'generate-qr-code':
                    $urlQr = $aksi['url'];
                    break;

                case 'generate-qr-code-v2':
                    $urlQrV2 = $aksi['url'];
                    break;

                case 'deeplink-redirect':
                    $urlDeeplink = $aksi['url'];
                    break;
            }
        }

        /*
         * Host resmi yang diperbolehkan
         * untuk menampilkan QRIS.
         */
        $hostQr = $sandbox
            ? [
                'api.sandbox.midtrans.com',
                'api.sandbox.veritrans.co.id',
            ]
            : [
                'api.midtrans.com',
            ];

        /*
         * Gunakan QRIS utama.
         * QRIS versi kedua sebagai alternatif.
         */
        if (! $this->urlHttpsValid(
            $urlQr,
            $hostQr
        )) {
            $urlQr = $urlQrV2;
        }

        $idTransaksi = $data['transaction_id'] ?? null;

        if (
            ! $this->urlHttpsValid(
                $urlQr,
                $hostQr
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
         * Validasi Deeplink Sandbox.
         *
         * Hanya URL simulator resmi Midtrans
         * yang boleh disimpan.
         */
        if ($sandbox) {
            if (! $this->urlHttpsValid(
                $urlDeeplink,
                [
                    'simulator.sandbox.midtrans.com',
                ]
            )) {
                $urlDeeplink = null;
            }
        } else {
            /*
             * Production tetap mempertahankan
             * pembayaran QRIS sebelumnya.
             */
            $urlDeeplink = null;
        }

        /*
         * QRIS dan Deeplink berhasil dibuat
         * bukan berarti pembayaran sudah berhasil.
         *
         * Status pembayaran tetap menunggu
         * sampai diverifikasi oleh Midtrans.
         */
        return [
            'provider' => 'midtrans',

            'provider_transaction_id' =>
                $idTransaksi,

            'qr_image_url' =>
                $urlQr,

            'deeplink_url' =>
                $urlDeeplink,

            'qr_string' =>
                is_string($data['qr_string'] ?? null)
                    ? $data['qr_string']
                    : null,
        ];
    }

    /**
     * Memeriksa status transaksi langsung
     * melalui API Midtrans.
     *
     * Method ini tidak mengubah database.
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
         * Sandbox mendukung transaksi QRIS lama
         * dan transaksi GoPay baru.
         *
         * Production tetap menggunakan QRIS.
         */
        $jenisDiizinkan = $this->isProduction()
            ? ['qris']
            : ['qris', 'gopay'];

        /*
         * Pastikan respons status berasal
         * dari transaksi yang benar.
         */
        if (
            ! is_array($data)
            || ($data['order_id'] ?? null) !== $referensi
            || ! in_array(
                $data['payment_type'] ?? null,
                $jenisDiizinkan,
                true
            )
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

        /*
         * Nominal Midtrans wajib sama
         * dengan nominal pembayaran database.
         */
        if (! $this->nominalSesuai(
            $data['gross_amount'] ?? null,
            $nominal
        )) {
            throw new NominalMidtransTidakSesuaiException(
                expectedAmount: $nominal,
                reportedAmount: $data['gross_amount'] ?? null,
                transactionId: is_string(
                    $data['transaction_id'] ?? null
                )
                    ? $data['transaction_id']
                    : null
            );
        }

        /*
         * SinkronkanStatusMidtrans menentukan:
         *
         * settlement  -> berhasil
         * pending     -> menunggu
         * expire      -> kedaluwarsa
         * deny/cancel -> gagal
         */
        return $data;
    }

    /**
     * Memverifikasi signature notifikasi Midtrans.
     *
     * SHA512(
     *     order_id
     *     + status_code
     *     + gross_amount
     *     + Signature Secret Key
     * )
     */
    public function verifikasiSignature(
        array $notifikasi
    ): bool {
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
         * Signature SHA512 memiliki
         * panjang 128 karakter heksadesimal.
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
         * Perbandingan signature secara aman.
         */
        return hash_equals(
            $seharusnya,
            $signature
        );
    }
}