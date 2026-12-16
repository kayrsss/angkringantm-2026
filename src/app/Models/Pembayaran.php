<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    protected $table = 'payments';

    public const METODE_QRIS = 'qris';

    public const MENUNGGU = 'menunggu';
    public const BERHASIL = 'berhasil';
    public const GAGAL = 'gagal';
    public const KEDALUWARSA = 'kedaluwarsa';

    protected $fillable = [
        'order_id',
        'reference',
        'method',
        'provider',
        'provider_transaction_id',
        'status',
        'amount',
        'currency',
        'qr_string',
        'qr_image_url',
        'deeplink_url',
        'expires_at',
        'paid_at',
        'failed_at',
        'failure_reason',
    ];

    protected $attributes = [
        'method' => self::METODE_QRIS,
        'status' => self::MENUNGGU,
        'currency' => 'IDR',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'amount' => 'integer',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(
            Pesanan::class,
            'order_id'
        );
    }

    public function riwayatPemberitahuan(): HasMany
    {
        return $this->hasMany(
            RiwayatPemberitahuanPembayaran::class,
            'payment_id'
        );
    }

    public function kendalaPembayaran(): HasMany
    {
        return $this->hasMany(
            KendalaPembayaran::class,
            'payment_id'
        );
    }

    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::MENUNGGU
        );
    }

    public function scopeBerhasil(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::BERHASIL
        );
    }

    public function scopeGagal(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::GAGAL
        );
    }

    public function scopeKedaluwarsa(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::KEDALUWARSA
        );
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            self::MENUNGGU => 'Menunggu Pembayaran',
            self::BERHASIL => 'Berhasil',
            self::GAGAL => 'Gagal',
            self::KEDALUWARSA => 'Kedaluwarsa',
            default => $status,
        };
    }

    public function sudahBerhasil(): bool
    {
        return $this->status === self::BERHASIL;
    }

    public function masihMenunggu(): bool
    {
        return $this->status === self::MENUNGGU;
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->status === self::KEDALUWARSA;
    }

    public function memilikiBatasWaktuTerlewati(): bool
    {
        return $this->expires_at !== null
            && now()->greaterThanOrEqualTo($this->expires_at);
    }

    public function formatNominal(): string
    {
        return 'Rp' . number_format(
            $this->amount,
            0,
            ',',
            '.'
        );
    }
}