<?php

namespace App\Services\Pembayaran;

use App\Models\KendalaPembayaran;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\RiwayatAktivitas;
use App\Services\Pembayaran\Exceptions\NominalMidtransTidakSesuaiException;
use Illuminate\Support\Facades\DB;
use Throwable;
use UnexpectedValueException;

class SinkronkanStatusMidtrans
{
    public function __construct(
        private readonly MidtransQris $midtrans,
        private readonly ?CatatKendalaPembayaran $catatKendala = null
    ) {
    }

    private function layananKendala(): CatatKendalaPembayaran
    {
        return $this->catatKendala ?? app(CatatKendalaPembayaran::class);
    }

    public function jalankan(
        Pembayaran $pembayaran,
        ?string $idDariWebhook = null,
        ?int $webhookEventId = null
    ): string {
        if (
            $pembayaran->method !== Pembayaran::METODE_QRIS
            || (int) $pembayaran->amount < 1
            || $pembayaran->currency !== 'IDR'
        ) {
            $this->catatKendalaPembayaran([
                'issue_type' => (int) $pembayaran->amount < 1
                    ? KendalaPembayaran::NOMINAL_TIDAK_SESUAI
                    : KendalaPembayaran::KONFLIK_STATUS,
                'order_id' => $pembayaran->order_id,
                'payment_id' => $pembayaran->getKey(),
                'webhook_event_id' => $webhookEventId,
                'provider' => $pembayaran->provider ?? 'midtrans',
                'provider_transaction_id' =>
                    $idDariWebhook ?? $pembayaran->provider_transaction_id,
                'expected_amount' => max(0, (int) $pembayaran->amount),
                'description' =>
                    'Data pembayaran lokal tidak valid untuk sinkronisasi Midtrans (' .
                    $pembayaran->reference . ').',
            ]);

            throw new UnexpectedValueException(
                'Data pembayaran lokal tidak valid.'
            );
        }

        // Status pembayaran hanya berasal dari Midtrans (di luar DB lock).
        try {
            $status = $this->midtrans->periksaStatus(
                (string) $pembayaran->reference,
                (int) $pembayaran->amount
            );
        } catch (NominalMidtransTidakSesuaiException $exception) {
            $this->catatKendalaPembayaran([
                'issue_type' => KendalaPembayaran::NOMINAL_TIDAK_SESUAI,
                'order_id' => $pembayaran->order_id,
                'payment_id' => $pembayaran->getKey(),
                'webhook_event_id' => $webhookEventId,
                'provider' => 'midtrans',
                'provider_transaction_id' =>
                    $exception->transactionId
                    ?? $idDariWebhook
                    ?? $pembayaran->provider_transaction_id,
                'expected_amount' => $exception->expectedAmount,
                'reported_amount' => $exception->reportedAmount,
                'description' =>
                    'Nominal status Midtrans tidak sesuai dengan tagihan pembayaran ' .
                    $pembayaran->reference . '.',
            ]);

            throw $exception;
        } catch (Throwable $exception) {
            $this->catatKendalaPembayaran([
                'issue_type' => KendalaPembayaran::GANGGUAN_GATEWAY,
                'order_id' => $pembayaran->order_id,
                'payment_id' => $pembayaran->getKey(),
                'webhook_event_id' => $webhookEventId,
                'provider' => 'midtrans',
                'provider_transaction_id' =>
                    $idDariWebhook ?? $pembayaran->provider_transaction_id,
                'expected_amount' => (int) $pembayaran->amount,
                'description' =>
                    'Gagal menghubungi API Midtrans atau respons status ' .
                    'tidak valid untuk pembayaran ' .
                    $pembayaran->reference . '.',
            ]);

            throw $exception;
        }

        $idTransaksi = $status['transaction_id'] ?? null;

        if (
            ! is_string($idTransaksi)
            || $idTransaksi === ''
            || (
                $idDariWebhook !== null
                && $idDariWebhook !== $idTransaksi
            )
            || (
                $pembayaran->provider_transaction_id !== null
                && $pembayaran->provider_transaction_id !== $idTransaksi
            )
            || (
                $pembayaran->provider !== null
                && $pembayaran->provider !== 'midtrans'
            )
            || (
                isset($status['currency'])
                && $status['currency'] !== 'IDR'
            )
        ) {
            $this->catatKendalaPembayaran([
                'issue_type' => KendalaPembayaran::KONFLIK_STATUS,
                'order_id' => $pembayaran->order_id,
                'payment_id' => $pembayaran->getKey(),
                'webhook_event_id' => $webhookEventId,
                'provider' => 'midtrans',
                'provider_transaction_id' =>
                    is_string($idTransaksi) && $idTransaksi !== ''
                        ? $idTransaksi
                        : ($idDariWebhook ?? $pembayaran->provider_transaction_id),
                'expected_amount' => (int) $pembayaran->amount,
                'description' =>
                    'Identitas transaksi Midtrans tidak cocok dengan catatan pembayaran ' .
                    $pembayaran->reference . '.',
            ]);

            throw new UnexpectedValueException(
                'Identitas transaksi Midtrans tidak cocok.'
            );
        }

        $statusTransaksi = $status['transaction_status'] ?? null;
        $kodeStatus = (string) ($status['status_code'] ?? '');
        $fraud = $status['fraud_status'] ?? null;

        if (
            $statusTransaksi === 'settlement'
            && $kodeStatus === '200'
            && ($fraud === null || $fraud === 'accept')
        ) {
            $hasil = 'berhasil';
        } elseif ($statusTransaksi === 'expire') {
            $hasil = 'kedaluwarsa';
        } elseif (in_array(
            $statusTransaksi,
            ['deny', 'cancel', 'failure'],
            true
        )) {
            $hasil = 'gagal';
        } else {
            return 'menunggu';
        }

        $hasilTransaksi = DB::transaction(function () use (
            $pembayaran,
            $idTransaksi,
            $hasil,
            $webhookEventId
        ): array {
            $pesanan = Pesanan::query()
                ->whereKey($pembayaran->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $bayar = Pembayaran::query()
                ->whereKey($pembayaran->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $bayar->reference !== $pembayaran->reference
                || $bayar->method !== Pembayaran::METODE_QRIS
                || $bayar->currency !== 'IDR'
                || (int) $bayar->order_id !== (int) $pesanan->id
                || (int) $bayar->amount !==
                    (int) $pesanan->total_amount
                || (
                    $bayar->provider !== null
                    && $bayar->provider !== 'midtrans'
                )
                || (
                    $bayar->provider_transaction_id !== null
                    && $bayar->provider_transaction_id !== $idTransaksi
                )
            ) {
                $nominalTidakCocok =
                    (int) $bayar->amount !== (int) $pesanan->total_amount;

                $identitasCocok =
                    $bayar->reference === $pembayaran->reference
                    && (
                        $bayar->provider === null
                        || $bayar->provider === 'midtrans'
                    )
                    && (
                        $bayar->provider_transaction_id === null
                        || $bayar->provider_transaction_id === $idTransaksi
                    );

                if ($hasil === 'berhasil' && $identitasCocok) {
                    $this->catatBuktiSettlementKonflik(
                        $pesanan,
                        $bayar,
                        $idTransaksi
                    );
                }

                return [
                    'status' => 'konflik',
                    'kendala' => [
                        'issue_type' => $nominalTidakCocok
                            ? KendalaPembayaran::NOMINAL_TIDAK_SESUAI
                            : KendalaPembayaran::KONFLIK_STATUS,
                        'order_id' => $pesanan->id,
                        'payment_id' => $bayar->getKey(),
                        'webhook_event_id' => $webhookEventId,
                        'provider' => 'midtrans',
                        'provider_transaction_id' => $idTransaksi,
                        'expected_amount' => (int) $pesanan->total_amount,
                        'reported_amount' => (int) $bayar->amount,
                        'description' => $nominalTidakCocok
                            ? 'Nominal pembayaran ' . $bayar->reference .
                                ' berbeda dengan total pesanan ' . $pesanan->number . '.'
                            : 'Data lokal pembayaran ' . $bayar->reference .
                                ' tidak konsisten saat sinkronisasi Midtrans.',
                    ],
                ];
            }

            if ($bayar->status === Pembayaran::BERHASIL) {
                if ($pesanan->sudahDibayar()) {
                    return [
                        'status' => 'sudah_diproses',
                        'kendala' => null,
                    ];
                }

                return [
                    'status' => 'konflik',
                    'kendala' => [
                        'issue_type' => KendalaPembayaran::KONFLIK_STATUS,
                        'order_id' => $pesanan->id,
                        'payment_id' => $bayar->getKey(),
                        'webhook_event_id' => $webhookEventId,
                        'provider' => 'midtrans',
                        'provider_transaction_id' => $idTransaksi,
                        'expected_amount' => (int) $pesanan->total_amount,
                        'reported_amount' => (int) $bayar->amount,
                        'description' =>
                            'Pembayaran ' . $bayar->reference .
                            ' sudah berstatus berhasil, tetapi pesanan ' .
                            $pesanan->number . ' belum berstatus dibayar.',
                    ],
                ];
            }

            // Penting untuk QRIS pengganti:
            // webhook kedaluwarsa dari pembayaran lama
            // tidak boleh mengubah status pesanan baru.
            if (
                $hasil === 'kedaluwarsa'
                && $bayar->status === Pembayaran::KEDALUWARSA
            ) {
                return [
                    'status' => 'sudah_diproses',
                    'kendala' => null,
                ];
            }

            if (
                $hasil === 'gagal'
                && $bayar->status === Pembayaran::GAGAL
            ) {
                return [
                    'status' => 'sudah_diproses',
                    'kendala' => null,
                ];
            }

            // Hanya pembayaran paling baru yang aktif
            // boleh menyelesaikan status pesanan.
            $pembayaranTerakhir = Pembayaran::query()
                ->where('order_id', $pesanan->id)
                ->orderByDesc('id')
                ->first();

            if (
                $pembayaranTerakhir === null
                || (int) $pembayaranTerakhir->id !== (int) $bayar->id
            ) {
                if ($hasil === 'berhasil') {
                    $this->catatBuktiSettlementKonflik(
                        $pesanan,
                        $bayar,
                        $idTransaksi
                    );
                }

                return [
                    'status' => 'konflik',
                    'kendala' => $this->buatKendalaKonflikAtauGanda(
                        pesanan: $pesanan,
                        bayar: $bayar,
                        idTransaksi: $idTransaksi,
                        hasil: $hasil,
                        webhookEventId: $webhookEventId,
                        alasanDefault: 'Pembayaran lama (' . $bayar->reference .
                            ') menerima pembaruan status (' . $hasil .
                            ') setelah pembayaran baru dibuat untuk pesanan ' .
                            $pesanan->number . '.'
                    ),
                ];
            }

            if (
                $bayar->status !== Pembayaran::MENUNGGU
                || $pesanan->status !== Pesanan::MENUNGGU_PEMBAYARAN
            ) {
                if ($hasil === 'berhasil') {
                    $this->catatBuktiSettlementKonflik(
                        $pesanan,
                        $bayar,
                        $idTransaksi
                    );
                }

                return [
                    'status' => 'konflik',
                    'kendala' => $this->buatKendalaKonflikAtauGanda(
                        pesanan: $pesanan,
                        bayar: $bayar,
                        idTransaksi: $idTransaksi,
                        hasil: $hasil,
                        webhookEventId: $webhookEventId,
                        alasanDefault: 'Status pembayaran ' . $bayar->reference .
                            ' (' . $bayar->status . ') atau pesanan ' .
                            $pesanan->number . ' (' . $pesanan->status .
                            ') tidak berada pada kondisi menunggu saat menerima status ' .
                            $hasil . ' dari Midtrans.'
                    ),
                ];
            }

            $kendalaSetelahSukses = null;

            if ($hasil === 'berhasil') {
                $pembayaranSuksesLain = Pembayaran::query()
                    ->where('order_id', $pesanan->id)
                    ->where('status', Pembayaran::BERHASIL)
                    ->where('id', '!=', $bayar->getKey())
                    ->exists();

                if (
                    $pembayaranSuksesLain
                    || ! $pesanan->bolehUbahStatusKe(
                        Pesanan::DIBUAT
                    )
                ) {
                    $this->catatBuktiSettlementKonflik(
                        $pesanan,
                        $bayar,
                        $idTransaksi
                    );

                    return [
                        'status' => 'konflik',
                        'kendala' => $this->buatKendalaKonflikAtauGanda(
                            pesanan: $pesanan,
                            bayar: $bayar,
                            idTransaksi: $idTransaksi,
                            hasil: $hasil,
                            webhookEventId: $webhookEventId,
                            alasanDefault: 'Transisi status pesanan ' .
                                $pesanan->number .
                                ' ke Dibuat ditolak saat pembayaran ' .
                                $bayar->reference . ' berhasil.'
                        ),
                    ];
                }

                $buktiTransaksiLain = $this->cariBuktiTransaksiBerhasilLain(
                    $pesanan->id,
                    $bayar->getKey(),
                    $idTransaksi
                );

                if ($buktiTransaksiLain !== null) {
                    $kendalaSetelahSukses = $this->bangunPayloadGanda(
                        $pesanan,
                        $bayar,
                        $idTransaksi,
                        $buktiTransaksiLain,
                        $webhookEventId
                    );
                }

                $bayar->update([
                    'provider' => 'midtrans',
                    'provider_transaction_id' => $idTransaksi,
                    'status' => Pembayaran::BERHASIL,
                    'paid_at' => now(),
                ]);

                $pesanan->update([
                    'status' => Pesanan::DIBUAT,
                    'paid_at' => now(),
                ]);

                app(KirimNotifikasiPesananMasuk::class)->jalankan($pesanan);

                $statusPembayaranBaru = Pembayaran::BERHASIL;
                $statusPesananBaru = Pesanan::DIBUAT;
                } else {
                $statusPembayaranBaru = $hasil === 'kedaluwarsa'
                    ? Pembayaran::KEDALUWARSA
                    : Pembayaran::GAGAL;

                $statusPesananBaru = $hasil === 'kedaluwarsa'
                    ? Pesanan::KEDALUWARSA
                    : Pesanan::DIBATALKAN;

                $perubahanPembayaran = [
                    'provider' => 'midtrans',
                    'provider_transaction_id' => $idTransaksi,
                    'status' => $statusPembayaranBaru,
                    'failure_reason' => $hasil === 'kedaluwarsa'
                        ? 'QRIS Midtrans kedaluwarsa.'
                        : 'Pembayaran tidak berhasil di Midtrans.',
                ];

                if ($hasil === 'gagal') {
                    $perubahanPembayaran['failed_at'] = now();
                }

                $bayar->update($perubahanPembayaran);

                $perubahanPesanan = [
                    'status' => $statusPesananBaru,
                ];

                if ($statusPesananBaru === Pesanan::DIBATALKAN) {
                    $perubahanPesanan['cancelled_at'] = now();
                }

                $pesanan->update($perubahanPesanan);
            }

            RiwayatAktivitas::create([
                'user_id' => null,
                'action' => 'payment_status_change',
                'entity_type' => 'payment',
                'entity_id' => $bayar->getKey(),
                'before' => [
                    'payment_status' => Pembayaran::MENUNGGU,
                    'order_status' => Pesanan::MENUNGGU_PEMBAYARAN,
                ],
                'after' => [
                    'payment_status' => $statusPembayaranBaru,
                    'order_status' => $statusPesananBaru,
                    'midtrans_order_id' => $bayar->reference,
                    'midtrans_transaction_id' => $idTransaksi,
                ],
                'ip_address' => request()->ip(),
            ]);

            return [
                'status' => 'diperbarui',
                'kendala' => $kendalaSetelahSukses,
            ];
        }, 3);

        if ($hasilTransaksi['kendala'] !== null) {
            $this->catatKendalaPembayaran($hasilTransaksi['kendala']);
        }

        return $hasilTransaksi['status'];
    }

    /**
     * Mencari bukti transaksi Midtrans lain yang telah diverifikasi berhasil
     * pada pesanan yang sama (baik status lokal BERHASIL maupun bukti settlement
     * API pada pembayaran lama yang ditolak sebagai konflik).
     *
     * @return array{reference: string, transaction_id: string}|null
     */
    private function cariBuktiTransaksiBerhasilLain(
        int $orderId,
        int $paymentId,
        string $idTransaksiSekarang
    ): ?array {
        $txSekarang = trim($idTransaksiSekarang);

        if ($txSekarang === '') {
            return null;
        }

        $pembayaranBerhasilLain = Pembayaran::query()
            ->where('order_id', $orderId)
            ->where('status', Pembayaran::BERHASIL)
            ->where('id', '!=', $paymentId)
            ->whereNotNull('provider_transaction_id')
            ->orderByDesc('id')
            ->get()
            ->first(function (Pembayaran $item) use ($txSekarang): bool {
                $tx = trim((string) $item->provider_transaction_id);

                return $tx !== '' && $tx !== $txSekarang;
            });

        if ($pembayaranBerhasilLain !== null) {
            return [
                'reference' => (string) $pembayaranBerhasilLain->reference,
                'transaction_id' => trim((string) $pembayaranBerhasilLain->provider_transaction_id),
            ];
        }

        $idPembayaranLain = Pembayaran::query()
            ->where('order_id', $orderId)
            ->where('id', '!=', $paymentId)
            ->pluck('id')
            ->all();

        if ($idPembayaranLain === []) {
            return null;
        }

        $aktivitasKonflik = RiwayatAktivitas::query()
            ->where('entity_type', 'payment')
            ->where('action', 'payment_settlement_conflict')
            ->whereIn('entity_id', $idPembayaranLain)
            ->orderByDesc('id')
            ->get()
            ->first(function (RiwayatAktivitas $log) use ($txSekarang): bool {
                $after = is_array($log->after) ? $log->after : [];
                $verifiedStatus = $after['verified_status'] ?? null;
                $txLain = is_string($after['midtrans_transaction_id'] ?? null)
                    ? trim($after['midtrans_transaction_id'])
                    : '';

                return $verifiedStatus === 'settlement'
                    && $txLain !== ''
                    && $txLain !== $txSekarang;
            });

        if ($aktivitasKonflik === null) {
            return null;
        }

        $after = is_array($aktivitasKonflik->after)
            ? $aktivitasKonflik->after
            : [];

        return [
            'reference' => (string) ($after['payment_reference'] ?? ('PAY#' . $aktivitasKonflik->entity_id)),
            'transaction_id' => trim((string) $after['midtrans_transaction_id']),
        ];
    }

    /**
     * Mencatat bukti audit bahwa pembayaran lama telah diverifikasi settlement
     * oleh API Midtrans walaupun tidak memajukan status pesanan lokal.
     */
    private function catatBuktiSettlementKonflik(
        Pesanan $pesanan,
        Pembayaran $bayar,
        string $idTransaksi
    ): void {
        $sudahAda = RiwayatAktivitas::query()
            ->where('entity_type', 'payment')
            ->where('entity_id', $bayar->getKey())
            ->where('action', 'payment_settlement_conflict')
            ->get()
            ->contains(function (RiwayatAktivitas $log) use ($idTransaksi): bool {
                $after = is_array($log->after) ? $log->after : [];

                return trim((string) ($after['midtrans_transaction_id'] ?? ''))
                    === trim($idTransaksi);
            });

        if ($sudahAda) {
            return;
        }

        RiwayatAktivitas::create([
            'user_id' => null,
            'action' => 'payment_settlement_conflict',
            'entity_type' => 'payment',
            'entity_id' => $bayar->getKey(),
            'before' => [
                'payment_status' => $bayar->status,
                'order_status' => $pesanan->status,
            ],
            'after' => [
                'order_id' => $pesanan->id,
                'payment_id' => $bayar->getKey(),
                'payment_reference' => $bayar->reference,
                'midtrans_transaction_id' => $idTransaksi,
                'verified_status' => 'settlement',
            ],
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Membedakan pembayaran ganda yang terverifikasi (dua transaksi berhasil berbeda)
     * dengan konflik status (mis. pembayaran lama berhasil tanpa pembayaran berhasil lain).
     */
    private function buatKendalaKonflikAtauGanda(
        Pesanan $pesanan,
        Pembayaran $bayar,
        string $idTransaksi,
        string $hasil,
        ?int $webhookEventId,
        string $alasanDefault
    ): array {
        if ($hasil === 'berhasil') {
            $buktiLain = $this->cariBuktiTransaksiBerhasilLain(
                $pesanan->id,
                $bayar->getKey(),
                $idTransaksi
            );

            if ($buktiLain !== null) {
                return $this->bangunPayloadGanda(
                    $pesanan,
                    $bayar,
                    $idTransaksi,
                    $buktiLain,
                    $webhookEventId
                );
            }
        }

        return [
            'issue_type' => KendalaPembayaran::KONFLIK_STATUS,
            'order_id' => $pesanan->id,
            'payment_id' => $bayar->getKey(),
            'webhook_event_id' => $webhookEventId,
            'provider' => 'midtrans',
            'provider_transaction_id' => $idTransaksi,
            'expected_amount' => (int) $pesanan->total_amount,
            'reported_amount' => (int) $bayar->amount,
            'description' => $alasanDefault,
        ];
    }

    /**
     * @param  array{reference: string, transaction_id: string}  $buktiLain
     */
    private function bangunPayloadGanda(
        Pesanan $pesanan,
        Pembayaran $bayar,
        string $idTransaksi,
        array $buktiLain,
        ?int $webhookEventId
    ): array {
        return [
            'issue_type' => KendalaPembayaran::PEMBAYARAN_GANDA,
            'order_id' => $pesanan->id,
            'payment_id' => $bayar->getKey(),
            'webhook_event_id' => $webhookEventId,
            'provider' => 'midtrans',
            'provider_transaction_id' => $idTransaksi,
            'expected_amount' => (int) $pesanan->total_amount,
            'reported_amount' => (int) $bayar->amount,
            'description' =>
                'Terdeteksi dua transaksi Midtrans berbeda yang berhasil untuk pesanan ' .
                $pesanan->number . ': ' .
                $buktiLain['reference'] . ' (' . $buktiLain['transaction_id'] .
                ') dan ' . $bayar->reference . ' (' . $idTransaksi . ').',
        ];
    }

    private function catatKendalaPembayaran(array $data): void
    {
        try {
            $this->layananKendala()->catat($data);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
