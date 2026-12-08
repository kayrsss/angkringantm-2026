<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RiwayatAktivitas extends Model
{
    protected $table = 'audit_trails';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'before',
        'after',
        'ip_address',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'entity_id' => 'integer',
        'before' => 'array',
        'after' => 'array',
        'created_at' => 'datetime',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Audit Trail tidak boleh diubah.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Audit Trail tidak boleh dihapus.'
            );
        });
    }
}
