<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Pesanan\CheckoutCustomer;
use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
         |--------------------------------------------------------------------------
         | CHECKOUT CUSTOMER
         |--------------------------------------------------------------------------
         |
         | Validasi stok, harga, varian,
         | reservasi, dan pembayaran Midtrans
         | tetap menggunakan service asli.
         |
         */

        $pesanan = $checkoutCustomer->jalankan(
            $data['token_meja'],
            $data['items'],
            $catatan,
            $namaPelanggan
        );

        /*
         |--------------------------------------------------------------------------
         | AKSES PEMBATALAN CUSTOMER
         |--------------------------------------------------------------------------
         |
         | Hanya session browser yang berhasil
         | melakukan checkout yang diberi akses
         | untuk meminta pembatalan pesanan.
         |
         | Penanda ini BUKAN bukti pembayaran.
         | Backend pembatalan nantinya tetap
         | wajib memverifikasi status Midtrans.
         |
         */

        $request->session()->put(
            'pembatalan_customer.' . $pesanan->number,
            (int) $pesanan->getKey()
        );

        /*
         |--------------------------------------------------------------------------
         | REV-STRUK-02
         | TOKEN AKSES STRUK CUSTOMER
         |--------------------------------------------------------------------------
         |
         | Token dibuat hanya untuk pesanan baru.
         |
         | Database menyimpan SHA-256.
         | Session menyimpan token asli.
         |
         | Token ini bukan bukti pembayaran.
         | Pembayaran tetap diverifikasi
         | melalui data Midtrans di server.
         |
         */

        $tokenStruk = bin2hex(
            random_bytes(32)
        );

        $hashToken = hash(
            'sha256',
            $tokenStruk
        );

        /*
         * Simpan hash menggunakan transaksi
         * terpisah tanpa mengubah data
         * pembayaran, stok, atau status.
         */
        try {
            DB::transaction(
                function () use (
                    $pesanan,
                    $hashToken
                ): void {

                    $pesananTerkunci = Pesanan::query()
                        ->whereKey($pesanan->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    /*
                     * Token hanya dibuat sekali.
                     * Hindari penimpaan token lama.
                     */
                    if (
                        $pesananTerkunci
                            ->receipt_access_token_hash !== null
                    ) {
                        throw new \LogicException(
                            'Token akses struk sudah tersedia.'
                        );
                    }

                    $pesananTerkunci->update([
                        'receipt_access_token_hash' =>
                            $hashToken,
                    ]);
                },
                3
            );

            /*
             * Token asli hanya disimpan
             * pada session browser Customer.
             */
            $request->session()->put(
                'struk_customer.' . $pesanan->number,
                $tokenStruk
            );

        } catch (\Throwable $exception) {

            /*
             * Pesanan dan QRIS mungkin sudah
             * berhasil dibuat sebelum langkah ini.
             *
             * Jangan membuat checkout kedua
             * atau pembayaran baru otomatis.
             */
            report($exception);
        }

        /*
         |--------------------------------------------------------------------------
         | URL PEMBAYARAN QRIS
         |--------------------------------------------------------------------------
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
