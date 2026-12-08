<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Meja extends Model
{
    protected $table = 'tables';

    protected $fillable = [
        'number',
        'is_active',
    ];

    protected $hidden = [
        'qr_token',
    ];

    protected $casts = [
        'number' => 'integer',
        'is_active' => 'boolean',
    ];

    public function pesanan(): HasMany
    {
        return $this->hasMany(
            Pesanan::class,
            'table_id'
        );
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function urlMenu(): string
    {
        return rtrim(
            (string) config('app.url'),
            '/'
        ) . '/menu/meja/' . $this->qr_token;
    }

    protected static function booted(): void
    {
        static::creating(function (Meja $meja): void {
            $meja->qr_token = Str::random(64);
        });
    }
}
