<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan cache role sebelum menjalankan Seeder.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Pastikan semua role tersedia untuk guard web.
        $roleAdmin = Role::findOrCreate('super_admin', 'web');
        $roleUser = Role::findOrCreate('user', 'web');
        $roleSupplier = Role::findOrCreate('supplier', 'web');

        // Akun Super Admin.
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
            ]
        );

        $admin->assignRole($roleAdmin);

        // Akun User yang sudah ada.
        $user = User::firstOrCreate(
            ['email' => 'user@admin.com'],
            [
                'name' => 'User Account',
                'password' => Hash::make('password'),
            ]
        );

        $user->assignRole($roleUser);

        // Akun Supplier.
        $supplier = User::firstOrCreate(
            ['email' => 'supplier@admin.com'],
            [
                'name' => 'Supplier Angkringan Teras Malam',
                'password' => Hash::make('password'),
            ]
        );

        $supplier->assignRole($roleSupplier);

        // Pastikan cache permission sudah diperbarui.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
