<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RincianPesananRestok extends Model
{
    protected $table = 'restock_order_items';

    protected $fillable = [
        'restock_order_id',
        'supplier_item_id',
        'product_id',
        'product_name',
        'supplier_sku',
        'quantity',
        'received_quantity',
        'unit_price',
        'line_total',
    ];

    protected $casts = [
        'restock_order_id' => 'integer',
        'supplier_item_id' => 'integer',
        'product_id' => 'integer',
        'quantity' => 'integer',
        'received_quantity' => 'integer',
        'unit_price' => 'integer',
        'line_total' => 'integer',
    ];

    public function pesananRestok(): BelongsTo
    {
        return $this->belongsTo(
            PesananRestok::class,
            'restock_order_id'
        );
    }

    public function barangPemasok(): BelongsTo
    {
        return $this->belongsTo(
            BarangPemasok::class,
            'supplier_item_id'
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
        static::updating(function (RincianPesananRestok $rincian): void {
            $kolomTetap = [
                'restock_order_id',
                'supplier_item_id',
                'product_id',
                'product_name',
                'supplier_sku',
                'quantity',
                'unit_price',
                'line_total',
            ];

            foreach ($kolomTetap as $kolom) {
                if ($rincian->isDirty($kolom)) {
                    throw new LogicException(
                        'Rincian pesanan restok tidak boleh diubah.'
                    );
                }
            }

            if (
                $rincian->isDirty('received_quantity')
                && (
                    $rincian->received_quantity < 0
                    || $rincian->received_quantity > $rincian->quantity
                )
            ) {
                throw new LogicException(
                    'Jumlah barang diterima tidak valid.'
                );
            }
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Rincian pesanan restok tidak boleh dihapus.'
            );
        });
    }
}
