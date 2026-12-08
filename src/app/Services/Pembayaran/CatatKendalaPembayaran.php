<?php

namespace App\Services\Pembayaran;

use App\Models\KendalaPembayaran;
use App\Models\Pembayaran;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CatatKendalaPembayaran
{
    private const JENIS_VALID = [
        KendalaPembayaran::NOMINAL_TIDAK_SESUAI,
        KendalaPembayaran::TANDA_TANGAN_TIDAK_VALID,
        KendalaPembayaran::PEMBAYARAN_TIDAK_DITEMUKAN,
        KendalaPembayaran::PEMBAYARAN_GANDA,
        KendalaPembayaran::GANGGUAN_GATEWAY,
        KendalaPembayaran::KONFLIK_STATUS,
    ];

    /**
     * Mencatat kendala pembayaran secara atomik dan mencegah duplikasi
     * untuk masalah aktif yang sama.
     */
    public function catat(array $data): KendalaPembayaran
    {
        $issueType = (string) ($data['issue_type'] ?? '');

        if (! in_array($issueType, self::JENIS_VALID, true)) {
            throw new InvalidArgumentException(
                'Jenis kendala pembayaran tidak valid.'
            );
        }

        $orderId = isset($data['order_id'])
            ? (int) $data['order_id']
            : null;

        $paymentId = isset($data['payment_id'])
            ? (int) $data['payment_id']
            : null;

        $webhookEventId = isset($data['webhook_event_id'])
            ? (int) $data['webhook_event_id']
            : null;

        $provider = $this->potongString(
            $data['provider'] ?? null,
            50
        );

        $providerTransactionId = $this->potongString(
            $data['provider_transaction_id'] ?? null,
            150
        );

        $expectedAmount = $this->parseNominalBulat(
            $data['expected_amount'] ?? null
        );

        $reportedAmount = $this->parseNominalBulat(
            $data['reported_amount'] ?? null
        );

        $description = trim((string) ($data['description'] ?? ''));

        if ($description === '') {
            $description = KendalaPembayaran::labelJenis($issueType);
        }

        if (mb_strlen($description) > 2000) {
            $description = mb_substr($description, 0, 1997) . '...';
        }

        $kunciLock = $this->buatKunciLock(
            issueType: $issueType,
            paymentId: $paymentId,
            webhookEventId: $webhookEventId,
            provider: $provider,
            providerTransactionId: $providerTransactionId
        );

        $simpan = function () use (
            $issueType,
            $orderId,
            $paymentId,
            $webhookEventId,
            $provider,
            $providerTransactionId,
            $expectedAmount,
            $reportedAmount,
            $description
        ): KendalaPembayaran {
            return DB::transaction(function () use (
                $issueType,
                $orderId,
                $paymentId,
                $webhookEventId,
                $provider,
                $providerTransactionId,
                $expectedAmount,
                $reportedAmount,
                $description
            ): KendalaPembayaran {
                $kendalaAktif = $this->cariKendalaAktifSerupa(
                    issueType: $issueType,
                    paymentId: $paymentId,
                    webhookEventId: $webhookEventId,
                    provider: $provider,
                    providerTransactionId: $providerTransactionId
                );

                if ($kendalaAktif !== null) {
                    return $kendalaAktif;
                }

                return KendalaPembayaran::create([
                    'order_id' => $orderId,
                    'payment_id' => $paymentId,
                    'webhook_event_id' => $webhookEventId,
                    'issue_type' => $issueType,
                    'status' => KendalaPembayaran::TERBUKA,
                    'provider' => $provider,
                    'provider_transaction_id' => $providerTransactionId,
                    'expected_amount' => $expectedAmount,
                    'reported_amount' => $reportedAmount,
                    'description' => $description,
                    'detected_at' => now(),
                ]);
            }, 3);
        };

        if ($kunciLock !== null) {
            return Cache::lock($kunciLock, 15)->block(5, $simpan);
        }

        return $simpan();
    }

    private function buatKunciLock(
        string $issueType,
        ?int $paymentId,
        ?int $webhookEventId,
        ?string $provider,
        ?string $providerTransactionId
    ): ?string {
        if ($paymentId !== null) {
            return 'kendala:payment:' . $paymentId . ':' . $issueType;
        }

        if (
            $issueType !== KendalaPembayaran::TANDA_TANGAN_TIDAK_VALID
            && $provider !== null
            && $providerTransactionId !== null
        ) {
            return 'kendala:tx:' . hash(
                'sha256',
                $provider . '|' . $providerTransactionId . '|' . $issueType
            );
        }

        if ($webhookEventId !== null) {
            return 'kendala:webhook:' . $webhookEventId . ':' . $issueType;
        }

        return null;
    }

    /**
     * Mencari kendala aktif serupa dengan kunci baris agar aman terhadap concurrency.
     *
     * Tidak pernah menggabungkan transaksi berbeda hanya karena payment_id bernilai NULL.
     */
    private function cariKendalaAktifSerupa(
        string $issueType,
        ?int $paymentId,
        ?int $webhookEventId,
        ?string $provider,
        ?string $providerTransactionId
    ): ?KendalaPembayaran {
        if ($paymentId !== null) {
            Pembayaran::query()
                ->whereKey($paymentId)
                ->lockForUpdate()
                ->first();

            return KendalaPembayaran::query()
                ->belumSelesai()
                ->where('payment_id', $paymentId)
                ->where('issue_type', $issueType)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();
        }

        if ($webhookEventId !== null) {
            $berdasarkanEvent = KendalaPembayaran::query()
                ->belumSelesai()
                ->where('webhook_event_id', $webhookEventId)
                ->where('issue_type', $issueType)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($berdasarkanEvent !== null) {
                return $berdasarkanEvent;
            }
        }

        // Untuk payload dengan signature tidak valid, jangan menggabungkan
        // berdasarkan provider_transaction_id karena nilainya tidak tepercaya.
        if (
            $issueType !== KendalaPembayaran::TANDA_TANGAN_TIDAK_VALID
            && $provider !== null
            && $providerTransactionId !== null
        ) {
            return KendalaPembayaran::query()
                ->belumSelesai()
                ->whereNull('payment_id')
                ->where('provider', $provider)
                ->where('provider_transaction_id', $providerTransactionId)
                ->where('issue_type', $issueType)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();
        }

        return null;
    }

    private function potongString(
        mixed $nilai,
        int $maksimal
    ): ?string {
        if (! is_string($nilai)) {
            return null;
        }

        $bersih = trim($nilai);

        if ($bersih === '') {
            return null;
        }

        return mb_substr($bersih, 0, $maksimal);
    }

    /**
     * Mengonversi nominal menjadi integer non-negatif tanpa float.
     * Nilai desimal non-nol, negatif, atau melebihi batas dikembalikan null.
     */
    private function parseNominalBulat(mixed $nilai): ?int
    {
        if (is_int($nilai)) {
            return $nilai >= 0 ? $nilai : null;
        }

        if (! is_string($nilai)) {
            return null;
        }

        $teks = trim($nilai);

        if (! preg_match('/\A[0-9]+(?:\.0+)?\z/', $teks)) {
            return null;
        }

        $angka = ltrim(explode('.', $teks, 2)[0], '0');
        $normal = $angka === '' ? '0' : $angka;

        if (strlen($normal) > 15) {
            return null;
        }

        return (int) $normal;
    }
}
