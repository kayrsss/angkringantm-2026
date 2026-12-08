<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Pesanan\CheckoutCustomer;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutCustomerController extends Controller
{
    public function __invoke(
        Request $request,
        CheckoutCustomer $checkoutCustomer
    ): JsonResponse|RedirectResponse {
        $data = $request->validate([
            'token_meja' => [
                'required',
                'string',
                'regex:/\A(?:[A-Za-z0-9]{48}|[A-Za-z0-9]{64})\z/',
            ],

            'customer_name' => [
                'nullable',
                'string',
                'min:2',
                'max:50',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
                'max:17',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'min:1',
            ],

            /*
             * Pilihan varian produk.
             *
             * Null untuk produk tanpa varian.
             * Diwajibkan dan diperiksa lebih lanjut
             * oleh CheckoutCustomer jika produk
             * memiliki pilihan varian.
             */
            'items.*.variant_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:500',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $namaPelanggan = $data['customer_name'] ?? null;
        $catatan = $data['notes'] ?? null;

        /*
         * Kompatibilitas dengan menu.blade.php
         * yang masih mengirim nama pelanggan
         * melalui field notes.
         *
         * Format lama:
         *
         * Nama pelanggan: ...
         * Catatan: ...
         *
         * Dipertahankan agar checkout lama
         * tetap berjalan.
         */
        if (
            ! is_string($namaPelanggan)
            || trim($namaPelanggan) === ''
        ) {
            $formatLama = is_string($catatan)
                ? $catatan
                : '';

            $cocok = preg_match(
                '/\ANama pelanggan:\s*([^\r\n]+)'
                . '(?:\r?\nCatatan:\s*([\s\S]*))?\z/u',
                $formatLama,
                $hasil
            );

            if ($cocok !== 1) {
                throw ValidationException::withMessages([
                    'customer_name' =>
                        'Nama pelanggan wajib diisi.',
                ]);
            }

            $namaPelanggan = trim($hasil[1]);

            $catatan = isset($hasil[2])
                ? trim($hasil[2])
                : null;

            if ($catatan === '') {
                $catatan = null;
            }
        }

        /*
         * Menjalankan proses checkout.
         *
         * Semua produk dan varian diproses
         * menjadi satu pesanan.
         *
         * Validasi varian, harga, stok,
         * dan pembayaran tetap ditangani
         * oleh CheckoutCustomer.
         */
        $pesanan = $checkoutCustomer->jalankan(
            $data['token_meja'],
            $data['items'],
            $catatan,
            $namaPelanggan
        );

        /*
         * Satu halaman pembayaran QRIS
         * untuk seluruh isi keranjang.
         */
        $urlPembayaran = route(
            'customer.pembayaran',
            [
                'nomor' => $pesanan->number,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' =>
                    'Pesanan berhasil dibuat.',

                'nomor_pesanan' =>
                    $pesanan->number,

                'status' =>
                    $pesanan->status,

                'customer_name' =>
                    $pesanan->customer_name,

                'total_pembayaran' =>
                    (int) $pesanan->total_amount,

                'payment_url' =>
                    $urlPembayaran,
            ], 201);
        }

        return redirect()->to($urlPembayaran);
    }
}
