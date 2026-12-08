<?php

namespace Tests\Feature;

use App\Actions\Meja\PutarTokenMeja;
use App\Models\Meja;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use App\Services\Meja\QrMeja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MejaTest extends TestCase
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

    public function test_meja_memiliki_token_qr_otomatis(): void
    {
        $meja = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $this->assertNotEmpty($meja->qr_token);

        $this->assertSame(
            64,
            strlen($meja->qr_token)
        );

        $this->assertDatabaseHas('tables', [
            'id' => $meja->id,
            'number' => 1,
            'is_active' => true,
        ]);
    }

    public function test_setiap_meja_memiliki_token_berbeda(): void
    {
        $mejaSatu = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $mejaDua = Meja::create([
            'number' => 2,
            'is_active' => true,
        ]);

        $this->assertNotSame(
            $mejaSatu->qr_token,
            $mejaDua->qr_token
        );
    }

    public function test_nomor_meja_dapat_diubah_tanpa_mengubah_token(): void
    {
        $meja = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $tokenAwal = $meja->qr_token;

        $meja->update([
            'number' => 5,
        ]);

        $this->assertSame(
            $tokenAwal,
            $meja->refresh()->qr_token
        );

        $this->assertSame(5, $meja->number);
    }

    public function test_meja_dapat_dinonaktifkan(): void
    {
        $meja = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $meja->update([
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('tables', [
            'id' => $meja->id,
            'is_active' => false,
        ]);

        $this->assertSame(
            0,
            Meja::aktif()->count()
        );
    }

    public function test_admin_dapat_mengganti_token_qr(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin);

        $meja = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $tokenLama = $meja->qr_token;

        app(PutarTokenMeja::class)->jalankan(
            $meja,
            $admin
        );

        $meja->refresh();

        $this->assertNotSame(
            $tokenLama,
            $meja->qr_token
        );

        $this->assertDatabaseMissing('tables', [
            'qr_token' => $tokenLama,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $admin->id,
            'action' => 'rotate_qr',
            'entity_type' => 'table',
            'entity_id' => $meja->id,
        ]);

        $audit = RiwayatAktivitas::query()
            ->where('action', 'rotate_qr')
            ->firstOrFail();

        $this->assertStringNotContainsString(
            $tokenLama,
            json_encode($audit->toArray())
        );
    }

    public function test_supplier_tidak_boleh_mengganti_token_qr(): void
    {
        Role::firstOrCreate([
            'name' => 'supplier',
            'guard_name' => 'web',
        ]);

        $supplier = User::factory()->create();

        $supplier->assignRole('supplier');

        $meja = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($supplier);

        $this->expectException(HttpException::class);

        app(PutarTokenMeja::class)->jalankan(
            $meja,
            $supplier
        );
    }

    public function test_tautan_menu_mengandung_token_meja(): void
    {
        $meja = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $this->assertStringContainsString(
            '/menu/meja/' . $meja->qr_token,
            $meja->urlMenu()
        );
    }

    public function test_gambar_qr_dapat_dihasilkan(): void
    {
        $meja = Meja::create([
            'number' => 1,
            'is_active' => true,
        ]);

        $svg = app(QrMeja::class)->renderSvg($meja);

        $this->assertStringContainsString(
            '<svg',
            $svg
        );

        $this->assertStringContainsString(
            '</svg>',
            $svg
        );
    }
}
