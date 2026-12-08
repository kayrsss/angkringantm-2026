<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PenerimaanBarang extends Model
{
    protected $table = 'goods_receipts';

    protected $fillable = [
        'number',
        'restock_order_id',
        'received_by',
        'received_at',
        'notes',
    ];

    protected $casts = [
        'restock_order_id' => 'integer',
        'received_by' => 'integer',
        'received_at' => 'datetime',
    ];

    public function pesananRestok(): BelongsTo
    {
        return $this->belongsTo(
            PesananRestok::class,
            'restock_order_id'
        );
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'received_by'
        );
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(
            RincianPenerimaanBarang::class,
            'goods_receipt_id'
        );
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Penerimaan barang yang sudah dicatat tidak boleh diubah.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Riwayat penerimaan barang tidak boleh dihapus.'
            );
        });
    }
}
