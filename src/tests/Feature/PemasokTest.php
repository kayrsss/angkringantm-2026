<?php

namespace Tests\Feature;

use App\Actions\Pemasok\SimpanPemasok;
use App\Filament\Admin\Resources\PemasokResource;
use App\Models\Pemasok;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PemasokTest extends TestCase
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

    private function dataPemasok(): array
    {
        return [
            'name' => 'Pemasok Utama',
            'contact_name' => 'Kontak Pemasok',
            'phone' => '081234567890',
            'email' => 'pemasok@example.test',
            'address' => 'Alamat pengujian',
            'is_active' => true,
        ];
    }

    public function test_admin_dapat_mendaftarkan_pemasok(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $pemasok = app(SimpanPemasok::class)->buat(
            $this->dataPemasok(),
            $admin
        );

        $this->assertDatabaseHas('suppliers', [
            'id' => $pemasok->id,
            'singleton_key' => 1,
            'name' => 'Pemasok Utama',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $admin->id,
            'action' => 'create',
            'entity_type' => 'supplier',
            'entity_id' => $pemasok->id,
        ]);
    }

    public function test_admin_tidak_bisa_menambah_pemasok_kedua(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $action = app(SimpanPemasok::class);

        $action->buat(
            $this->dataPemasok(),
            $admin
        );

        $this->assertDatabaseCount('suppliers', 1);

        $this->expectException(HttpException::class);

        $action->buat(
            $this->dataPemasok(),
            $admin
        );
    }

    public function test_database_menolak_pemasok_kedua(): void
    {
        Pemasok::create($this->dataPemasok());

        $this->expectException(QueryException::class);

        Pemasok::create([
            'name' => 'Pemasok Kedua',
            'is_active' => true,
        ]);
    }

    public function test_admin_dapat_memperbarui_profil_pemasok(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $action = app(SimpanPemasok::class);

        $pemasok = $action->buat(
            $this->dataPemasok(),
            $admin
        );

        $dataBaru = $this->dataPemasok();
        $dataBaru['name'] = 'Pemasok Teras Malam';
        $dataBaru['phone'] = '089876543210';

        $action->ubah(
            $pemasok,
            $dataBaru,
            $admin
        );

        $this->assertDatabaseHas('suppliers', [
            'id' => $pemasok->id,
            'name' => 'Pemasok Teras Malam',
            'phone' => '089876543210',
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $admin->id,
            'action' => 'update',
            'entity_type' => 'supplier',
            'entity_id' => $pemasok->id,
        ]);

        $this->assertDatabaseCount('audit_trails', 2);
    }

    public function test_perubahan_tanpa_perbedaan_tidak_membuat_audit_baru(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $action = app(SimpanPemasok::class);

        $pemasok = $action->buat(
            $this->dataPemasok(),
            $admin
        );

        $action->ubah(
            $pemasok,
            $this->dataPemasok(),
            $admin
        );

        $this->assertDatabaseCount('audit_trails', 1);
    }

    public function test_pemasok_dapat_dinonaktifkan(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $action = app(SimpanPemasok::class);

        $pemasok = $action->buat(
            $this->dataPemasok(),
            $admin
        );

        $dataBaru = $this->dataPemasok();
        $dataBaru['is_active'] = false;

        $action->ubah(
            $pemasok,
            $dataBaru,
            $admin
        );

        $this->assertDatabaseHas('suppliers', [
            'id' => $pemasok->id,
            'is_active' => false,
        ]);

        $this->assertSame(
            0,
            Pemasok::aktif()->count()
        );
    }

    public function test_pemasok_tidak_bisa_dihapus(): void
    {
        $pemasok = Pemasok::create(
            $this->dataPemasok()
        );

        $this->expectException(LogicException::class);

        $pemasok->delete();
    }

    public function test_supplier_tidak_bisa_membuat_pemasok(): void
    {
        Role::firstOrCreate([
            'name' => 'supplier',
            'guard_name' => 'web',
        ]);

        $supplier = User::factory()->create();

        $supplier->assignRole('supplier');

        $this->actingAs($supplier);

        $this->expectException(HttpException::class);

        app(SimpanPemasok::class)->buat(
            $this->dataPemasok(),
            $supplier
        );
    }

    public function test_tombol_tambah_hanya_tersedia_sebelum_pemasok_ada(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $this->assertTrue(
            PemasokResource::canCreate()
        );

        app(SimpanPemasok::class)->buat(
            $this->dataPemasok(),
            $admin
        );

        $this->assertFalse(
            PemasokResource::canCreate()
        );
    }

    public function test_nama_pemasok_wajib_diisi(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $data = $this->dataPemasok();
        $data['name'] = '';

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        app(SimpanPemasok::class)->buat(
            $data,
            $admin
        );
    }

    public function test_profil_pemasok_utama_dapat_ditemukan(): void
    {
        $pemasok = Pemasok::create(
            $this->dataPemasok()
        );

        $this->assertSame(
            $pemasok->id,
            Pemasok::utama()?->id
        );
    }
}
