<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeringatanStok extends Model
{
    protected $table = 'stock_alerts';

    protected $fillable = [
        'product_id',
        'stock_quantity',
        'minimum_quantity',
        'status',
        'detected_at',
        'resolved_at',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'stock_quantity' => 'integer',
        'minimum_quantity' => 'integer',
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function produk(): BelongsTo
    {
        return $this->belongsTo(
            Produk::class,
            'product_id'
        )->withTrashed();
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSelesai($query)
    {
        return $query->where('status', 'resolved');
    }
}
