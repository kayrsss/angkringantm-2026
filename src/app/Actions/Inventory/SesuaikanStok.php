<?php

namespace App\Actions\Inventory;

use App\Models\MutasiStok;
use App\Models\Produk;
use App\Models\RiwayatAktivitas;
use App\Models\Stok;
use App\Models\User;
use App\Services\Inventory\KetersediaanStok;
use App\Services\Inventory\SinkronkanPeringatanStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SesuaikanStok
{
    public function __construct(
        protected KetersediaanStok $ketersediaanStok,
        protected SinkronkanPeringatanStok $sinkronkanPeringatan
    ) {
    }

    public function jalankan(
        Produk $produk,
        int $stokBaru,
        string $alasan,
        User $pengguna
    ): Stok {

        /*
        |--------------------------------------------------------------------------
        | OTORISASI PENYESUAIAN STOK
        |--------------------------------------------------------------------------
        |
        | Super Admin dan Admin/Kasir memiliki akses
        | untuk melakukan penyesuaian stok.
        |
        | Supplier dan Customer tidak memiliki akses.
        |
        */

        abort_unless(
            $pengguna->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ]),
            403,
            'Anda tidak memiliki akses untuk mengubah stok.'
        );

        $alasan = trim($alasan);

        if ($alasan === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penyesuaian stok wajib diisi.',
            ]);
        }

        if ($stokBaru < 0 || $stokBaru > 4294967295) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah stok tidak valid.',
            ]);
        }

        return DB::transaction(function () use (
            $produk,
            $stokBaru,
            $alasan,
            $pengguna
        ): Stok {
            $produkTerkunci = Produk::query()
                ->whereKey($produk->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Stok::query()->firstOrCreate(
                [
                    'product_id' => $produkTerkunci->id,
                ],
                [
                    'quantity' => 0,
                ]
            );

            $stok = Stok::query()
                ->where('product_id', $produkTerkunci->id)
                ->lockForUpdate()
                ->firstOrFail();

            $stokSebelum = (int) $stok->quantity;

            $jumlahReservasi = $this->ketersediaanStok
                ->jumlahReservasi($produkTerkunci->id);

            if ($stokBaru < $jumlahReservasi) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'Stok baru tidak boleh lebih kecil dari ' .
                        'jumlah yang sedang dipesan (' .
                        $jumlahReservasi . ').',
                ]);
            }

            if ($stokSebelum === $stokBaru) {
                $this->sinkronkanPeringatan
                    ->jalankan($produkTerkunci->id);

                return $stok;
            }

            $selisih = $stokBaru - $stokSebelum;

            $stok->update([
                'quantity' => $stokBaru,
            ]);

            MutasiStok::create([
                'product_id' => $produkTerkunci->id,
                'type' => 'adjustment',
                'quantity_change' => $selisih,
                'quantity_before' => $stokSebelum,
                'quantity_after' => $stokBaru,
                'reason' => $alasan,
                'created_by' => $pengguna->id,
            ]);

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,
                'action' => 'adjustment',
                'entity_type' => 'stock',
                'entity_id' => $produkTerkunci->id,
                'before' => [
                    'quantity' => $stokSebelum,
                ],
                'after' => [
                    'quantity' => $stokBaru,
                    'quantity_change' => $selisih,
                    'reason' => $alasan,
                ],
                'ip_address' => request()->ip(),
            ]);

            $this->sinkronkanPeringatan
                ->jalankan($produkTerkunci->id);

            return $stok->refresh();
        }, 3);
    }
}