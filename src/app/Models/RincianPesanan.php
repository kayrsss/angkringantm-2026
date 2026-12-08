<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RincianPesanan extends Model
{
    protected $table = 'order_items';

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'quantity',
        'unit_price',
        'line_total',
        'notes',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'product_id' => 'integer',
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'line_total' => 'integer',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(
            Pesanan::class,
            'order_id'
        );
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(
            Produk::class,
            'product_id'
        );
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Rincian pesanan yang sudah dibuat tidak boleh diubah.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Rincian pesanan tidak boleh dihapus.'
            );
        });
    }
}
