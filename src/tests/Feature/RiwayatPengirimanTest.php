<?php

namespace Tests\Feature;

use App\Actions\Restok\UbahStatusRestok;
use App\Models\Pemasok;
use App\Models\PesananRestok;
use App\Models\RiwayatPengiriman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RiwayatPengirimanTest extends TestCase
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

    private function buatPesananRestok(User $admin): PesananRestok
    {
        $pemasok = Pemasok::create([
            'name' => 'Pemasok Pengujian',
            'is_active' => true,
        ]);

        return PesananRestok::create([
            'number' => 'RST-TEST-001',
            'supplier_id' => $pemasok->id,
            'created_by' => $admin->id,
            'status' => PesananRestok::DIAJUKAN,
            'total_amount' => 50000,
            'submitted_at' => now(),
        ]);
    }

    public function test_supplier_dapat_mengonfirmasi_pesanan(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($supplier);

        $riwayat = app(UbahStatusRestok::class)->jalankan(
            $pesanan,
            PesananRestok::DIKONFIRMASI,
            $supplier,
            'Pesanan sudah diterima.'
        );

        $this->assertSame(
            PesananRestok::DIKONFIRMASI,
            $pesanan->fresh()->status
        );

        $this->assertDatabaseHas('shipment_statuses', [
            'id' => $riwayat->id,
            'restock_order_id' => $pesanan->id,
            'from_status' => PesananRestok::DIAJUKAN,
            'to_status' => PesananRestok::DIKONFIRMASI,
            'created_by' => $supplier->id,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $supplier->id,
            'action' => 'status_change',
            'entity_type' => 'restock_order',
            'entity_id' => $pesanan->id,
        ]);
    }

    public function test_supplier_dapat_memproses_dan_mengirim_barang(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($supplier);

        $action = app(UbahStatusRestok::class);

        $action->jalankan(
            $pesanan,
            PesananRestok::DIKONFIRMASI,
            $supplier
        );

        $action->jalankan(
            $pesanan,
            PesananRestok::DIPROSES,
            $supplier
        );

        $action->jalankan(
            $pesanan,
            PesananRestok::DIKIRIM,
            $supplier,
            'Barang dikirim ke angkringan.',
            'KIRIM-001'
        );

        $pesanan->refresh();

        $this->assertSame(
            PesananRestok::DIKIRIM,
            $pesanan->status
        );

        $this->assertNotNull($pesanan->shipped_at);

        $this->assertDatabaseHas('shipment_statuses', [
            'restock_order_id' => $pesanan->id,
            'from_status' => PesananRestok::DIPROSES,
            'to_status' => PesananRestok::DIKIRIM,
            'tracking_number' => 'KIRIM-001',
        ]);

        $this->assertDatabaseCount('shipment_statuses', 3);
        $this->assertDatabaseCount('audit_trails', 3);
    }

    public function test_supplier_tidak_boleh_melompati_status(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($supplier);

        try {
            app(UbahStatusRestok::class)->jalankan(
                $pesanan,
                PesananRestok::DIKIRIM,
                $supplier
            );

            $this->fail(
                'Status tidak boleh langsung menjadi Dikirim.'
            );
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'status',
                $exception->errors()
            );
        }

        $this->assertSame(
            PesananRestok::DIAJUKAN,
            $pesanan->fresh()->status
        );

        $this->assertDatabaseCount('shipment_statuses', 0);
    }

    public function test_supplier_harus_memberi_alasan_penolakan(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($supplier);

        $this->expectException(ValidationException::class);

        app(UbahStatusRestok::class)->jalankan(
            $pesanan,
            PesananRestok::DITOLAK,
            $supplier
        );
    }

    public function test_admin_dapat_membatalkan_pesanan_diajukan(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($admin);

        app(UbahStatusRestok::class)->jalankan(
            $pesanan,
            PesananRestok::DIBATALKAN,
            $admin,
            'Pengadaan tidak diperlukan.'
        );

        $pesanan->refresh();

        $this->assertSame(
            PesananRestok::DIBATALKAN,
            $pesanan->status
        );

        $this->assertNotNull($pesanan->cancelled_at);
    }

    public function test_supplier_tidak_boleh_membatalkan_pesanan(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($supplier);

        $this->expectException(ValidationException::class);

        app(UbahStatusRestok::class)->jalankan(
            $pesanan,
            PesananRestok::DIBATALKAN,
            $supplier,
            'Mencoba membatalkan pesanan.'
        );
    }

    public function test_riwayat_pengiriman_tidak_boleh_diedit(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($supplier);

        $riwayat = app(UbahStatusRestok::class)->jalankan(
            $pesanan,
            PesananRestok::DIKONFIRMASI,
            $supplier
        );

        $this->expectException(LogicException::class);

        $riwayat->update([
            'to_status' => PesananRestok::DIKIRIM,
        ]);
    }

    public function test_riwayat_pengiriman_tidak_boleh_dihapus(): void
    {
        $admin = $this->buatPengguna('admin_kasir');
        $supplier = $this->buatPengguna('supplier');

        $pesanan = $this->buatPesananRestok($admin);

        $this->actingAs($supplier);

        $riwayat = app(UbahStatusRestok::class)->jalankan(
            $pesanan,
            PesananRestok::DIKONFIRMASI,
            $supplier
        );

        $this->expectException(LogicException::class);

        $riwayat->delete();
    }
}