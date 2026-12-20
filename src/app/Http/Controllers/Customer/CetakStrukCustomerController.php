<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CetakStrukCustomerController extends Controller
{
    public function __invoke(
        Request $request,
        string $nomor
    ): Response {

        /*
         |--------------------------------------------------------------------------
         | 1. Cari pesanan berdasarkan nomor
         |--------------------------------------------------------------------------
         */

        $pesanan = Pesanan::query()
            ->where('number', $nomor)
            ->firstOrFail();

        /*
         |--------------------------------------------------------------------------
         | 2. Ambil token dari session Customer
         |--------------------------------------------------------------------------
         |
         | Token hanya dibuat saat checkout.
         | Tidak menerima token dari URL atau input browser.
         |
         */

        $tokenStruk = $request->session()->get(
            'struk_customer.' . $pesanan->number
        );

        abort_unless(
            is_string($tokenStruk)
            && preg_match(
                '/\A[a-f0-9]{64}\z/D',
                $tokenStruk
            ) === 1,
            403,
            'Akses struk tidak tersedia untuk sesi ini.'
        );

        /*
         |--------------------------------------------------------------------------
         | 3. Validasi hash token
         |--------------------------------------------------------------------------
         */

        $hashTersimpan = $pesanan
            ->receipt_access_token_hash;

        abort_unless(
            is_string($hashTersimpan)
            && preg_match(
                '/\A[a-f0-9]{64}\z/D',
                $hashTersimpan
            ) === 1,
            403,
            'Token akses struk belum tersedia.'
        );

        $hashToken = hash(
            'sha256',
            $tokenStruk
        );

        abort_unless(
            hash_equals(
                $hashTersimpan,
                $hashToken
            ),
            403,
            'Token akses struk tidak valid.'
        );

        /*
         |--------------------------------------------------------------------------
         | 4. Verifikasi pembayaran
         |--------------------------------------------------------------------------
         |
         | Pembayaran harus:
         | - Menggunakan QRIS
         | - Berstatus berhasil
         | - Nominal sesuai total pesanan
         |
         | Token tidak dianggap bukti pembayaran.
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
            'Struk belum tersedia karena pembayaran belum berhasil.'
        );

        /*
         |--------------------------------------------------------------------------
         | 5. Ambil data untuk struk
         |--------------------------------------------------------------------------
         */

        $pesanan->load([
            'meja',
            'rincian',
        ]);

        /*
         |--------------------------------------------------------------------------
         | 6. Tampilkan struk
         |--------------------------------------------------------------------------
         |
         | Menggunakan view struk yang sudah dibuat.
         | Tidak mengubah pesanan, stok, atau pembayaran.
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
            )
            ->header(
                'Referrer-Policy',
                'no-referrer'
            );
    }
}
