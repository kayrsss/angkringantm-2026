<?php

namespace App\Models;

use App\Services\Inventory\SinkronkanPeringatanStok;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produk extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image_path',
        'min_stock',
        'is_active',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'price' => 'integer',
        'min_stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            Category::class,
            'category_id'
        );
    }

    public function stok(): HasOne
    {
        return $this->hasOne(
            Stok::class,
            'product_id'
        );
    }

    public function peringatanStok(): HasMany
    {
        return $this->hasMany(
            PeringatanStok::class,
            'product_id'
        );
    }

    /**
     * Satu produk dapat memiliki banyak varian.
     *
     * Contoh:
     * Nasi Kucing
     * - Tempe Orek
     * - Teri Balado
     * - Tongkol Suwir
     */
    public function varian(): HasMany
    {
        return $this->hasMany(
            VarianProduk::class,
            'product_id'
        )->orderBy('sort_order')->orderBy('id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeAvailableForMenu($query)
    {
        return $query
            ->where('is_active', true)
            ->whereHas('category', function ($categoryQuery) {
                $categoryQuery->where('is_active', true);
            });
    }

    protected static function booted(): void
    {
        static::saved(function (Produk $produk): void {
            app(SinkronkanPeringatanStok::class)
                ->jalankan($produk->id);
        });

        static::deleted(function (Produk $produk): void {
            app(SinkronkanPeringatanStok::class)
                ->jalankan($produk->id);
        });

        static::restored(function (Produk $produk): void {
            app(SinkronkanPeringatanStok::class)
                ->jalankan($produk->id);
        });
    }
}
