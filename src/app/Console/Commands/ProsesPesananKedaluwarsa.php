<?php

namespace App\Console\Commands;

use App\Actions\Pesanan\KedaluwarsakanPesanan;
use Illuminate\Console\Command;

class ProsesPesananKedaluwarsa extends Command
{
    protected $signature =
        'pesanan:kedaluwarsa
        {--limit=100 : Maksimal pesanan per eksekusi}';

    protected $description =
        'Memproses pesanan dengan batas pembayaran yang terlewati';

    public function handle(
        KedaluwarsakanPesanan $aksi
    ): int {
        $batas = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 1000,
                ],
            ]
        );

        if ($batas === false) {
            $this->error(
                'Limit harus berupa angka dari 1 sampai 1000.'
            );

            return self::FAILURE;
        }

        $jumlah = $aksi->jalankan($batas);

        $this->info(
            "Pesanan yang berhasil dikedaluwarsakan: {$jumlah}"
        );

        return self::SUCCESS;
    }
}
