<?php

namespace Tests\Feature;

use App\Actions\Restok\BuatPesananRestok;
use App\Models\BarangPemasok;
use App\Models\Category;
use App\Models\Pemasok;
use App\Models\PesananRestok;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PesananRestokTest extends TestCase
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
            'is_active' => true,
        ]);
    }

    private function buatBarang(
        Pemasok $pemasok,
        string $nama,
        int $harga
    ): BarangPemasok {
        $kategori = Category::firstOrCreate(
            ['name' => 'Makanan'],
            [
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $produk = Produk::create([
            'category_id' => $kategori->id,
            'name' => $nama,
            'price' => 10000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        return BarangPemasok::create([
            'supplier_id' => $pemasok->id,
            'product_id' => $produk->id,
            'purchase_price' => $harga,
            'is_active' => true,
        ]);
    }

    private function dataPesanan(
        BarangPemasok $barang,
        int $jumlah = 10
    ): array {
        return [
            'notes' => 'Pesanan pengujian',
            'items' => [
                [
                    'supplier_item_id' => $barang->id,
                    'quantity' => $jumlah,
                ],
            ],
        ];
    }

    public function test_admin_dapat_membuat_pesanan_restok(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();

        $barang = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $this->actingAs($admin);

        $pesanan = app(BuatPesananRestok::class)->jalankan(
            $this->dataPesanan($barang),
            $admin
        );

        $this->assertSame(
            PesananRestok::DIAJUKAN,
            $pesanan->status
        );

        $this->assertSame(
            35000,
            $pesanan->total_amount
        );

        $this->assertSame(
            1,
            $pesanan->rincian->count()
        );

        $this->assertDatabaseHas('restock_order_items', [
            'restock_order_id' => $pesanan->id,
            'quantity' => 10,
            'unit_price' => 3500,
            'line_total' => 35000,
            'received_quantity' => 0,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'action' => 'create',
            'entity_type' => 'restock_order',
            'entity_id' => $pesanan->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_total_dihitung_dari_beberapa_barang(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();

        $barangSatu = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $barangDua = $this->buatBarang(
            $pemasok,
            'Es Teh',
            2500
        );

        $this->actingAs($admin);

        $pesanan = app(BuatPesananRestok::class)->jalankan([
            'items' => [
                [
                    'supplier_item_id' => $barangSatu->id,
                    'quantity' => 10,
                ],
                [
                    'supplier_item_id' => $barangDua->id,
                    'quantity' => 20,
                ],
            ],
        ], $admin);

        $this->assertSame(
            85000,
            $pesanan->total_amount
        );

        $this->assertSame(
            2,
            $pesanan->rincian()->count()
        );
    }

    public function test_perubahan_harga_katalog_tidak_mengubah_pesanan_lama(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();

        $barang = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $this->actingAs($admin);

        $pesanan = app(BuatPesananRestok::class)->jalankan(
            $this->dataPesanan($barang),
            $admin
        );

        // Simulasi perubahan harga katalog.
        $barang->update([
            'purchase_price' => 5000,
        ]);

        $rincian = $pesanan->rincian()->firstOrFail();

        $this->assertSame(3500, $rincian->unit_price);
        $this->assertSame(35000, $rincian->line_total);
        $this->assertSame(35000, $pesanan->fresh()->total_amount);
    }

    public function test_barang_ganda_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();

        $barang = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $this->actingAs($admin);

        $this->expectException(ValidationException::class);

        try {
            app(BuatPesananRestok::class)->jalankan([
                'items' => [
                    [
                        'supplier_item_id' => $barang->id,
                        'quantity' => 5,
                    ],
                    [
                        'supplier_item_id' => $barang->id,
                        'quantity' => 3,
                    ],
                ],
            ], $admin);
        } finally {
            $this->assertDatabaseCount('restock_orders', 0);
        }
    }

    public function test_barang_nonaktif_tidak_bisa_dipesan(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();

        $barang = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $barang->update([
            'is_active' => false,
        ]);

        $this->actingAs($admin);

        $this->expectException(ValidationException::class);

        app(BuatPesananRestok::class)->jalankan(
            $this->dataPesanan($barang),
            $admin
        );
    }

    public function test_pemasok_nonaktif_tidak_menerima_pesanan_baru(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();

        $barang = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $pemasok->update([
            'is_active' => false,
        ]);

        $this->actingAs($admin);

        $this->expectException(ValidationException::class);

        app(BuatPesananRestok::class)->jalankan(
            $this->dataPesanan($barang),
            $admin
        );
    }

    public function test_supplier_tidak_boleh_membuat_pesanan_restok_admin(): void
    {
        Role::firstOrCreate([
            'name' => 'supplier',
            'guard_name' => 'web',
        ]);

        $supplier = User::factory()->create();
        $supplier->assignRole('supplier');

        $pemasok = $this->buatPemasok();

        $barang = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $this->actingAs($supplier);

        $this->expectException(HttpException::class);

        app(BuatPesananRestok::class)->jalankan(
            $this->dataPesanan($barang),
            $supplier
        );
    }

    public function test_pesanan_tidak_boleh_tanpa_barang(): void
    {
        $admin = $this->buatAdmin();
        $this->buatPemasok();

        $this->actingAs($admin);

        $this->expectException(ValidationException::class);

        app(BuatPesananRestok::class)->jalankan([
            'items' => [],
        ], $admin);
    }

    public function test_jumlah_barang_harus_positif(): void
    {
        $admin = $this->buatAdmin();
        $pemasok = $this->buatPemasok();

        $barang = $this->buatBarang(
            $pemasok,
            'Nasi Kucing',
            3500
        );

        $this->actingAs($admin);

        $this->expectException(ValidationException::class);

        app(BuatPesananRestok::class)->jalankan(
            $this->dataPesanan($barang, 0),
            $admin
        );
    }
}
