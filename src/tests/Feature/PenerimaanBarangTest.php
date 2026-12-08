<?php

namespace Tests\Feature;

use App\Actions\Restok\TerimaBarangRestok;
use App\Models\BarangPemasok;
use App\Models\Category;
use App\Models\MutasiStok;
use App\Models\Pemasok;
use App\Models\PenerimaanBarang;
use App\Models\PesananRestok;
use App\Models\Produk;
use App\Models\RincianPesananRestok;
use App\Models\Stok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PenerimaanBarangTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $role): User
    {
        Role::firstOrCreate([
            'name' => $role,
            'guard_name' => 'web',
        ]);

        $pengguna = User::factory()->create();
        $pengguna->assignRole($role);

        return $pengguna;
    }

    private function buatPesanan(
        User $admin,
        string $status = PesananRestok::DIKIRIM
    ): array {
        $kategori = Category::create([
            'name' => 'Makanan',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $produk = Produk::create([
            'category_id' => $kategori->id,
            'name' => 'Nasi Kucing',
            'price' => 5000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $pemasok = Pemasok::create([
            'name' => 'Pemasok Pengujian',
            'is_active' => true,
        ]);

        $barang = BarangPemasok::create([
            'supplier_id' => $pemasok->id,
            'product_id' => $produk->id,
            'purchase_price' => 3500,
            'is_active' => true,
        ]);

        $pesanan = PesananRestok::create([
            'number' => 'RST-TEST-001',
            'supplier_id' => $pemasok->id,
            'created_by' => $admin->id,
            'status' => $status,
            'total_amount' => 35000,
            'submitted_at' => now(),
            'shipped_at' => $status === PesananRestok::DIKIRIM
                ? now()
                : null,
        ]);

        $rincian = RincianPesananRestok::create([
            'restock_order_id' => $pesanan->id,
            'supplier_item_id' => $barang->id,
            'product_id' => $produk->id,
            'product_name' => $produk->name,
            'quantity' => 10,
            'received_quantity' => 0,
            'unit_price' => 3500,
            'line_total' => 35000,
        ]);

        Stok::create([
            'product_id' => $produk->id,
            'quantity' => 5,
        ]);

        return [$pesanan, $rincian, $produk];
    }

    private function dataPenerimaan(
        RincianPesananRestok $rincian,
        int $jumlah
    ): array {
        return [
            [
                'restock_order_item_id' => $rincian->id,
                'quantity' => $jumlah,
            ],
        ];
    }

    public function test_penerimaan_sebagian_menambah_stok(): void
    {
        $admin = $this->buatPengguna('admin_kasir');

        [$pesanan, $rincian, $produk] =
            $this->buatPesanan($admin);

        $this->actingAs($admin);

        $penerimaan = app(TerimaBarangRestok::class)
            ->jalankan(
                $pesanan,
                $this->dataPenerimaan($rincian, 3),
                $admin,
                'Baru diterima tiga barang.'
            );

        $this->assertSame(
            PesananRestok::DITERIMA_SEBAGIAN,
            $pesanan->fresh()->status
        );

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produk->id,
            'quantity' => 8,
        ]);

        $this->assertDatabaseHas('restock_order_items', [
            'id' => $rincian->id,
            'received_quantity' => 3,
        ]);

        $this->assertDatabaseHas('goods_receipt_items', [
            'goods_receipt_id' => $penerimaan->id,
            'restock_order_item_id' => $rincian->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $produk->id,
            'type' => 'restock',
            'quantity_change' => 3,
            'quantity_before' => 5,
            'quantity_after' => 8,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'action' => 'goods_received',
            'entity_type' => 'goods_receipt',
            'entity_id' => $penerimaan->id,
        ]);
    }

    public function test_penerimaan_sisa_menyelesaikan_restok(): void
    {
        $admin = $this->buatPengguna('admin_kasir');

        [$pesanan, $rincian, $produk] =
            $this->buatPesanan($admin);

        $this->actingAs($admin);

        $action = app(TerimaBarangRestok::class);

        $action->jalankan(
            $pesanan,
            $this->dataPenerimaan($rincian, 3),
            $admin
        );

        $action->jalankan(
            $pesanan,
            $this->dataPenerimaan($rincian, 7),
            $admin
        );

        $pesanan->refresh();

        $this->assertSame(
            PesananRestok::SELESAI,
            $pesanan->status
        );

        $this->assertNotNull($pesanan->completed_at);

        $this->assertSame(
            10,
            $rincian->fresh()->received_quantity
        );

        $this->assertSame(
            15,
            Stok::where('product_id', $produk->id)
                ->firstOrFail()
                ->quantity
        );

        $this->assertDatabaseCount('goods_receipts', 2);
        $this->assertDatabaseCount('goods_receipt_items', 2);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseCount('audit_trails', 2);
    }

    public function test_barang_melebihi_pesanan_ditolak(): void
    {
        $admin = $this->buatPengguna('admin_kasir');

        [$pesanan, $rincian, $produk] =
            $this->buatPesanan($admin);

        $this->actingAs($admin);

        try {
            app(TerimaBarangRestok::class)->jalankan(
                $pesanan,
                $this->dataPenerimaan($rincian, 11),
                $admin
            );

            $this->fail(
                'Jumlah melebihi pesanan seharusnya ditolak.'
            );
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'items',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('goods_receipts', 0);

        $this->assertDatabaseHas('stocks', [
            'product_id' => $produk->id,
            'quantity' => 5,
        ]);

        $this->assertSame(
            0,
            $rincian->fresh()->received_quantity
        );
    }

    public function test_barang_belum_dikirim_tidak_bisa_diterima(): void
    {
        $admin = $this->buatPengguna('admin_kasir');

        [$pesanan, $rincian] = $this->buatPesanan(
            $admin,
            PesananRestok::DIAJUKAN
        );

        $this->actingAs($admin);

        $this->expectException(ValidationException::class);

        app(TerimaBarangRestok::class)->jalankan(
            $pesanan,
            $this->dataPenerimaan($rincian, 3),
            $admin
        );
    }

    public function test_supplier_tidak_boleh_menerima_barang(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        [$pesanan, $rincian] = $this->buatPesanan($admin);

        $this->actingAs($supplier);

        $this->expectException(HttpException::class);

        app(TerimaBarangRestok::class)->jalankan(
            $pesanan,
            $this->dataPenerimaan($rincian, 3),
            $supplier
        );
    }

    public function test_pesanan_selesai_tidak_boleh_diterima_lagi(): void
    {
        $admin = $this->buatPengguna('admin_kasir');

        [$pesanan, $rincian] =
            $this->buatPesanan($admin);

        $this->actingAs($admin);

        $action = app(TerimaBarangRestok::class);

        $action->jalankan(
            $pesanan,
            $this->dataPenerimaan($rincian, 10),
            $admin
        );

        $this->expectException(ValidationException::class);

        $action->jalankan(
            $pesanan,
            $this->dataPenerimaan($rincian, 1),
            $admin
        );
    }

    public function test_penerimaan_tidak_boleh_diubah(): void
    {
        $admin = $this->buatPengguna('admin_kasir');

        [$pesanan, $rincian] =
            $this->buatPesanan($admin);

        $this->actingAs($admin);

        $penerimaan = app(TerimaBarangRestok::class)
            ->jalankan(
                $pesanan,
                $this->dataPenerimaan($rincian, 3),
                $admin
            );

        $this->expectException(\LogicException::class);

        $penerimaan->update([
            'notes' => 'Mengubah catatan lama',
        ]);
    }
}
