<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RincianPenerimaanBarang extends Model
{
    protected $table = 'goods_receipt_items';

    protected $fillable = [
        'goods_receipt_id',
        'restock_order_item_id',
        'product_id',
        'quantity',
    ];

    protected $casts = [
        'goods_receipt_id' => 'integer',
        'restock_order_item_id' => 'integer',
        'product_id' => 'integer',
        'quantity' => 'integer',
    ];

    public function penerimaanBarang(): BelongsTo
    {
        return $this->belongsTo(
            PenerimaanBarang::class,
            'goods_receipt_id'
        );
    }

    public function rincianPesananRestok(): BelongsTo
    {
        return $this->belongsTo(
            RincianPesananRestok::class,
            'restock_order_item_id'
        );
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(
            Produk::class,
            'product_id'
        )->withTrashed();
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Rincian penerimaan tidak boleh diubah.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Rincian penerimaan tidak boleh dihapus.'
            );
        });
    }
}
