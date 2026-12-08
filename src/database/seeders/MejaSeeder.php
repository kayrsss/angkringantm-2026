<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class MejaSeeder extends Seeder
{
    public function run(): void
    {
        $jumlahMeja = 10;

        if (! Schema::hasTable('tables')) {
            throw new RuntimeException(
                'Tabel tables belum tersedia.'
            );
        }

        DB::transaction(function () use ($jumlahMeja): void {
            for ($nomor = 1; $nomor <= $jumlahMeja; $nomor++) {
                $sudahAda = DB::table('tables')
                    ->where('number', $nomor)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                do {
                    $token = Str::random(48);

                    $tokenSudahAda = DB::table('tables')
                        ->where('qr_token', $token)
                        ->exists();
                } while ($tokenSudahAda);

                DB::table('tables')->insert([
                    'number' => $nomor,
                    'qr_token' => $token,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
