<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Pemasok extends Model
{
    protected $table = 'suppliers';

    protected $fillable = [
        'name',
        'contact_name',
        'phone',
        'email',
        'address',
        'is_active',
    ];

    protected $casts = [
        'singleton_key' => 'integer',
        'is_active' => 'boolean',
    ];

    public function barangPemasok(): HasMany
    {
        return $this->hasMany(
            BarangPemasok::class,
            'supplier_id'
        );
    }

    public function pesananRestok(): HasMany
    {
        return $this->hasMany(
            PesananRestok::class,
            'supplier_id'
        );
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function utama(): ?self
    {
        return static::query()
            ->where('singleton_key', 1)
            ->first();
    }

    protected static function booted(): void
    {
        static::creating(function (Pemasok $pemasok): void {
            // Semua pemasok menggunakan slot yang sama.
            // Database menolak pemasok kedua.
            $pemasok->singleton_key = 1;
        });

        static::updating(function (Pemasok $pemasok): void {
            if (
                $pemasok->isDirty('singleton_key')
                || $pemasok->isDirty('id')
            ) {
                throw new LogicException(
                    'Identitas utama pemasok tidak boleh diubah.'
                );
            }
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Pemasok utama tidak boleh dihapus.'
            );
        });
    }
}
