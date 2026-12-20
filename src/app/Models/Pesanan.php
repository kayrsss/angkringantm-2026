<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'orders';

    public const MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const DIBUAT = 'dibuat';
    public const DITERIMA = 'diterima';
    public const DIPROSES = 'diproses';
    public const SELESAI = 'selesai';
    public const DIBATALKAN = 'dibatalkan';
    public const KEDALUWARSA = 'kedaluwarsa';

    // Kompatibilitas sementara dengan kode/data versi sebelumnya.
    // Tidak dipakai untuk transaksi baru sesuai PRD.
    public const DIBAYAR = 'dibayar';
    public const SIAP_DIANTAR = 'siap_diantar';

    protected $fillable = [
        'number',
        'customer_name',
        'table_id',
        'status',
        'subtotal_amount',
        'total_amount',
        'notes',
        'payment_expires_at',
        'paid_at',
        'completed_at',
        'cancelled_at',
        'receipt_access_token_hash',
    ];

    protected $attributes = [
        'status' => self::MENUNGGU_PEMBAYARAN,
        'subtotal_amount' => 0,
        'total_amount' => 0,
    ];

    protected $casts = [
        'table_id' => 'integer',
        'subtotal_amount' => 'integer',
        'total_amount' => 'integer',
        'payment_expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class, 'table_id');
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianPesanan::class, 'order_id');
    }

    public function riwayatPembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'order_id');
    }

    public function scopeMenungguPembayaran(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::MENUNGGU_PEMBAYARAN
        );
    }

    public function scopeBelumSelesai(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            self::SELESAI,
            self::DIBATALKAN,
            self::KEDALUWARSA,
        ]);
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            self::MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
            self::DIBUAT => 'Dibuat',
            self::DITERIMA => 'Diterima',
            self::DIPROSES => 'Diproses',
            self::SELESAI => 'Selesai',
            self::DIBATALKAN => 'Dibatalkan',
            self::KEDALUWARSA => 'Kedaluwarsa',
            self::DIBAYAR => 'Dibayar (Status Lama)',
            self::SIAP_DIANTAR => 'Siap Diantar (Status Lama)',
            default => $status,
        };
    }

    public function bolehUbahStatusKe(string $statusBaru): bool
    {
        $transisi = [
            self::MENUNGGU_PEMBAYARAN => [
                self::DIBUAT,
                self::DIBATALKAN,
                self::KEDALUWARSA,
            ],
            self::DIBUAT => [
                self::DITERIMA,
            ],
            self::DITERIMA => [
                self::DIPROSES,
            ],
            self::DIPROSES => [
                self::SELESAI,
            ],
            self::SELESAI => [],
            self::DIBATALKAN => [],
            self::KEDALUWARSA => [],
            self::DIBAYAR => [],
            self::SIAP_DIANTAR => [],
        ];

        return in_array(
            $statusBaru,
            $transisi[$this->status] ?? [],
            true
        );
    }

    public function sudahDibayar(): bool
    {
        return in_array($this->status, [
            self::DIBUAT,
            self::DITERIMA,
            self::DIPROSES,
            self::SELESAI,
            self::DIBAYAR,
            self::SIAP_DIANTAR,
        ], true);
    }

    public function sudahSelesai(): bool
    {
        return $this->status === self::SELESAI;
    }
}
