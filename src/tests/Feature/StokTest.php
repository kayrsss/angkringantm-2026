<?php

namespace Tests\Feature;

use App\Actions\Inventory\SesuaikanStok;
use App\Models\Category;
use App\Models\Produk;
use App\Models\Stok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StokTest extends TestCase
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

    private function buatProduk(): Produk
    {
        $kategori = Category::create([
            'name' => 'Makanan',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Nasi Kucing',
            'description' => 'Menu makanan',
            'price' => 5000,
            'min_stock' => 5,
            'is_active' => true,
        ]);
    }

    public function test_admin_dapat_mengisi_stok_awal(): void
    {
        $admin = $this->buatAdmin();
        $produk = $this->buatProduk();

        $this->actingAs($admin);

        app(SesuaikanStok::class)->jalankan(
            $produk,
            20,
            'Pengisian stok awal',
            $admin
        );

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produk->id,
            'quantity' => 20,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $produk->id,
            'type' => 'adjustment',
            'quantity_before' => 0,
            'quantity_after' => 20,
            'quantity_change' => 20,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $admin->id,
            'action' => 'adjustment',
            'entity_type' => 'stock',
            'entity_id' => $produk->id,
        ]);
    }

    public function test_penyesuaian_mencatat_pengurangan_stok(): void
    {
        $admin = $this->buatAdmin();
        $produk = $this->buatProduk();

        $this->actingAs($admin);

        app(SesuaikanStok::class)->jalankan(
            $produk,
            20,
            'Stok awal',
            $admin
        );

        app(SesuaikanStok::class)->jalankan(
            $produk,
            15,
            'Hasil pemeriksaan stok',
            $admin
        );

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produk->id,
            'quantity' => 15,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $produk->id,
            'quantity_before' => 20,
            'quantity_after' => 15,
            'quantity_change' => -5,
        ]);
    }

    public function test_penyesuaian_tanpa_alasan_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $produk = $this->buatProduk();

        $this->actingAs($admin);

        try {
            app(SesuaikanStok::class)->jalankan(
                $produk,
                10,
                '',
                $admin
            );

            $this->fail(
                'Penyesuaian tanpa alasan seharusnya ditolak.'
            );
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'reason',
                $exception->errors()
            );
        }

        $this->assertDatabaseMissing('stocks', [
            'product_id' => $produk->id,
            'quantity' => 10,
        ]);
    }

    public function test_stok_negatif_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $produk = $this->buatProduk();

        $this->actingAs($admin);

        $this->expectException(ValidationException::class);

        app(SesuaikanStok::class)->jalankan(
            $produk,
            -5,
            'Koreksi stok',
            $admin
        );
    }

    public function test_stok_yang_tidak_berubah_tidak_mencatat_mutasi_baru(): void
    {
        $admin = $this->buatAdmin();
        $produk = $this->buatProduk();

        $this->actingAs($admin);

        $action = app(SesuaikanStok::class);

        $action->jalankan(
            $produk,
            10,
            'Stok awal',
            $admin
        );

        $action->jalankan(
            $produk,
            10,
            'Pemeriksaan ulang',
            $admin
        );

        $this->assertDatabaseCount(
            'stock_movements',
            1
        );

        $this->assertDatabaseCount(
            'audit_trails',
            1
        );
    }

    public function test_supplier_tidak_boleh_menyesuaikan_stok(): void
    {
        Role::firstOrCreate([
            'name' => 'supplier',
            'guard_name' => 'web',
        ]);

        $supplier = User::factory()->create();
        $supplier->assignRole('supplier');

        $produk = $this->buatProduk();

        $this->actingAs($supplier);

        $this->expectException(HttpException::class);

        app(SesuaikanStok::class)->jalankan(
            $produk,
            10,
            'Percobaan akses supplier',
            $supplier
        );
    }

    public function test_stok_produk_baru_dapat_dibuat_saat_penyesuaian(): void
    {
        $admin = $this->buatAdmin();
        $produk = $this->buatProduk();

        $this->actingAs($admin);

        $this->assertNull(
            Stok::where('product_id', $produk->id)->first()
        );

        app(SesuaikanStok::class)->jalankan(
            $produk,
            5,
            'Pengisian stok awal',
            $admin
        );

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produk->id,
            'quantity' => 5,
        ]);
    }
}
