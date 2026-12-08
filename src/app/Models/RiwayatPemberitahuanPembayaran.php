<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class RiwayatPemberitahuanPembayaran extends Model
{
    protected $table = 'payment_webhook_events';

    public const DITERIMA = 'diterima';
    public const DIPROSES = 'diproses';
    public const GAGAL = 'gagal';
    public const DIABAIKAN = 'diabaikan';

    protected $fillable = [
        'payment_id',
        'provider',
        'event_key',
        'provider_event_id',
        'provider_transaction_id',
        'event_type',
        'reported_status',
        'payload_sha256',
        'payload',
        'signature_valid',
        'processing_status',
        'error_message',
        'received_at',
        'processed_at',
    ];

    protected $attributes = [
        'processing_status' => self::DITERIMA,
    ];

    protected $casts = [
        'payment_id' => 'integer',
        'signature_valid' => 'boolean',
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(
            Pembayaran::class,
            'payment_id'
        );
    }

    public function kendalaPembayaran(): HasMany
    {
        return $this->hasMany(
            KendalaPembayaran::class,
            'webhook_event_id'
        );
    }

    public function scopeBelumDiproses(
        Builder $query
    ): Builder {
        return $query->where(
            'processing_status',
            self::DITERIMA
        );
    }

    public function scopeGagal(
        Builder $query
    ): Builder {
        return $query->where(
            'processing_status',
            self::GAGAL
        );
    }

    public function scopeBerdasarkanProvider(
        Builder $query,
        string $provider
    ): Builder {
        return $query->where(
            'provider',
            $provider
        );
    }

    public static function labelStatus(
        string $status
    ): string {
        return match ($status) {
            self::DITERIMA => 'Diterima',
            self::DIPROSES => 'Diproses',
            self::GAGAL => 'Gagal',
            self::DIABAIKAN => 'Diabaikan',
            default => $status,
        };
    }

    public function sudahDiproses(): bool
    {
        return $this->processing_status === self::DIPROSES;
    }

    public function tandaTanganValid(): bool
    {
        return $this->signature_valid === true;
    }

    public function memilikiPembayaran(): bool
    {
        return $this->payment_id !== null;
    }

    protected static function booted(): void
    {
        static::updating(function (
            RiwayatPemberitahuanPembayaran $riwayat
        ): void {
            $kolomTetap = [
                'provider',
                'event_key',
                'provider_event_id',
                'provider_transaction_id',
                'event_type',
                'reported_status',
                'payload_sha256',
                'payload',
                'received_at',
            ];

            if ($riwayat->isDirty($kolomTetap)) {
                throw new LogicException(
                    'Isi asli notifikasi pembayaran ' .
                    'tidak boleh diubah.'
                );
            }
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Riwayat notifikasi pembayaran ' .
                'tidak boleh dihapus.'
            );
        });
    }
}
