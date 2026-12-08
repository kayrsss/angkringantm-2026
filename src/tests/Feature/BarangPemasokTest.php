<?php

namespace Tests\Feature;

use App\Actions\Pemasok\SimpanBarangPemasok;
use App\Models\BarangPemasok;
use App\Models\Category;
use App\Models\Pemasok;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BarangPemasokTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        Role::firstOrCreate([
            'name' => 'admin_kasir',
            'guard_name' => 'web',
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('admin_kasir');

        return $admin;
    }

    private function buatPemasok(): Pemasok
    {
        return Pemasok::create([
            'name' => 'Pemasok Pengujian',
            'contact_name' => 'Kontak Pengujian',
            'is_active' => true,
        ]);
    }

    private function buatProduk(string $nama): Produk
    {
        $kategori = Category::firstOrCreate(
            ['name' => 'Makanan'],
            [
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        return Produk::create([
            'category_id' => $kategori->id,
            'name' => $nama,
            'price' => 10000,
            'min_stock' => 5,
            'is_active' => true,
        ]);
    }

    private function dataBarang(Produk $produk): array
    {
        return [
            'product_id' => $produk->id,
            'supplier_sku' => 'BRG-' . $produk->id,
            'purchase_price' => 7000,
            'notes' => 'Barang pengujian',
            'is_active' => true,
        ];
    }

    public function test_admin_dapat_menambahkan_barang_katalog(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();
        $produk = $this->buatProduk('Produk Pengujian');

        $this->actingAs($admin);

        $barang = app(SimpanBarangPemasok::class)->buat(
            $this->dataBarang($produk),
            $admin
        );

        $this->assertDatabaseHas('supplier_items', [
            'id' => $barang->id,
            'supplier_id' => $pemasok->id,
            'product_id' => $produk->id,
            'purchase_price' => 7000,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $admin->id,
            'action' => 'create',
            'entity_type' => 'supplier_item',
            'entity_id' => $barang->id,
        ]);
    }

    public function test_produk_tidak_bisa_didaftarkan_dua_kali(): void
    {
        $admin = $this->buatAdmin();
        $this->buatPemasok();

        $produk = $this->buatProduk('Produk Pengujian');

        $this->actingAs($admin);

        $action = app(SimpanBarangPemasok::class);

        $action->buat(
            $this->dataBarang($produk),
            $admin
        );

        $this->expectException(
            ValidationException::class
        );

        try {
            $action->buat(
                $this->dataBarang($produk),
                $admin
            );
        } finally {
            $this->assertDatabaseCount('supplier_items', 1);
        }
    }

    public function test_admin_dapat_memperbarui_harga_beli(): void
    {
        $admin = $this->buatAdmin();
        $this->buatPemasok();

        $produk = $this->buatProduk('Produk Pengujian');

        $this->actingAs($admin);

        $action = app(SimpanBarangPemasok::class);

        $barang = $action->buat(
            $this->dataBarang($produk),
            $admin
        );

        $dataBaru = $this->dataBarang($produk);
        $dataBaru['purchase_price'] = 8500;

        $action->ubah(
            $barang,
            $dataBaru,
            $admin
        );

        $this->assertDatabaseHas('supplier_items', [
            'id' => $barang->id,
            'purchase_price' => 8500,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $admin->id,
            'action' => 'update',
            'entity_type' => 'supplier_item',
            'entity_id' => $barang->id,
        ]);

        $this->assertDatabaseCount('audit_trails', 2);
    }

    public function test_harga_beli_tidak_mengubah_harga_jual(): void
    {
        $admin = $this->buatAdmin();
        $this->buatPemasok();

        $produk = $this->buatProduk('Produk Pengujian');

        $this->actingAs($admin);

        $barang = app(SimpanBarangPemasok::class)->buat(
            $this->dataBarang($produk),
            $admin
        );

        $this->assertSame(
            10000,
            $produk->refresh()->price
        );

        $this->assertSame(
            7000,
            $barang->purchase_price
        );
    }

    public function test_barang_dapat_dinonaktifkan(): void
    {
        $admin = $this->buatAdmin();
        $this->buatPemasok();

        $produk = $this->buatProduk('Produk Pengujian');

        $this->actingAs($admin);

        $action = app(SimpanBarangPemasok::class);

        $barang = $action->buat(
            $this->dataBarang($produk),
            $admin
        );

        $dataBaru = $this->dataBarang($produk);
        $dataBaru['is_active'] = false;

        $action->ubah(
            $barang,
            $dataBaru,
            $admin
        );

        $this->assertDatabaseHas('supplier_items', [
            'id' => $barang->id,
            'is_active' => false,
        ]);

        $this->assertSame(
            0,
            BarangPemasok::dapatDirestok()->count()
        );
    }

    public function test_barang_katalog_tidak_dapat_dihapus(): void
    {
        $pemasok = $this->buatPemasok();
        $produk = $this->buatProduk('Produk Pengujian');

        $barang = BarangPemasok::create([
            'supplier_id' => $pemasok->id,
            'product_id' => $produk->id,
            'purchase_price' => 7000,
            'is_active' => true,
        ]);

        $this->expectException(LogicException::class);

        $barang->delete();
    }

    public function test_pemasok_nonaktif_menolak_barang_baru(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();
        $produk = $this->buatProduk('Produk Pengujian');

        $pemasok->update([
            'is_active' => false,
        ]);

        $this->actingAs($admin);

        $this->expectException(
            ValidationException::class
        );

        app(SimpanBarangPemasok::class)->buat(
            $this->dataBarang($produk),
            $admin
        );
    }

    public function test_supplier_tidak_bisa_mengubah_katalog(): void
    {
        Role::firstOrCreate([
            'name' => 'supplier',
            'guard_name' => 'web',
        ]);

        $supplier = User::factory()->create();
        $supplier->assignRole('supplier');

        $pemasok = $this->buatPemasok();
        $produk = $this->buatProduk('Produk Pengujian');

        $barang = BarangPemasok::create([
            'supplier_id' => $pemasok->id,
            'product_id' => $produk->id,
            'purchase_price' => 7000,
            'is_active' => true,
        ]);

        $this->actingAs($supplier);

        $this->expectException(HttpException::class);

        app(SimpanBarangPemasok::class)->ubah(
            $barang,
            [
                'purchase_price' => 100,
                'is_active' => true,
            ],
            $supplier
        );
    }

    public function test_katalog_maksimal_tujuh_belas_jenis_barang(): void
    {
        $admin = $this->buatAdmin();
        $this->buatPemasok();

        $this->actingAs($admin);

        $action = app(SimpanBarangPemasok::class);

        for ($nomor = 1; $nomor <= 17; $nomor++) {
            $produk = $this->buatProduk(
                'Produk Pengujian ' . $nomor
            );

            $action->buat(
                $this->dataBarang($produk),
                $admin
            );
        }

        $this->assertDatabaseCount('supplier_items', 17);

        $produkKeDelapanBelas = $this->buatProduk(
            'Produk Pengujian 18'
        );

        $this->expectException(
            ValidationException::class
        );

        try {
            $action->buat(
                $this->dataBarang($produkKeDelapanBelas),
                $admin
            );
        } finally {
            $this->assertDatabaseCount(
                'supplier_items',
                17
            );
        }
    }

    public function test_harga_beli_tidak_boleh_nol(): void
    {
        $admin = $this->buatAdmin();
        $this->buatPemasok();

        $produk = $this->buatProduk('Produk Pengujian');

        $this->actingAs($admin);

        $data = $this->dataBarang($produk);
        $data['purchase_price'] = 0;

        $this->expectException(
            ValidationException::class
        );

        app(SimpanBarangPemasok::class)->buat(
            $data,
            $admin
        );
    }
}
