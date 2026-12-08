<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PemasokSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('suppliers')) {
            throw new RuntimeException(
                'Tabel suppliers belum tersedia.'
            );
        }

        // Sistem hanya menggunakan satu supplier utama.
        // Data ini untuk kebutuhan demo.
        // Admin dapat mengganti identitas supplier
        // melalui panel tanpa ditimpa oleh seeder.

        DB::table('suppliers')->insertOrIgnore([
            'singleton_key' => 1,
            'name' => 'Supplier Utama Angkringan Teras Malam (Demo)',
            'contact_name' => null,
            'phone' => null,
            'email' => null,
            'address' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $supplierAda = DB::table('suppliers')
            ->where('singleton_key', 1)
            ->exists();

        if (! $supplierAda) {
            throw new RuntimeException(
                'Supplier utama gagal ditemukan atau dibuat.'
            );
        }
    }
}
