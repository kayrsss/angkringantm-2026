<?php

namespace App\Actions\Meja;

use App\Models\Meja;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PutarTokenMeja
{
    public function jalankan(
        Meja $meja,
        User $pengguna
    ): Meja {
        abort_unless(
            $pengguna->hasRole('admin_kasir'),
            403,
            'Anda tidak memiliki akses untuk mengganti QR meja.'
        );

        return DB::transaction(function () use (
            $meja,
            $pengguna
        ): Meja {
            $mejaTerkunci = Meja::query()
                ->whereKey($meja->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $mejaTerkunci->forceFill([
                'qr_token' => Str::random(64),
            ])->save();

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,
                'action' => 'rotate_qr',
                'entity_type' => 'table',
                'entity_id' => $mejaTerkunci->id,
                'before' => null,
                'after' => [
                    'description' =>
                        'Token QR meja berhasil diganti.',
                ],
                'ip_address' => request()->ip(),
            ]);

            return $mejaTerkunci->refresh();
        }, 3);
    }
}
