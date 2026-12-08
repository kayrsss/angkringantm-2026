<?php

namespace App\Actions\Pemasok;

use App\Models\Pemasok;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SimpanPemasok
{
    private const KOLOM = [
        'name',
        'contact_name',
        'phone',
        'email',
        'address',
        'is_active',
    ];

    private function periksaAkses(User $pengguna): void
    {
        abort_unless(
            $pengguna->hasRole('admin_kasir'),
            403,
            'Anda tidak memiliki akses mengelola pemasok.'
        );
    }

    private function validasi(array $data): array
    {
        return Validator::make($data, [
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'contact_name' => [
                'nullable',
                'string',
                'max:150',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
            'email' => [
                'nullable',
                'email',
                'max:150',
            ],
            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ])->validate();
    }

    public function buat(
        array $data,
        User $pengguna
    ): Pemasok {
        $this->periksaAkses($pengguna);

        $data = $this->validasi($data);

        return DB::transaction(function () use (
            $data,
            $pengguna
        ): Pemasok {
            // Aturan satu pemasok juga dibatasi
            // oleh unique constraint pada database.
            abort_if(
                Pemasok::query()->exists(),
                409,
                'Pemasok utama sudah terdaftar.'
            );

            $pemasok = Pemasok::create($data);

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,
                'action' => 'create',
                'entity_type' => 'supplier',
                'entity_id' => $pemasok->id,
                'before' => null,
                'after' => $pemasok->only(self::KOLOM),
                'ip_address' => request()->ip(),
            ]);

            return $pemasok;
        }, 3);
    }

    public function ubah(
        Pemasok $pemasok,
        array $data,
        User $pengguna
    ): Pemasok {
        $this->periksaAkses($pengguna);

        $data = $this->validasi($data);

        return DB::transaction(function () use (
            $pemasok,
            $data,
            $pengguna
        ): Pemasok {
            $pemasokTerkunci = Pemasok::query()
                ->whereKey($pemasok->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $sebelum = $pemasokTerkunci->only(self::KOLOM);

            $pemasokTerkunci->fill($data);

            // Jika tidak ada perubahan,
            // tidak perlu menambah Audit Trail.
            if (! $pemasokTerkunci->isDirty()) {
                return $pemasokTerkunci;
            }

            $pemasokTerkunci->save();

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,
                'action' => 'update',
                'entity_type' => 'supplier',
                'entity_id' => $pemasokTerkunci->id,
                'before' => $sebelum,
                'after' => $pemasokTerkunci->only(self::KOLOM),
                'ip_address' => request()->ip(),
            ]);

            return $pemasokTerkunci;
        }, 3);
    }
}
