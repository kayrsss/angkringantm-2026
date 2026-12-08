<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PesananRestok extends Model
{
    protected $table = 'restock_orders';

    public const DIAJUKAN = 'diajukan';
    public const DIKONFIRMASI = 'dikonfirmasi';
    public const DIPROSES = 'diproses';
    public const DIKIRIM = 'dikirim';
    public const DITERIMA_SEBAGIAN = 'diterima_sebagian';
    public const SELESAI = 'selesai';
    public const DITOLAK = 'ditolak';
    public const DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'number',
        'supplier_id',
        'created_by',
        'status',
        'total_amount',
        'notes',
        'submitted_at',
        'shipped_at',
        'completed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'supplier_id' => 'integer',
        'created_by' => 'integer',
        'total_amount' => 'integer',
        'submitted_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(
            Pemasok::class,
            'supplier_id'
        );
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(
            RincianPesananRestok::class,
            'restock_order_id'
        );
    }

    public function riwayatPengiriman(): HasMany
    {
        return $this->hasMany(
            RiwayatPengiriman::class,
            'restock_order_id'
        );
    }

    public function scopeDiajukan(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::DIAJUKAN
        );
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            self::DIAJUKAN => 'Diajukan',
            self::DIKONFIRMASI => 'Dikonfirmasi',
            self::DIPROSES => 'Diproses',
            self::DIKIRIM => 'Dikirim',
            self::DITERIMA_SEBAGIAN => 'Diterima Sebagian',
            self::SELESAI => 'Selesai',
            self::DITOLAK => 'Ditolak',
            self::DIBATALKAN => 'Dibatalkan',
            default => $status,
        };
    }

    protected static function booted(): void
    {
        static::updating(function (PesananRestok $pesanan): void {
            $kolomTetap = [
                'number',
                'supplier_id',
                'created_by',
                'total_amount',
                'notes',
                'submitted_at',
            ];

            foreach ($kolomTetap as $kolom) {
                if ($pesanan->isDirty($kolom)) {
                    throw new LogicException(
                        'Isi pesanan restok yang sudah diajukan ' .
                        'tidak boleh diubah.'
                    );
                }
            }
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Pesanan restok tidak boleh dihapus.'
            );
        });
    }
}
