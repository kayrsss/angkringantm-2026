<?php

namespace Tests\Feature;

use App\Actions\Pesanan\CheckoutCustomer;
use App\Actions\Pesanan\KedaluwarsakanPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Inventory\KetersediaanStok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class KedaluwarsaPembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
        ) {
            throw new RuntimeException(
                'Test dibatalkan. Gunakan SQLite :memory:.'
            );
        }
    }

    private function buatPesanan(): Pesanan
    {
        $sekarang = now();
        $tokenMeja = str_repeat('a', 64);

        DB::table('tables')->insert([
            'number' => 1,
            'qr_token' => $tokenMeja,
            'is_active' => true,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        $kategoriId = DB::table('categories')
            ->insertGetId([
                'name' => 'Makanan Pengujian',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

        $produkId = DB::table('products')
            ->insertGetId([
                'category_id' => $kategoriId,
                'name' => 'Nasi Kucing',
                'description' => 'Produk test kedaluwarsa',
                'price' => 5000,
                'min_stock' => 2,
                'is_active' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

        DB::table('stocks')->insert([
            'product_id' => $produkId,
            'quantity' => 10,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        return app(CheckoutCustomer::class)->jalankan(
            $tokenMeja,
            [
                [
                    'product_id' => $produkId,
                    'quantity' => 4,
                ],
            ]
        );
    }

    private function lewatkanBatasWaktu(
        Pesanan $pesanan
    ): void {
        DB::table('orders')
            ->where('id', $pesanan->id)
            ->update([
                'payment_expires_at' => now()->subMinute(),
                'updated_at' => now(),
            ]);

        DB::table('payments')
            ->where('order_id', $pesanan->id)
            ->update([
                'expires_at' => now()->subMinute(),
                'updated_at' => now(),
            ]);
    }

    public function test_pesanan_kedaluwarsa_melepas_reservasi(): void
    {
        $pesanan = $this->buatPesanan();

        $produkId = $pesanan->rincian()
            ->firstOrFail()
            ->product_id;

        $this->assertSame(
            4,
            app(KetersediaanStok::class)
                ->jumlahReservasi($produkId)
        );

        $this->lewatkanBatasWaktu($pesanan);

        $jumlah = app(KedaluwarsakanPesanan::class)
            ->jalankan();

        $this->assertSame(1, $jumlah);

        $this->assertDatabaseHas('orders', [
            'id' => $pesanan->id,
            'status' => Pesanan::KEDALUWARSA,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $pesanan->id,
            'status' => Pembayaran::KEDALUWARSA,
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

    public function test_belum_jatuh_tempo_tidak_diproses(): void
    {
        $pesanan = $this->buatPesanan();

        $jumlah = app(KedaluwarsakanPesanan::class)
            ->jalankan();

        $this->assertSame(0, $jumlah);

        $this->assertSame(
            Pesanan::MENUNGGU_PEMBAYARAN,
            $pesanan->fresh()->status
        );

        $this->assertSame(
            Pembayaran::MENUNGGU,
            $pesanan->riwayatPembayaran()
                ->firstOrFail()
                ->status
        );
    }

    public function test_pembayaran_berhasil_tidak_dikedaluwarsakan(): void
    {
        $pesanan = $this->buatPesanan();

        $this->lewatkanBatasWaktu($pesanan);

        DB::table('payments')
            ->where('order_id', $pesanan->id)
            ->update([
                'status' => Pembayaran::BERHASIL,
                'paid_at' => now(),
                'updated_at' => now(),
            ]);

        $jumlah = app(KedaluwarsakanPesanan::class)
            ->jalankan();

        $this->assertSame(0, $jumlah);

        $this->assertDatabaseHas('orders', [
            'id' => $pesanan->id,
            'status' => Pesanan::MENUNGGU_PEMBAYARAN,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $pesanan->id,
            'status' => Pembayaran::BERHASIL,
        ]);
    }

    public function test_pesanan_dibayar_tidak_diproses(): void
    {
        $pesanan = $this->buatPesanan();

        $this->lewatkanBatasWaktu($pesanan);

        DB::table('orders')
            ->where('id', $pesanan->id)
            ->update([
                'status' => Pesanan::DIBAYAR,
                'paid_at' => now(),
                'updated_at' => now(),
            ]);

        $jumlah = app(KedaluwarsakanPesanan::class)
            ->jalankan();

        $this->assertSame(0, $jumlah);

        $this->assertDatabaseHas('orders', [
            'id' => $pesanan->id,
            'status' => Pesanan::DIBAYAR,
        ]);
    }

    public function test_pembayaran_gateway_tidak_diproses(): void
    {
        $pesanan = $this->buatPesanan();

        $this->lewatkanBatasWaktu($pesanan);

        DB::table('payments')
            ->where('order_id', $pesanan->id)
            ->update([
                'provider' => 'midtrans',
                'provider_transaction_id' => 'TEST-123',
                'updated_at' => now(),
            ]);

        $jumlah = app(KedaluwarsakanPesanan::class)
            ->jalankan();

        $this->assertSame(0, $jumlah);

        $this->assertDatabaseHas('orders', [
            'id' => $pesanan->id,
            'status' => Pesanan::MENUNGGU_PEMBAYARAN,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $pesanan->id,
            'status' => Pembayaran::MENUNGGU,
            'provider' => 'midtrans',
        ]);
    }

    public function test_proses_berulang_tidak_mengubah_data_lagi(): void
    {
        $pesanan = $this->buatPesanan();

        $this->lewatkanBatasWaktu($pesanan);

        $aksi = app(KedaluwarsakanPesanan::class);

        $this->assertSame(1, $aksi->jalankan());
        $this->assertSame(0, $aksi->jalankan());

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);

        $this->assertDatabaseHas('orders', [
            'id' => $pesanan->id,
            'status' => Pesanan::KEDALUWARSA,
        ]);
    }

    public function test_artisan_command_memproses_pesanan(): void
    {
        $pesanan = $this->buatPesanan();

        $this->lewatkanBatasWaktu($pesanan);

        $this->artisan(
            'pesanan:kedaluwarsa',
            ['--limit' => 100]
        )->assertExitCode(0);

        $this->assertDatabaseHas('orders', [
            'id' => $pesanan->id,
            'status' => Pesanan::KEDALUWARSA,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $pesanan->id,
            'status' => Pembayaran::KEDALUWARSA,
        ]);
    }
}
