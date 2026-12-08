<?php

namespace App\Actions\Restok;

use App\Models\BarangPemasok;
use App\Models\PesananRestok;
use App\Models\RiwayatAktivitas;
use App\Models\RiwayatPengiriman;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UbahStatusRestok
{
    /*
    |--------------------------------------------------------------------------
    | ATURAN PEMBATALAN PESANAN
    |--------------------------------------------------------------------------
    */

    public static function bolehDibatalkan(
        string $status
    ): bool {
        return in_array(
            $status,
            [
                PesananRestok::DIAJUKAN,
                PesananRestok::DIKONFIRMASI,
                PesananRestok::DIPROSES,
            ],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROSES PERUBAHAN STATUS
    |--------------------------------------------------------------------------
    */

    public function jalankan(
        PesananRestok $pesanan,
        string $statusBaru,
        User $pengguna,
        ?string $catatan = null,
        ?string $nomorPengiriman = null,
        ?string $namaPengantar = null,
        ?string $noHpPengantar = null
    ): RiwayatPengiriman {
        $supplier = $pengguna->hasRole('supplier');

        $admin = $pengguna->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]);

        abort_unless(
            $supplier || $admin,
            403,
            'Anda tidak memiliki akses mengubah status restok.'
        );

        $wajibIdentitasPengantar =
            $statusBaru === PesananRestok::DIKIRIM;

        /*
        |--------------------------------------------------------------------------
        | VALIDASI DATA
        |--------------------------------------------------------------------------
        */

        $data = Validator::make([
            'status' => $statusBaru,
            'notes' => $catatan,
            'tracking_number' => $nomorPengiriman,
            'nama_pengantar' => $namaPengantar,
            'no_hp_pengantar' => $noHpPengantar,
        ], [
            'status' => [
                'required',
                'string',
                Rule::in([
                    PesananRestok::DIKONFIRMASI,
                    PesananRestok::DIPROSES,
                    PesananRestok::DIKIRIM,
                    PesananRestok::DITOLAK,
                    PesananRestok::DIBATALKAN,
                ]),
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'tracking_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'nama_pengantar' => [
                Rule::requiredIf($wajibIdentitasPengantar),
                'nullable',
                'string',
                'max:100',
            ],
            'no_hp_pengantar' => [
                Rule::requiredIf($wajibIdentitasPengantar),
                'nullable',
                'string',
                'max:20',
                'regex:/^(?:\+62|62|0)8[0-9]{8,11}$/',
            ],
        ], [
            'nama_pengantar.required' =>
                'Nama pengantar barang wajib diisi.',

            'no_hp_pengantar.required' =>
                'Nomor HP pengantar wajib diisi.',

            'no_hp_pengantar.regex' =>
                'Format nomor HP pengantar tidak valid.',
        ])->validate();

        $catatan = trim(
            (string) ($data['notes'] ?? '')
        );

        $nomorPengiriman = trim(
            (string) ($data['tracking_number'] ?? '')
        );

        $namaPengantar = trim(
            (string) ($data['nama_pengantar'] ?? '')
        );

        $noHpPengantar = trim(
            (string) ($data['no_hp_pengantar'] ?? '')
        );

        if (
            in_array(
                $statusBaru,
                [
                    PesananRestok::DITOLAK,
                    PesananRestok::DIBATALKAN,
                ],
                true
            )
            && $catatan === ''
        ) {
            throw ValidationException::withMessages([
                'notes' =>
                    'Alasan penolakan atau pembatalan wajib diisi.',
            ]);
        }

        if (
            $statusBaru !== PesananRestok::DIKIRIM
            && $nomorPengiriman !== ''
        ) {
            throw ValidationException::withMessages([
                'tracking_number' =>
                    'Nomor pengiriman hanya boleh diisi ' .
                    'ketika barang dikirim.',
            ]);
        }

        return DB::transaction(function () use (
            $pesanan,
            $statusBaru,
            $pengguna,
            $supplier,
            $admin,
            $catatan,
            $nomorPengiriman,
            $namaPengantar,
            $noHpPengantar
        ): RiwayatPengiriman {

            $pesananTerkunci = PesananRestok::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $statusLama = $pesananTerkunci->status;

            /*
            |--------------------------------------------------------------------------
            | TRANSISI STATUS SUPPLIER
            |--------------------------------------------------------------------------
            */

            $transisiSupplier = [
                PesananRestok::DIAJUKAN => [
                    PesananRestok::DIKONFIRMASI,
                    PesananRestok::DITOLAK,
                ],

                PesananRestok::DIKONFIRMASI => [
                    PesananRestok::DIPROSES,
                ],

                PesananRestok::DIPROSES => [
                    PesananRestok::DIKIRIM,
                ],
            ];

            $boleh = false;

            if ($supplier) {
                $boleh = in_array(
                    $statusBaru,
                    $transisiSupplier[$statusLama] ?? [],
                    true
                );
            }

            /*
            |--------------------------------------------------------------------------
            | TRANSISI STATUS ADMIN
            |--------------------------------------------------------------------------
            |
            | Admin hanya dapat membatalkan pesanan
            | selama barang belum dikirim.
            |
            */

            if (
                $admin
                && $statusBaru === PesananRestok::DIBATALKAN
            ) {
                $boleh = static::bolehDibatalkan(
                    $statusLama
                );
            }

            if (! $boleh) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Perubahan status dari ' .
                        PesananRestok::labelStatus($statusLama) .
                        ' ke ' .
                        PesananRestok::labelStatus($statusBaru) .
                        ' tidak diizinkan.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | PENGURANGAN STOK SUPPLIER SAAT DIKIRIM
            |--------------------------------------------------------------------------
            |
            | Stok berkurang hanya ketika status berubah
            | dari DIPROSES menjadi DIKIRIM.
            |
            | Semua barang diperiksa terlebih dahulu.
            | Jika ada stok kurang, transaksi dibatalkan.
            |
            | Stok Angkringan tidak berubah di sini.
            |
            */

            if ($statusBaru === PesananRestok::DIKIRIM) {
                $rincian = $pesananTerkunci->rincian()
                    ->orderBy('supplier_item_id')
                    ->get();

                if ($rincian->isEmpty()) {
                    throw ValidationException::withMessages([
                        'status' =>
                            'Pesanan restok tidak memiliki rincian barang.',
                    ]);
                }

                $perubahanStok = [];

                foreach ($rincian as $item) {
                    $jumlah = (int) $item->quantity;

                    if ($jumlah <= 0) {
                        throw ValidationException::withMessages([
                            'status' =>
                                'Jumlah barang yang akan dikirim tidak valid.',
                        ]);
                    }

                    $barang = BarangPemasok::query()
                        ->whereKey($item->supplier_item_id)
                        ->where(
                            'supplier_id',
                            $pesananTerkunci->supplier_id
                        )
                        ->lockForUpdate()
                        ->first();

                    if (! $barang) {
                        throw ValidationException::withMessages([
                            'status' =>
                                'Barang dalam pesanan tidak ditemukan ' .
                                'pada katalog supplier yang sesuai.',
                        ]);
                    }

                    $stokSebelum = (int) $barang->stock_quantity;

                    if ($stokSebelum < $jumlah) {
                        throw ValidationException::withMessages([
                            'status' =>
                                'Persediaan ' . $barang->name .
                                ' tidak cukup. Tersedia ' .
                                $stokSebelum . ' ' . $barang->unit .
                                ', perlu ' . $jumlah . ' ' .
                                $barang->unit . '.',
                        ]);
                    }

                    $perubahanStok[] = [
                        'barang' => $barang,
                        'jumlah' => $jumlah,
                        'sebelum' => $stokSebelum,
                        'sesudah' => $stokSebelum - $jumlah,
                    ];
                }

                /*
                |--------------------------------------------------------------------------
                | SIMPAN STOK DAN RIWAYAT PERUBAHAN
                |--------------------------------------------------------------------------
                */

                foreach ($perubahanStok as $perubahanBarang) {
                    $barang = $perubahanBarang['barang'];

                    $barang->update([
                        'stock_quantity' =>
                            $perubahanBarang['sesudah'],
                    ]);

                    RiwayatAktivitas::create([
                        'user_id' => $pengguna->id,
                        'action' => 'update',
                        'entity_type' => 'supplier_item',
                        'entity_id' => $barang->id,

                        'before' => [
                            'stock_quantity' =>
                                $perubahanBarang['sebelum'],
                        ],

                        'after' => [
                            'stock_quantity' =>
                                $perubahanBarang['sesudah'],

                            'quantity_change' =>
                                -$perubahanBarang['jumlah'],

                            'reason' =>
                                'Pengiriman pesanan restok ' .
                                $pesananTerkunci->number,

                            'restock_order_id' =>
                                $pesananTerkunci->id,
                        ],

                        'ip_address' => request()->ip(),
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | PERUBAHAN STATUS PESANAN RESTOK
            |--------------------------------------------------------------------------
            */

            $perubahan = [
                'status' => $statusBaru,
            ];

            if ($statusBaru === PesananRestok::DIKIRIM) {
                $perubahan['shipped_at'] = now();
            }

            if ($statusBaru === PesananRestok::DIBATALKAN) {
                $perubahan['cancelled_at'] = now();
            }

            $pesananTerkunci->update($perubahan);

            /*
            |--------------------------------------------------------------------------
            | RIWAYAT STATUS DAN IDENTITAS PENGANTAR
            |--------------------------------------------------------------------------
            */

            $catatanRiwayat = $catatan !== ''
                ? $catatan
                : null;

            if ($statusBaru === PesananRestok::DIBATALKAN) {
                $catatanRiwayat =
                    'Dibatalkan oleh Admin: ' . $catatan;
            }

            $dataRiwayat = [
                'restock_order_id' => $pesananTerkunci->id,
                'from_status' => $statusLama,
                'to_status' => $statusBaru,

                'tracking_number' =>
                    $nomorPengiriman !== ''
                        ? $nomorPengiriman
                        : null,

                'notes' => $catatanRiwayat,

                'created_by' => $pengguna->id,
            ];

            if ($statusBaru === PesananRestok::DIKIRIM) {
                $dataRiwayat['nama_pengantar'] =
                    $namaPengantar;

                $dataRiwayat['no_hp_pengantar'] =
                    $noHpPengantar;
            }

            $riwayat = RiwayatPengiriman::create(
                $dataRiwayat
            );

            /*
            |--------------------------------------------------------------------------
            | AUDIT TRAIL PERUBAHAN STATUS
            |--------------------------------------------------------------------------
            */

            $dataAudit = [
                'status' => $statusBaru,

                'notes' =>
                    $catatan !== ''
                        ? $catatan
                        : null,

                'tracking_number' =>
                    $nomorPengiriman !== ''
                        ? $nomorPengiriman
                        : null,
            ];

            if ($statusBaru === PesananRestok::DIKIRIM) {
                $dataAudit['nama_pengantar'] =
                    $namaPengantar;

                $dataAudit['no_hp_pengantar'] =
                    $noHpPengantar;
            }

            if ($statusBaru === PesananRestok::DIBATALKAN) {
                $dataAudit['reason'] = $catatan;

                $dataAudit['cancelled_at'] =
                    $pesananTerkunci->cancelled_at?->toDateTimeString();
            }

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,

                'action' =>
                    $statusBaru === PesananRestok::DIBATALKAN
                        ? 'cancel'
                        : 'status_change',

                'entity_type' => 'restock_order',

                'entity_id' => $pesananTerkunci->id,

                'before' => [
                    'status' => $statusLama,
                ],

                'after' => $dataAudit,

                'ip_address' => request()->ip(),
            ]);

            return $riwayat;

        }, 3);
    }
}