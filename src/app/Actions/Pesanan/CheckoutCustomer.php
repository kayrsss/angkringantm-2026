<?php

namespace App\Actions\Pesanan;

use App\Models\Meja;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Stok;
use App\Models\VarianProduk;
use App\Services\Pembayaran\MidtransQris;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutCustomer
{
    public function jalankan(
        string $tokenMeja,
        array $items,
        ?string $catatan = null,
        ?string $namaPelanggan = null
    ): Pesanan {
        $namaBersih = preg_replace(
            '/\s+/u',
            ' ',
            strip_tags(trim((string) $namaPelanggan))
        );

        $data = Validator::make([
            'token_meja' => $tokenMeja,
            'customer_name' => $namaBersih,
            'items' => $items,
            'notes' => $catatan,
        ], [
            'token_meja' => [
                'required',
                'string',
                'regex:/\A(?:[A-Za-z0-9]{48}|[A-Za-z0-9]{64})\z/',
            ],
            'customer_name' => [
                'required',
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
        ])->validate();

        if (
            trim((string) config('midtrans.server_key', '')) === ''
        ) {
            throw ValidationException::withMessages([
                'payment' =>
                    'Pembayaran QRIS belum dikonfigurasi. Hubungi kasir.',
            ]);
        }

        $daftarItem = collect($data['items']);

        $productIds = $daftarItem
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $pesanan = DB::transaction(function () use (
            $data,
            $daftarItem,
            $productIds
        ): Pesanan {
            $meja = Meja::query()
                ->where('qr_token', $data['token_meja'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($meja === null) {
                throw ValidationException::withMessages([
                    'token_meja' =>
                        'QR meja tidak valid atau meja tidak aktif.',
                ]);
            }

            $produkTerkunci = Produk::query()
                ->availableForMenu()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (
                $produkTerkunci->count() !== count($productIds)
            ) {
                throw ValidationException::withMessages([
                    'items' =>
                        'Ada produk yang tidak tersedia di menu.',
                ]);
            }

            $stokTerkunci = Stok::query()
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            /*
             * PRD opsi B:
             * Stok ditahan sampai pesanan selesai.
             * Stok fisik dikurangi pada status Selesai.
             */
            $statusReservasi = [
                Pesanan::MENUNGGU_PEMBAYARAN,
                Pesanan::DIBUAT,
                Pesanan::DITERIMA,
                Pesanan::DIPROSES,
                Pesanan::DIBAYAR,
                Pesanan::SIAP_DIANTAR,
            ];

            $barisReservasi = DB::table('order_items')
                ->join(
                    'orders',
                    'orders.id',
                    '=',
                    'order_items.order_id'
                )
                ->whereIn(
                    'order_items.product_id',
                    $productIds
                )
                ->whereIn(
                    'orders.status',
                    $statusReservasi
                )
                ->select([
                    'order_items.product_id',
                    'order_items.quantity',
                ])
                ->lockForUpdate()
                ->get();

            $reservasi = $barisReservasi
                ->groupBy('product_id')
                ->map(
                    fn ($baris): int =>
                        (int) $baris->sum('quantity')
                );

            /*
             * Ambil pilihan varian dari database.
             *
             * Jika tabel belum tersedia, checkout
             * produk lama tetap dapat digunakan.
             */
            $varianPerProduk = Schema::hasTable(
                'product_variants'
            )
                ? VarianProduk::query()
                    ->whereIn('product_id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->groupBy('product_id')
                : collect();

            $rincianPesanan = [];
            $jumlahPerProduk = [];
            $kombinasiTerpakai = [];
            $total = 0;

            foreach ($daftarItem as $item) {
                $productId = (int) $item['product_id'];
                $jumlah = (int) $item['quantity'];

                $variantId = isset($item['variant_id'])
                    ? (int) $item['variant_id']
                    : null;

                $produk = $produkTerkunci->get($productId);

                $pilihanVarian = $varianPerProduk->get(
                    $productId,
                    collect()
                );

                /*
                 * Produk yang mempunyai varian wajib
                 * menggunakan pilihan varian yang valid.
                 */
                if (
                    $pilihanVarian->isNotEmpty()
                    && $variantId === null
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Pilih varian untuk produk '
                            . $produk->name . '.',
                    ]);
                }

                /*
                 * Produk tanpa varian tidak boleh
                 * menerima variant_id sembarangan.
                 */
                if (
                    $pilihanVarian->isEmpty()
                    && $variantId !== null
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Produk ' . $produk->name
                            . ' tidak memiliki pilihan varian.',
                    ]);
                }

                $varian = $variantId !== null
                    ? $pilihanVarian->firstWhere(
                        'id',
                        $variantId
                    )
                    : null;

                if (
                    $variantId !== null
                    && (
                        $varian === null
                        || ! $varian->is_active
                    )
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Varian produk tidak tersedia '
                            . 'atau sudah dinonaktifkan.',
                    ]);
                }

                /*
                 * Satu produk boleh muncul beberapa kali
                 * jika variant_id berbeda.
                 *
                 * Kombinasi produk dan varian yang sama
                 * tidak boleh dikirim dua kali.
                 */
                $kunciKombinasi = $productId
                    . ':'
                    . ($variantId ?? 'tanpa-varian');

                if (
                    isset(
                        $kombinasiTerpakai[$kunciKombinasi]
                    )
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Ada produk dan varian yang '
                            . 'tercantum lebih dari sekali.',
                    ]);
                }

                $kombinasiTerpakai[$kunciKombinasi] = true;

                /*
                 * Jumlah semua varian digabungkan
                 * untuk pemeriksaan stok produk utama.
                 */
                $jumlahPerProduk[$productId] =
                    ($jumlahPerProduk[$productId] ?? 0)
                    + $jumlah;

                /*
                 * Harga selalu berasal dari database.
                 * Browser tidak dapat menentukan harga.
                 */
                $harga = (
                    $varian !== null
                    && $varian->price_override !== null
                )
                    ? (int) $varian->price_override
                    : (int) $produk->price;

                if (
                    $harga <= 0
                    || $harga > intdiv(PHP_INT_MAX, $jumlah)
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Harga produk tidak valid.',
                    ]);
                }

                $subtotal = $harga * $jumlah;

                if ($subtotal > PHP_INT_MAX - $total) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Total pesanan melebihi batas.',
                    ]);
                }

                $total += $subtotal;

                /*
                 * Nama varian disimpan pada snapshot
                 * nama item agar terlihat pada rincian
                 * pesanan Admin maupun laporan.
                 */
                $namaProduk = $produk->name;

                if ($varian !== null) {
                    $namaProduk .= ' - ' . $varian->name;
                }

                if (mb_strlen($namaProduk) > 150) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Gabungan nama produk dan varian '
                            . 'terlalu panjang.',
                    ]);
                }

                $rincianPesanan[] = [
                    'product_id' => $produk->id,
                    'product_name' => $namaProduk,
                    'quantity' => $jumlah,
                    'unit_price' => $harga,
                    'line_total' => $subtotal,
                    'notes' => $item['notes'] ?? null,
                ];
            }

            /*
             * Periksa total stok per produk.
             *
             * Contoh:
             * Tempe Orek: 2
             * Teri Balado: 3
             *
             * Total stok Nasi Kucing yang diperlukan: 5
             */
            foreach (
                $jumlahPerProduk as $productId => $jumlah
            ) {
                $produk = $produkTerkunci->get($productId);
                $stok = $stokTerkunci->get($productId);

                $stokFisik = (int) (
                    $stok?->quantity ?? 0
                );

                $stokDireservasi = (int) $reservasi->get(
                    $productId,
                    0
                );

                $stokTersedia = max(
                    0,
                    $stokFisik - $stokDireservasi
                );

                if ($jumlah > $stokTersedia) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Stok ' . $produk->name
                            . ' tidak mencukupi. Tersedia: '
                            . $stokTersedia . '.',
                    ]);
                }
            }

            $kedaluwarsa = now()->addMinutes(15);

            /*
             * Semua produk dan varian dibuat
             * dalam satu pesanan.
             */
            $pesanan = Pesanan::create([
                'number' =>
                    'ORD-' . (string) Str::ulid(),
                'customer_name' =>
                    $data['customer_name'],
                'table_id' => $meja->id,
                'status' =>
                    Pesanan::MENUNGGU_PEMBAYARAN,
                'subtotal_amount' => $total,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'payment_expires_at' =>
                    $kedaluwarsa,
            ]);

            foreach ($rincianPesanan as $rincian) {
                $pesanan->rincian()->create($rincian);
            }

            /*
             * Satu riwayat pembayaran QRIS
             * untuk seluruh item pesanan.
             */
            $pesanan->riwayatPembayaran()->create([
                'reference' =>
                    'PAY-' . (string) Str::ulid(),
                'method' => Pembayaran::METODE_QRIS,
                'status' => Pembayaran::MENUNGGU,
                'amount' => $total,
                'currency' => 'IDR',
                'expires_at' => $kedaluwarsa,
            ]);

            return $pesanan;
        }, 3);

        $pembayaran = $pesanan
            ->riwayatPembayaran()
            ->orderByDesc('id')
            ->firstOrFail();

        try {
            /*
             * Callback untuk mengarahkan pelanggan
             * kembali ke halaman pembayaran setelah
             * melakukan simulasi GoPay.
             *
             * Callback bukan bukti pembayaran berhasil.
             */
            $callbackUrl = route(
                'customer.pembayaran',
                [
                    'nomor' => $pesanan->number,
                ]
            );

            /*
             * API Midtrans tetap dipanggil
             * setelah transaksi database selesai.
             *
             * Sandbox menghasilkan QRIS dan Deeplink.
             * Production tetap menggunakan QRIS.
             */
            $hasilQris = app(
                MidtransQris::class
            )->buatQris(
                (string) $pembayaran->reference,
                (int) $pembayaran->amount,
                $pesanan->created_at,
                $callbackUrl
            );

            DB::transaction(function () use (
                $pembayaran,
                $hasilQris
            ): void {
                $pembayaranTerkunci =
                    Pembayaran::query()
                        ->whereKey(
                            $pembayaran->getKey()
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                /*
                 * QRIS dan Deeplink berhasil diterbitkan
                 * bukan berarti Customer sudah membayar.
                 *
                 * Status pembayaran tidak diubah.
                 */
                $pembayaranTerkunci->update([
                    'provider' =>
                        $hasilQris['provider'],

                    'provider_transaction_id' =>
                        $hasilQris[
                            'provider_transaction_id'
                        ],

                    'qr_image_url' =>
                        $hasilQris['qr_image_url'],

                    'deeplink_url' =>
                        $hasilQris['deeplink_url'] ?? null,

                    'qr_string' =>
                        $hasilQris['qr_string'],
                ]);
            }, 3);
        } catch (Throwable $exception) {
            report($exception);

            /*
             * Jangan membuat charge kedua otomatis.
             * Transaksi pertama mungkin sudah tercatat.
             */
            throw ValidationException::withMessages([
                'payment' =>
                    'Pesanan ' . $pesanan->number
                    . ' sudah tercatat, tetapi QRIS '
                    . 'belum dapat dipastikan. '
                    . 'Simpan nomor pesanan dan '
                    . 'hubungi kasir. '
                    . 'Jangan checkout ulang sebelum '
                    . 'statusnya diperiksa.',
            ]);
        }

        return $pesanan->load([
            'meja',
            'rincian',
            'riwayatPembayaran',
        ]);
    }
}