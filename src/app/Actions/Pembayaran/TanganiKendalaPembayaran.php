<?php

namespace App\Actions\Pembayaran;

use App\Models\KendalaPembayaran;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TanganiKendalaPembayaran
{
    /*
    |--------------------------------------------------------------------------
    | MULAI PENANGANAN KENDALA
    |--------------------------------------------------------------------------
    */

    public function tangani(
        KendalaPembayaran $kendala,
        User $pengguna
    ): KendalaPembayaran {
        return $this->ubahStatus(
            $kendala,
            $pengguna,
            KendalaPembayaran::DITANGANI
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SELESAIKAN KENDALA
    |--------------------------------------------------------------------------
    */

    public function selesaikan(
        KendalaPembayaran $kendala,
        User $pengguna,
        string $catatanPenyelesaian
    ): KendalaPembayaran {
        return $this->ubahStatus(
            $kendala,
            $pengguna,
            KendalaPembayaran::SELESAI,
            $catatanPenyelesaian
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI HAK AKSES
    |--------------------------------------------------------------------------
    */

    private function periksaHakAkses(
        User $pengguna
    ): void {
        abort_unless(
            $pengguna->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ]),
            403,
            'Anda tidak memiliki akses untuk menangani kendala pembayaran.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI CATATAN PENYELESAIAN
    |--------------------------------------------------------------------------
    */

    private function validasiCatatan(
        ?string $catatan
    ): string {
        $data = Validator::make(
            [
                'resolution_notes' => trim($catatan ?? ''),
            ],
            [
                'resolution_notes' => [
                    'required',
                    'string',
                    'max:2000',
                ],
            ],
            [
                'resolution_notes.required' =>
                    'Catatan penyelesaian wajib diisi.',

                'resolution_notes.string' =>
                    'Catatan penyelesaian harus berupa teks.',

                'resolution_notes.max' =>
                    'Catatan penyelesaian maksimal 2.000 karakter.',
            ]
        )->validate();

        return $data['resolution_notes'];
    }

    /*
    |--------------------------------------------------------------------------
    | PROSES PERUBAHAN STATUS
    |--------------------------------------------------------------------------
    */

    private function ubahStatus(
        KendalaPembayaran $kendala,
        User $pengguna,
        string $statusBaru,
        ?string $catatan = null
    ): KendalaPembayaran {
        $this->periksaHakAkses($pengguna);

        if ($statusBaru === KendalaPembayaran::SELESAI) {
            $catatan = $this->validasiCatatan($catatan);
        }

        return DB::transaction(function () use (
            $kendala,
            $pengguna,
            $statusBaru,
            $catatan
        ): KendalaPembayaran {

            /*
             * Mengambil data terbaru sekaligus
             * mengunci record selama transaksi.
             */
            $kendalaTerkunci = KendalaPembayaran::query()
                ->whereKey($kendala->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * Memastikan perubahan status mengikuti
             * aturan transisi pada model.
             */
            if (
                ! $kendalaTerkunci->bolehUbahStatusKe(
                    $statusBaru
                )
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Status kendala sudah berubah atau '
                        . 'tidak dapat dilanjutkan. '
                        . 'Silakan muat ulang halaman.',
                ]);
            }

            /*
             * Menyimpan kondisi sebelum perubahan
             * untuk kebutuhan audit trail.
             */
            $sebelum = [
                'status' => $kendalaTerkunci->status,
                'resolved_by' => $kendalaTerkunci->resolved_by,
                'resolved_at' =>
                    $kendalaTerkunci->resolved_at?->toDateTimeString(),
            ];

            $dataPerubahan = [
                'status' => $statusBaru,
            ];

            /*
             * Identitas penyelesai, waktu penyelesaian,
             * dan catatan hanya diisi ketika kendala selesai.
             */
            if ($statusBaru === KendalaPembayaran::SELESAI) {
                $dataPerubahan['resolved_by'] =
                    $pengguna->id;

                $dataPerubahan['resolved_at'] =
                    now();

                $dataPerubahan['resolution_notes'] =
                    $catatan;
            }

            $kendalaTerkunci
                ->fill($dataPerubahan)
                ->save();

            /*
             * Mencatat aktivitas penanganan kendala.
             */
            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,

                'action' =>
                    $statusBaru === KendalaPembayaran::SELESAI
                        ? 'resolve_payment_issue'
                        : 'handle_payment_issue',

                'entity_type' => 'payment_issue',

                'entity_id' => $kendalaTerkunci->id,

                'before' => $sebelum,

                'after' => [
                    'status' =>
                        $kendalaTerkunci->status,

                    'resolved_by' =>
                        $kendalaTerkunci->resolved_by,

                    'resolved_at' =>
                        $kendalaTerkunci->resolved_at?->toDateTimeString(),
                ],

                'ip_address' => request()->ip(),
            ]);

            return $kendalaTerkunci->refresh();

        }, 3);
    }
}