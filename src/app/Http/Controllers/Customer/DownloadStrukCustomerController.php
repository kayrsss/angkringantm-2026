<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DownloadStrukCustomerController extends Controller
{
    public function __invoke(
        Request $request,
        string $nomor
    ): Response {

        /*
        |--------------------------------------------------------------------------
        | 1. Cari pesanan
        |--------------------------------------------------------------------------
        */

        $pesanan = Pesanan::query()
            ->where('number', $nomor)
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | 2. Periksa token akses Customer
        |--------------------------------------------------------------------------
        |
        | Token berasal dari session checkout.
        | Tidak menerima token dari URL.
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
        | 3. Cocokkan hash token
        |--------------------------------------------------------------------------
        */

        $hashTersimpan = $pesanan->receipt_access_token_hash;

        abort_unless(
            is_string($hashTersimpan)
            && preg_match(
                '/\A[a-f0-9]{64}\z/D',
                $hashTersimpan
            ) === 1,
            403,
            'Token akses struk belum tersedia.'
        );

        abort_unless(
            hash_equals(
                $hashTersimpan,
                hash('sha256', $tokenStruk)
            ),
            403,
            'Token akses struk tidak valid.'
        );

        /*
        |--------------------------------------------------------------------------
        | 4. Verifikasi pembayaran QRIS
        |--------------------------------------------------------------------------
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
        | 5. Ambil data struk
        |--------------------------------------------------------------------------
        */

        $pesanan->load([
            'meja',
            'rincian',
        ]);

        /*
        |--------------------------------------------------------------------------
        | 6. Generate PDF
        |--------------------------------------------------------------------------
        |
        | PDF hanya dibuat di memori.
        | Tidak menyimpan file ke server.
        | Tidak mengubah database atau transaksi.
        |
        */

        $pdf = Pdf::loadView(
            'struk.pesanan-pdf',
            [
                'pesanan' => $pesanan,
                'pembayaran' => $pembayaran,
            ]
        )->setPaper(
            [0, 0, 226.77, 841.89],
            'portrait'
        );

        $namaFile = 'Struk-'
            . $pesanan->number
            . '.pdf';

        /*
        |--------------------------------------------------------------------------
        | 7. Kirim file ke Customer
        |--------------------------------------------------------------------------
        */

        return response(
            $pdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',

                'Content-Disposition' =>
                    'attachment; filename="' . $namaFile . '"',

                'Cache-Control' =>
                    'private, no-store, max-age=0',

                'X-Content-Type-Options' =>
                    'nosniff',

                'X-Frame-Options' =>
                    'DENY',

                'Referrer-Policy' =>
                    'no-referrer',
            ]
        );
    }
}
