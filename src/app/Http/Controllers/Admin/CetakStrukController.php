<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CetakStrukController extends Controller
{
    public function __invoke(
        Request $request,
        string $nomor
    ): Response {

        /*
         |--------------------------------------------------------------------------
         | 1. Periksa hak akses Admin/Kasir
         |--------------------------------------------------------------------------
         */

        $pengguna = $request->user();

        abort_unless(
            $pengguna instanceof User
            && $pengguna->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ]),
            403,
            'Anda tidak memiliki akses untuk mencetak struk.'
        );

        /*
         |--------------------------------------------------------------------------
         | 2. Ambil data pesanan
         |--------------------------------------------------------------------------
         */

        $pesanan = Pesanan::query()
            ->where('number', $nomor)
            ->with([
                'meja',
                'rincian',
            ])
            ->firstOrFail();

        /*
         |--------------------------------------------------------------------------
         | 3. Verifikasi pembayaran QRIS
         |--------------------------------------------------------------------------
         |
         | Struk hanya tersedia jika:
         | - Metode pembayaran QRIS
         | - Status pembayaran berhasil
         | - Nominal sesuai total pesanan
         |
         */

        $pembayaran = $pesanan
            ->riwayatPembayaran()
            ->where(
                'method',
                Pembayaran::METODE_QRIS
            )
            ->where(
                'status',
                Pembayaran::BERHASIL
            )
            ->where(
                'amount',
                (int) $pesanan->total_amount
            )
            ->orderByDesc('id')
            ->first();

        abort_unless(
            $pembayaran !== null,
            404,
            'Struk belum tersedia karena pembayaran belum terverifikasi.'
        );

        /*
         |--------------------------------------------------------------------------
         | 4. Tampilkan struk
         |--------------------------------------------------------------------------
         |
         | Menggunakan view:
         | resources/views/struk/pesanan.blade.php
         |
         | Tidak mengubah status pesanan,
         | pembayaran, maupun stok.
         |
         */

        return response()
            ->view(
                'struk.pesanan',
                [
                    'pesanan' => $pesanan,
                    'pembayaran' => $pembayaran,
                ]
            )
            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            )
            ->header(
                'X-Content-Type-Options',
                'nosniff'
            )
            ->header(
                'X-Frame-Options',
                'DENY'
            );
    }
}
