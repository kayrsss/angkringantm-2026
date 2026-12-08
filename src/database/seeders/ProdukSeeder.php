<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProdukSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            'Makanan' => [
                [
                    'Indomie Goreng',
                    7000,
                    'Indomie goreng original.',
                ],
                [
                    'Indomie Goreng + Telur',
                    10000,
                    'Indomie goreng dengan tambahan telur.',
                ],
                [
                    'Indomie Goreng + Kornet',
                    11000,
                    'Indomie goreng dengan tambahan kornet.',
                ],
                [
                    'Indomie Goreng + Telur + Kornet',
                    14000,
                    'Indomie goreng dengan telur dan kornet.',
                ],
                [
                    'Indomie Kuah',
                    7000,
                    'Indomie kuah hangat original.',
                ],
                [
                    'Indomie Kuah + Telur',
                    10000,
                    'Indomie kuah dengan tambahan telur.',
                ],
                [
                    'Indomie Kuah + Kornet',
                    11000,
                    'Indomie kuah dengan tambahan kornet.',
                ],
                [
                    'Indomie Kuah + Telur + Kornet',
                    14000,
                    'Indomie kuah dengan telur dan kornet.',
                ],
                [
                    'Nasi Bakar',
                    7000,
                    'Nasi berbumbu dibungkus daun pisang.',
                ],
                [
                    'Nasi Kucing',
                    4000,
                    'Nasi porsi kecil dengan lauk dan sambal.',
                ],
            ],

            'Minuman' => [
                [
                    'Kopi Hitam',
                    5000,
                    'Kopi hitam hangat.',
                ],
                [
                    'Teh Manis',
                    4000,
                    'Teh manis hangat.',
                ],
                [
                    'Es Teh Manis',
                    5000,
                    'Teh manis dingin dengan es batu.',
                ],
                [
                    'Nutrisari',
                    5000,
                    'Minuman serbuk rasa buah.',
                ],
                [
                    'Tea Jus',
                    3000,
                    'Minuman teh serbuk dengan es.',
                ],
                [
                    'Good Day',
                    6000,
                    'Minuman kopi instan.',
                ],
                [
                    'Es Jeruk',
                    6000,
                    'Minuman jeruk segar dengan es batu.',
                ],
            ],

            'Sate-satean' => [
                [
                    'Sate Usus',
                    3000,
                    'Sate usus ayam berbumbu.',
                ],
                [
                    'Sate Telur Puyuh',
                    4000,
                    'Telur puyuh berbumbu.',
                ],
                [
                    'Sate Ati Ampela',
                    4000,
                    'Sate hati dan ampela ayam.',
                ],
                [
                    'Sate Kikil',
                    4000,
                    'Sate kikil berbumbu.',
                ],
                [
                    'Sate Dumpling',
                    5000,
                    'Dumpling tusuk yang dibakar.',
                ],
                [
                    'Sate Kerang',
                    4000,
                    'Sate kerang berbumbu.',
                ],
                [
                    'Sate Bakso Bakar',
                    4000,
                    'Bakso tusuk yang dibakar.',
                ],
            ],
        ];

        DB::transaction(function () use ($menus): void {
            foreach ($menus as $namaKategori => $daftarProduk) {
                $categoryId = DB::table('categories')
                    ->where('name', $namaKategori)
                    ->whereNull('deleted_at')
                    ->value('id');

                if (! $categoryId) {
                    throw new RuntimeException(
                        "Kategori '{$namaKategori}' belum tersedia."
                    );
                }

                foreach ($daftarProduk as [
                    $nama,
                    $harga,
                    $deskripsi
                ]) {
                    $sudahAda = DB::table('products')
                        ->where('category_id', $categoryId)
                        ->where('name', $nama)
                        ->exists();

                    if ($sudahAda) {
                        continue;
                    }

                    DB::table('products')->insert([
                        'category_id' => $categoryId,
                        'name' => $nama,
                        'description' => $deskripsi,
                        'price' => $harga,
                        'min_stock' => 5,
                        'is_active' => true,
                        'image_path' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
