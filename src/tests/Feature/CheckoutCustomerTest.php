<?php

namespace Tests\Feature;

use App\Actions\Pesanan\CheckoutCustomer;
use App\Models\Meja;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Inventory\KetersediaanStok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class CheckoutCustomerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pastikan pengujian tidak menyentuh
     * database utama MariaDB.
     */
    protected function beforeRefreshingDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
        ) {
            throw new RuntimeException(
                'Pengujian dibatalkan. Database harus ' .
                'menggunakan SQLite :memory:, bukan database utama.'
            );
        }
    }

    /**
     * Membuat meja pengujian.
     */
    private function buatMeja(bool $aktif = true): Meja
    {
        return Meja::create([
            'number' => 1,
            'is_active' => $aktif,
        ]);
    }

    /**
     * Menyiapkan kategori, produk, dan stok.
     *
     * Query Builder digunakan agar fixture
     * tidak memicu event sinkronisasi stok
     * yang tidak berkaitan dengan checkout.
     */
    private function buatProduk(
        int $jumlahStok = 10,
        bool $produkAktif = true,
        bool $kategoriAktif = true
    ): int {
        $sekarang = now();

        $kategoriId = DB::table('categories')
            ->insertGetId([
                'name' => 'Makanan Pengujian',
                'sort_order' => 1,
                'is_active' => $kategoriAktif,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

        $produkId = DB::table('products')
            ->insertGetId([
                'category_id' => $kategoriId,
                'name' => 'Nasi Kucing',
                'description' => 'Produk pengujian checkout',
                'price' => 5000,
                'min_stock' => 2,
                'is_active' => $produkAktif,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

        DB::table('stocks')->insert([
            'product_id' => $produkId,
            'quantity' => $jumlahStok,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        return $produkId;
    }

    private function barang(
        int $produkId,
        int $jumlah
    ): array {
        return [
            [
                'product_id' => $produkId,
                'quantity' => $jumlah,
            ],
        ];
    }

    /**
     * Memastikan Action benar-benar
     * menolak checkout yang tidak valid.
     */
    private function pastikanDitolak(
        callable $aksi,
        string $kolom
    ): void {
        try {
            $aksi();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                $kolom,
                $exception->errors()
            );

            return;
        }

        $this->fail(
            'Checkout seharusnya ditolak oleh validasi.'
        );
    }

    public function test_checkout_berhasil_membuat_pesanan(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk(10);

        $pesanan = app(CheckoutCustomer::class)
            ->jalankan(
                $meja->qr_token,
                [
                    [
                        'product_id' => $produkId,
                        'quantity' => 2,
                        'notes' => 'Tidak pedas',
                    ],
                ],
                'Antar ke meja.'
            );

        $this->assertSame(
            Pesanan::MENUNGGU_PEMBAYARAN,
            $pesanan->status
        );

        $this->assertSame(10000, $pesanan->total_amount);

        $this->assertDatabaseHas('orders', [
            'id' => $pesanan->id,
            'table_id' => $meja->id,
            'status' => Pesanan::MENUNGGU_PEMBAYARAN,
            'subtotal_amount' => 10000,
            'total_amount' => 10000,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $pesanan->id,
            'product_id' => $produkId,
            'product_name' => 'Nasi Kucing',
            'quantity' => 2,
            'unit_price' => 5000,
            'line_total' => 10000,
            'notes' => 'Tidak pedas',
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $pesanan->id,
            'method' => Pembayaran::METODE_QRIS,
            'status' => Pembayaran::MENUNGGU,
            'amount' => 10000,
            'currency' => 'IDR',
        ]);

        $this->assertNotNull(
            $pesanan->payment_expires_at
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_checkout_tidak_mengurangi_stok_fisik(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk(10);

        app(CheckoutCustomer::class)->jalankan(
            $meja->qr_token,
            $this->barang($produkId, 3)
        );

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produkId,
            'quantity' => 10,
        ]);

        $this->assertSame(
            3,
            app(KetersediaanStok::class)
                ->jumlahReservasi($produkId)
        );

        $this->assertSame(
            7,
            10 - app(KetersediaanStok::class)
                ->jumlahReservasi($produkId)
        );
    }

    public function test_qr_meja_tidak_valid_ditolak(): void
    {
        $this->buatMeja();
        $produkId = $this->buatProduk();

        $this->pastikanDitolak(
            fn () => app(CheckoutCustomer::class)
                ->jalankan(
                    str_repeat('x', 64),
                    $this->barang($produkId, 1)
                ),
            'token_meja'
        );

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_meja_nonaktif_tidak_bisa_checkout(): void
    {
        $meja = $this->buatMeja(false);
        $produkId = $this->buatProduk();

        $this->pastikanDitolak(
            fn () => app(CheckoutCustomer::class)
                ->jalankan(
                    $meja->qr_token,
                    $this->barang($produkId, 1)
                ),
            'token_meja'
        );

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_produk_nonaktif_ditolak(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk(
            10,
            false
        );

        $this->pastikanDitolak(
            fn () => app(CheckoutCustomer::class)
                ->jalankan(
                    $meja->qr_token,
                    $this->barang($produkId, 1)
                ),
            'items'
        );

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_kategori_nonaktif_ditolak(): void
    {
        $meja = $this->buatMeja();

        $produkId = $this->buatProduk(
            10,
            true,
            false
        );

        $this->pastikanDitolak(
            fn () => app(CheckoutCustomer::class)
                ->jalankan(
                    $meja->qr_token,
                    $this->barang($produkId, 1)
                ),
            'items'
        );

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_stok_tidak_mencukupi_ditolak(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk(2);

        $this->pastikanDitolak(
            fn () => app(CheckoutCustomer::class)
                ->jalankan(
                    $meja->qr_token,
                    $this->barang($produkId, 5)
                ),
            'items'
        );

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produkId,
            'quantity' => 2,
        ]);
    }

    public function test_reservasi_mencegah_checkout_berlebihan(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk(10);

        $action = app(CheckoutCustomer::class);

        // Pelanggan pertama memesan 6.
        $action->jalankan(
            $meja->qr_token,
            $this->barang($produkId, 6)
        );

        // Pelanggan berikutnya mencoba memesan 5.
        // Sisa stok tersedia hanya 4.
        $this->pastikanDitolak(
            fn () => $action->jalankan(
                $meja->qr_token,
                $this->barang($produkId, 5)
            ),
            'items'
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);

        $this->assertSame(
            6,
            app(KetersediaanStok::class)
                ->jumlahReservasi($produkId)
        );

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produkId,
            'quantity' => 10,
        ]);
    }

    public function test_jumlah_barang_nol_ditolak(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk();

        $this->pastikanDitolak(
            fn () => app(CheckoutCustomer::class)
                ->jalankan(
                    $meja->qr_token,
                    $this->barang($produkId, 0)
                ),
            'items.0.quantity'
        );

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_harga_diambil_dari_database(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk();

        // Browser mengirim harga palsu Rp1.
        $pesanan = app(CheckoutCustomer::class)
            ->jalankan(
                $meja->qr_token,
                [
                    [
                        'product_id' => $produkId,
                        'quantity' => 2,
                        'unit_price' => 1,
                    ],
                ]
            );

        // Sistem harus menggunakan harga asli Rp5.000.
        $this->assertSame(
            10000,
            $pesanan->total_amount
        );

        $this->assertDatabaseHas('order_items', [
            'order_id' => $pesanan->id,
            'product_id' => $produkId,
            'unit_price' => 5000,
            'quantity' => 2,
            'line_total' => 10000,
        ]);
    }

    public function test_riwayat_harga_tetap_setelah_harga_berubah(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk();

        $pesanan = app(CheckoutCustomer::class)
            ->jalankan(
                $meja->qr_token,
                $this->barang($produkId, 2)
            );

        // Admin mengubah harga produk di kemudian hari.
        DB::table('products')
            ->where('id', $produkId)
            ->update([
                'price' => 7000,
                'updated_at' => now(),
            ]);

        // Harga pada transaksi lama tidak berubah.
        $this->assertDatabaseHas('order_items', [
            'order_id' => $pesanan->id,
            'unit_price' => 5000,
            'line_total' => 10000,
        ]);

        $this->assertSame(
            10000,
            $pesanan->fresh()->total_amount
        );
    }

    public function test_reservasi_dilepas_setelah_pesanan_dibatalkan(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk(10);

        $pesanan = app(CheckoutCustomer::class)
            ->jalankan(
                $meja->qr_token,
                $this->barang($produkId, 4)
            );

        $this->assertSame(
            4,
            app(KetersediaanStok::class)
                ->jumlahReservasi($produkId)
        );

        // Simulasi perubahan status oleh proses pembatalan.
        // Service pembatalan sebenarnya belum dibuat.
        DB::table('orders')
            ->where('id', $pesanan->id)
            ->update([
                'status' => Pesanan::DIBATALKAN,
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);

        $this->assertSame(
            0,
            app(KetersediaanStok::class)
                ->jumlahReservasi($produkId)
        );

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produkId,
            'quantity' => 10,
        ]);
    }

    public function test_pesanan_kedaluwarsa_belum_otomatis_melepas_reservasi(): void
    {
        $meja = $this->buatMeja();
        $produkId = $this->buatProduk(10);

        $pesanan = app(CheckoutCustomer::class)
            ->jalankan(
                $meja->qr_token,
                $this->barang($produkId, 4)
            );

        // Simulasikan waktu pembayaran yang sudah terlewati.
        DB::table('orders')
            ->where('id', $pesanan->id)
            ->update([
                'payment_expires_at' => now()->subMinute(),
                'updated_at' => now(),
            ]);

        // Reservasi tetap ada karena status belum berubah.
        $this->assertSame(
            4,
            app(KetersediaanStok::class)
                ->jumlahReservasi($produkId)
        );
    }
}
