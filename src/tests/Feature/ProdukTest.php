<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdukTest extends TestCase
{
    use RefreshDatabase;

    private function buatKategori(): Category
    {
        return Category::create([
            'name' => 'Makanan',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_produk_dapat_dibuat(): void
    {
        $kategori = $this->buatKategori();

        $produk = Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Nasi Kucing',
            'description' => 'Nasi dengan lauk sederhana',
            'price' => 5000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $produk->id,
            'name' => 'Nasi Kucing',
            'price' => 5000,
        ]);
    }

    public function test_produk_memiliki_kategori(): void
    {
        $kategori = $this->buatKategori();

        $produk = Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Nasi Bakar',
            'price' => 10000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $this->assertEquals(
            $kategori->id,
            $produk->category->id
        );
    }

    public function test_produk_dapat_dinonaktifkan(): void
    {
        $kategori = $this->buatKategori();

        $produk = Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Es Teh',
            'price' => 4000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $produk->update([
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $produk->id,
            'is_active' => false,
        ]);
    }

    public function test_produk_menggunakan_soft_delete(): void
    {
        $kategori = $this->buatKategori();

        $produk = Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Sate Usus',
            'price' => 3000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $produk->delete();

        $this->assertSoftDeleted('products', [
            'id' => $produk->id,
        ]);
    }

    public function test_produk_nonaktif_tidak_muncul_di_menu(): void
    {
        $kategori = $this->buatKategori();

        Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Produk Aktif',
            'price' => 5000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Produk Nonaktif',
            'price' => 5000,
            'min_stock' => 5,
            'is_active' => false,
        ]);

        $produkAktif = Produk::availableForMenu()->get();

        $this->assertCount(1, $produkAktif);

        $this->assertEquals(
            'Produk Aktif',
            $produkAktif->first()->name
        );
    }
}
