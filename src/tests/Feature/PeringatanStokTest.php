<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PeringatanStok;
use App\Models\Produk;
use App\Models\Stok;
use App\Services\Inventory\SinkronkanPeringatanStok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeringatanStokTest extends TestCase
{
    use RefreshDatabase;

    private function buatProduk(
        int $minimum = 5,
        bool $aktif = true
    ): Produk {
        $kategori = Category::create([
            'name' => 'Makanan',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Nasi Kucing',
            'price' => 5000,
            'min_stock' => $minimum,
            'is_active' => $aktif,
        ]);
    }

    public function test_produk_baru_tanpa_stok_memiliki_peringatan(): void
    {
        $produk = $this->buatProduk();

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $produk->id,
            'stock_quantity' => 0,
            'minimum_quantity' => 5,
            'status' => 'active',
        ]);
    }

    public function test_sinkronisasi_tidak_membuat_peringatan_ganda(): void
    {
        $produk = $this->buatProduk();

        $service = app(SinkronkanPeringatanStok::class);

        $service->jalankan($produk->id);
        $service->jalankan($produk->id);

        $this->assertSame(
            1,
            PeringatanStok::where('product_id', $produk->id)
                ->where('status', 'active')
                ->count()
        );
    }

    public function test_peringatan_selesai_saat_stok_normal(): void
    {
        $produk = $this->buatProduk();

        Stok::create([
            'product_id' => $produk->id,
            'quantity' => 10,
        ]);

        app(SinkronkanPeringatanStok::class)
            ->jalankan($produk->id);

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $produk->id,
            'status' => 'resolved',
            'stock_quantity' => 10,
        ]);

        $this->assertSame(
            0,
            PeringatanStok::aktif()->count()
        );
    }

    public function test_peringatan_baru_muncul_jika_stok_kembali_menipis(): void
    {
        $produk = $this->buatProduk();

        Stok::create([
            'product_id' => $produk->id,
            'quantity' => 10,
        ]);

        $service = app(SinkronkanPeringatanStok::class);

        $service->jalankan($produk->id);

        Stok::where('product_id', $produk->id)
            ->update([
                'quantity' => 4,
            ]);

        $service->jalankan($produk->id);

        $this->assertSame(
            1,
            PeringatanStok::aktif()->count()
        );

        $this->assertSame(
            1,
            PeringatanStok::selesai()->count()
        );
    }

    public function test_produk_nonaktif_tidak_memiliki_peringatan_aktif(): void
    {
        $produk = $this->buatProduk(
            minimum: 5,
            aktif: false
        );

        $this->assertSame(
            0,
            PeringatanStok::aktif()
                ->where('product_id', $produk->id)
                ->count()
        );
    }

    public function test_perubahan_batas_minimum_memperbarui_peringatan(): void
    {
        $produk = $this->buatProduk();

        Stok::create([
            'product_id' => $produk->id,
            'quantity' => 10,
        ]);

        app(SinkronkanPeringatanStok::class)
            ->jalankan($produk->id);

        $produk->update([
            'min_stock' => 15,
        ]);

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $produk->id,
            'stock_quantity' => 10,
            'minimum_quantity' => 15,
            'status' => 'active',
        ]);
    }
}
