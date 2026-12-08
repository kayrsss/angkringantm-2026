<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class KendalaPembayaran extends Model
{
    protected $table = 'payment_issues';

    // Jenis kendala pembayaran
    public const NOMINAL_TIDAK_SESUAI = 'amount_mismatch';
    public const TANDA_TANGAN_TIDAK_VALID = 'invalid_signature';
    public const PEMBAYARAN_TIDAK_DITEMUKAN = 'payment_not_found';
    public const PEMBAYARAN_GANDA = 'duplicate_payment';
    public const GANGGUAN_GATEWAY = 'provider_error';
    public const KONFLIK_STATUS = 'status_conflict';

    // Status penanganan kendala
    public const TERBUKA = 'terbuka';
    public const DITANGANI = 'ditangani';
    public const SELESAI = 'selesai';

    protected $fillable = [
        'order_id',
        'payment_id',
        'webhook_event_id',
        'issue_type',
        'status',
        'provider',
        'provider_transaction_id',
        'expected_amount',
        'reported_amount',
        'description',
        'detected_at',
        'resolved_by',
        'resolved_at',
        'resolution_notes',
    ];

    protected $attributes = [
        'status' => self::TERBUKA,
    ];

    protected $casts = [
        'order_id' => 'integer',
        'payment_id' => 'integer',
        'webhook_event_id' => 'integer',
        'expected_amount' => 'integer',
        'reported_amount' => 'integer',
        'resolved_by' => 'integer',
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(
            Pesanan::class,
            'order_id'
        );
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(
            Pembayaran::class,
            'payment_id'
        );
    }

    public function riwayatPemberitahuan(): BelongsTo
    {
        return $this->belongsTo(
            RiwayatPemberitahuanPembayaran::class,
            'webhook_event_id'
        );
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'resolved_by'
        );
    }

    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::TERBUKA
        );
    }

    public function scopeDitangani(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::DITANGANI
        );
    }

    public function scopeBelumSelesai(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::TERBUKA,
            self::DITANGANI,
        ]);
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            self::TERBUKA => 'Terbuka',
            self::DITANGANI => 'Sedang Ditangani',
            self::SELESAI => 'Selesai',
            default => $status,
        };
    }

    public static function labelJenis(string $jenis): string
    {
        return match ($jenis) {
            self::NOMINAL_TIDAK_SESUAI =>
                'Nominal Tidak Sesuai',

            self::TANDA_TANGAN_TIDAK_VALID =>
                'Tanda Tangan Tidak Valid',

            self::PEMBAYARAN_TIDAK_DITEMUKAN =>
                'Pembayaran Tidak Ditemukan',

            self::PEMBAYARAN_GANDA =>
                'Pembayaran Ganda',

            self::GANGGUAN_GATEWAY =>
                'Gangguan Payment Gateway',

            self::KONFLIK_STATUS =>
                'Konflik Status Pembayaran',

            default => $jenis,
        };
    }

    public function sudahSelesai(): bool
    {
        return $this->status === self::SELESAI;
    }

    public function bolehUbahStatusKe(string $statusBaru): bool
    {
        $transisi = [
            self::TERBUKA => [
                self::DITANGANI,
            ],

            self::DITANGANI => [
                self::SELESAI,
            ],

            self::SELESAI => [],
        ];

        return in_array(
            $statusBaru,
            $transisi[$this->status] ?? [],
            true
        );
    }

    protected static function booted(): void
    {
        static::updating(function (
            KendalaPembayaran $kendala
        ): void {
            $kolomBukti = [
                'issue_type',
                'provider',
                'provider_transaction_id',
                'expected_amount',
                'reported_amount',
                'description',
                'detected_at',
            ];

            if ($kendala->isDirty($kolomBukti)) {
                throw new LogicException(
                    'Data bukti kendala pembayaran ' .
                    'tidak boleh diubah.'
                );
            }
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Riwayat kendala pembayaran ' .
                'tidak boleh dihapus.'
            );
        });
    }
}