<?php

namespace App\Services\Pembayaran;

use App\Models\RiwayatPemberitahuanPembayaran;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CatatWebhookMidtrans
{
    private const MAKS_UKURAN_PAYLOAD = 16384;

    private const TIMEOUT_PROSES_DETIK = 45;

    /**
     * Allowlist field webhook non-sensitif yang dibutuhkan untuk
     * rekonsiliasi dan audit pembayaran QRIS Midtrans.
     */
    private const ALLOWLIST_PAYLOAD = [
        'order_id',
        'transaction_id',
        'transaction_status',
        'status_code',
        'status_message',
        'payment_type',
        'gross_amount',
        'currency',
        'fraud_status',
        'transaction_time',
        'settlement_time',
        'expiry_time',
        'acquirer',
        'issuer',
        'merchant_id',
    ];

    /**
     * Membuat event_key deterministik 64 karakter.
     *
     * Webhook dengan signature tidak valid menggunakan namespace dan hash payload
     * tersendiri agar tidak menghalangi pemrosesan webhook valid berikutnya.
     */
    public function buatEventKey(
        array $payload,
        string $rawContent,
        ?bool $signatureValid
    ): string {
        $payloadHash = $this->hitungSha256($payload, $rawContent);

        if ($signatureValid === true) {
            $komponen = [
                'provider' => 'midtrans',
                'signature' => 'valid',
            ];

            foreach ([
                'order_id',
                'transaction_id',
                'transaction_status',
                'status_code',
                'gross_amount',
                'payment_type',
                'currency',
                'fraud_status',
            ] as $kolom) {
                $komponen[$kolom] = array_key_exists($kolom, $payload)
                    ? ['set' => true, 'value' => $payload[$kolom]]
                    : ['set' => false];
            }

            return hash(
                'sha256',
                json_encode(
                    $komponen,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
                ) ?: $payloadHash
            );
        }

        $prefix = $signatureValid === false ? 'invalid' : 'unverified';

        return hash('sha256', 'midtrans|' . $prefix . '|' . $payloadHash);
    }

    /**
     * Mendaftarkan atau mengambil webhook secara idempoten dengan lock database.
     *
     * @return array{status: string, event: RiwayatPemberitahuanPembayaran}
     */
    public function mulaiPemrosesan(
        array $payload,
        string $rawContent,
        string $eventKey,
        ?bool $signatureValid,
        ?int $paymentId = null
    ): array {
        $payloadHash = $this->hitungSha256($payload, $rawContent);
        $payloadTersanitasi = $this->siapkanPayloadTersanitasi($payload);

        $providerTransactionId = $signatureValid === true
            ? $this->ambilTeks($payload['transaction_id'] ?? null, 150)
            : null;

        $eventType = $this->ambilTeks($payload['payment_type'] ?? null, 100);
        $reportedStatus = $this->ambilTeks($payload['transaction_status'] ?? null, 50);

        for ($percobaan = 0; $percobaan < 2; $percobaan++) {
            try {
                return DB::transaction(function () use (
                    $eventKey,
                    $paymentId,
                    $providerTransactionId,
                    $eventType,
                    $reportedStatus,
                    $payloadHash,
                    $payloadTersanitasi,
                    $signatureValid
                ): array {
                    $existing = RiwayatPemberitahuanPembayaran::query()
                        ->where('provider', 'midtrans')
                        ->where('event_key', $eventKey)
                        ->lockForUpdate()
                        ->first();

                    if ($existing === null) {
                        $event = RiwayatPemberitahuanPembayaran::create([
                            'payment_id' => $paymentId,
                            'provider' => 'midtrans',
                            'event_key' => $eventKey,
                            'provider_event_id' => null,
                            'provider_transaction_id' => $providerTransactionId,
                            'event_type' => $eventType,
                            'reported_status' => $reportedStatus,
                            'payload_sha256' => $payloadHash,
                            'payload' => $payloadTersanitasi,
                            'signature_valid' => $signatureValid,
                            'processing_status' => RiwayatPemberitahuanPembayaran::DITERIMA,
                            'received_at' => now(),
                        ]);

                        return [
                            'status' => 'baru',
                            'event' => $event,
                        ];
                    }

                    return $this->evaluasiEventTerdaftar(
                        $existing,
                        $signatureValid,
                        $paymentId
                    );
                }, 3);
            } catch (UniqueConstraintViolationException) {
                if ($percobaan === 1) {
                    throw new \RuntimeException(
                        'Gagal mendaftarkan notifikasi webhook Midtrans.'
                    );
                }
            }
        }

        throw new \RuntimeException(
            'Gagal mendaftarkan notifikasi webhook Midtrans.'
        );
    }

    public function tandaiDiproses(
        RiwayatPemberitahuanPembayaran $event,
        ?string $catatan = null,
        ?CarbonInterface $klaimWaktu = null
    ): void {
        $this->perbaruiStatus(
            $event,
            RiwayatPemberitahuanPembayaran::DIPROSES,
            $catatan,
            $klaimWaktu
        );
    }

    public function tandaiMenunggu(
        RiwayatPemberitahuanPembayaran $event,
        ?CarbonInterface $klaimWaktu = null
    ): void {
        $this->perbaruiStatus(
            $event,
            RiwayatPemberitahuanPembayaran::DITERIMA,
            'Status pembayaran masih menunggu konfirmasi akhir Midtrans.',
            $klaimWaktu
        );
    }

    public function tandaiDiabaikan(
        RiwayatPemberitahuanPembayaran $event,
        string $alasan,
        ?CarbonInterface $klaimWaktu = null
    ): void {
        $this->perbaruiStatus(
            $event,
            RiwayatPemberitahuanPembayaran::DIABAIKAN,
            $alasan,
            $klaimWaktu
        );
    }

    public function tandaiGagal(
        RiwayatPemberitahuanPembayaran $event,
        string $pesanError,
        ?CarbonInterface $klaimWaktu = null
    ): void {
        $this->perbaruiStatus(
            $event,
            RiwayatPemberitahuanPembayaran::GAGAL,
            $pesanError,
            $klaimWaktu
        );
    }

    /**
     * @return array{status: string, event: RiwayatPemberitahuanPembayaran}
     */
    private function evaluasiEventTerdaftar(
        RiwayatPemberitahuanPembayaran $existing,
        ?bool $signatureValid,
        ?int $paymentId
    ): array {
        if (in_array($existing->processing_status, [
            RiwayatPemberitahuanPembayaran::DIPROSES,
            RiwayatPemberitahuanPembayaran::DIABAIKAN,
        ], true)) {
            return [
                'status' => 'sudah_selesai',
                'event' => $existing,
            ];
        }

        // Proses dianggap sedang berjalan hanya bila belum memiliki processed_at
        // dan masih berada dalam jendela timeout.
        $masihBerjalan = $existing->processing_status === RiwayatPemberitahuanPembayaran::DITERIMA
            && $existing->processed_at === null
            && $existing->updated_at !== null
            && $existing->updated_at->greaterThan(
                now()->subSeconds(self::TIMEOUT_PROSES_DETIK)
            );

        if ($masihBerjalan) {
            return [
                'status' => 'sedang_diproses',
                'event' => $existing,
            ];
        }

        // Boleh diproses ulang apabila status GAGAL, hasil sebelumnya
        // masih menunggu (processed_at terisi pada status DITERIMA),
        // atau worker sebelumnya melewati batas timeout.
        $perubahan = [
            'processing_status' => RiwayatPemberitahuanPembayaran::DITERIMA,
            'error_message' => null,
            'processed_at' => null,
        ];

        if ($existing->payment_id === null && $paymentId !== null) {
            $perubahan['payment_id'] = $paymentId;
        }

        if ($existing->signature_valid === null && $signatureValid !== null) {
            $perubahan['signature_valid'] = $signatureValid;
        }

        $existing->forceFill($perubahan);
        $existing->updated_at = now();
        $existing->save();

        return [
            'status' => 'proses_ulang',
            'event' => $existing->refresh(),
        ];
    }

    private function perbaruiStatus(
        RiwayatPemberitahuanPembayaran $event,
        string $status,
        ?string $pesan = null,
        ?CarbonInterface $klaimWaktu = null
    ): void {
        $pesanBersih = $pesan !== null ? trim($pesan) : null;

        if ($pesanBersih === '') {
            $pesanBersih = null;
        } elseif ($pesanBersih !== null && mb_strlen($pesanBersih) > 1000) {
            $pesanBersih = mb_substr($pesanBersih, 0, 997) . '...';
        }

        DB::transaction(function () use (
            $event,
            $status,
            $pesanBersih,
            $klaimWaktu
        ): void {
            $terkunci = RiwayatPemberitahuanPembayaran::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if ($terkunci === null) {
                return;
            }

            // Cegah proses lama yang terlambat menimpa hasil worker baru.
            if (
                $terkunci->processing_status !== RiwayatPemberitahuanPembayaran::DITERIMA
                || $terkunci->processed_at !== null
            ) {
                return;
            }

            if (
                $klaimWaktu !== null
                && $terkunci->updated_at !== null
                && ! $terkunci->updated_at->equalTo($klaimWaktu)
            ) {
                return;
            }

            $terkunci->update([
                'processing_status' => $status,
                'error_message' => $pesanBersih,
                'processed_at' => now(),
            ]);
        }, 3);
    }

    private function hitungSha256(
        array $payload,
        string $rawContent
    ): string {
        if ($rawContent !== '') {
            return hash('sha256', $rawContent);
        }

        $encoded = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?: '{}';

        return hash('sha256', $encoded);
    }

    private function siapkanPayloadTersanitasi(array $payload): string
    {
        $tersaring = [];

        foreach (self::ALLOWLIST_PAYLOAD as $kunci) {
            if (! array_key_exists($kunci, $payload)) {
                continue;
            }

            $nilai = $payload[$kunci];

            if (is_string($nilai)) {
                $tersaring[$kunci] = mb_substr(trim($nilai), 0, 500);
            } elseif (is_int($nilai) || is_float($nilai) || is_bool($nilai) || $nilai === null) {
                $tersaring[$kunci] = $nilai;
            }
        }

        if (count($payload) > count($tersaring)) {
            $tersaring['_unlisted_fields_stripped'] = true;
        }

        $encoded = json_encode(
            $tersaring,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if (! is_string($encoded)) {
            return '{}';
        }

        if (strlen($encoded) <= self::MAKS_UKURAN_PAYLOAD) {
            return $encoded;
        }

        $ringkasan = [
            'truncated' => true,
            'original_bytes' => strlen($encoded),
            'order_id' => $this->ambilTeks($payload['order_id'] ?? null, 150),
            'transaction_id' => $this->ambilTeks($payload['transaction_id'] ?? null, 150),
            'transaction_status' => $this->ambilTeks($payload['transaction_status'] ?? null, 50),
            'status_code' => $this->ambilTeks($payload['status_code'] ?? null, 20),
            'payment_type' => $this->ambilTeks($payload['payment_type'] ?? null, 50),
            'gross_amount' => $this->ambilTeks($payload['gross_amount'] ?? null, 50),
            'preview' => mb_substr($encoded, 0, 4096, 'UTF-8'),
        ];

        return json_encode(
            $ringkasan,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?: '{"truncated":true}';
    }

    private function ambilTeks(mixed $nilai, int $maksimal): ?string
    {
        if (is_int($nilai)) {
            return mb_substr((string) $nilai, 0, $maksimal);
        }

        if (! is_string($nilai)) {
            return null;
        }

        $bersih = trim($nilai);

        if ($bersih === '') {
            return null;
        }

        return mb_substr($bersih, 0, $maksimal);
    }
}
