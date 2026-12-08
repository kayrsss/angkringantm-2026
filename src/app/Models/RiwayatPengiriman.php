<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RiwayatPengiriman extends Model
{
    protected $table = 'shipment_statuses';

    public $timestamps = false;

    protected $fillable = [
        'restock_order_id',
        'from_status',
        'to_status',
        'tracking_number',
        'nama_pengantar',
        'no_hp_pengantar',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'restock_order_id' => 'integer',
        'created_by' => 'integer',
        'created_at' => 'datetime',
    ];

    public function pesananRestok(): BelongsTo
    {
        return $this->belongsTo(
            PesananRestok::class,
            'restock_order_id'
        );
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Riwayat pengiriman tidak boleh diubah.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Riwayat pengiriman tidak boleh dihapus.'
            );
        });
    }
}
