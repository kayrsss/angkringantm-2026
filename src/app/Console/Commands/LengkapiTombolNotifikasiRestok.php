<?php

namespace App\Console\Commands;

use App\Filament\Supplier\Resources\PesananRestokResource;
use App\Models\PesananRestok;
use App\Models\User;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\DatabaseNotification;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class LengkapiTombolNotifikasiRestok extends Command
{
    protected $signature =
        'restok:notifikasi-tombol
        {--apply : Terapkan perubahan pada notifikasi lama}';

    protected $description =
        'Menambahkan tombol Lihat Pesanan pada notifikasi restok Supplier lama.';

    public function handle(): int
    {
        $terapkan = (bool) $this->option('apply');

        $penggunaSupplier = User::query()
            ->role('supplier')
            ->get();

        $perubahan = [];
        $dilewati = 0;
        $tidakDitemukan = 0;

        foreach ($penggunaSupplier as $pengguna) {

            $daftarNotifikasi = $pengguna
                ->notifications()
                ->where(
                    'type',
                    DatabaseNotification::class
                )
                ->where(
                    'data->angkringan->event',
                    'pesanan_restok_masuk'
                )
                ->get();

            foreach ($daftarNotifikasi as $notifikasi) {

                $data = $notifikasi->data;

                if (! is_array($data)) {
                    $dilewati++;
                    continue;
                }

                $idPesanan = (int) (
                    $data['angkringan']['restock_order_id'] ?? 0
                );

                if ($idPesanan < 1) {
                    $dilewati++;
                    continue;
                }

                $pesanan = PesananRestok::query()
                    ->find($idPesanan);

                if ($pesanan === null) {
                    $tidakDitemukan++;
                    continue;
                }

                $actions = $data['actions'] ?? [];

                if (! is_array($actions)) {
                    $dilewati++;
                    continue;
                }

                // Cegah tombol duplikat.
                $sudahAda = collect($actions)
                    ->contains(
                        fn ($action): bool =>
                            is_array($action)
                            && (
                                $action['name'] ?? null
                            ) === 'lihatPesanan'
                    );

                if ($sudahAda) {
                    $dilewati++;
                    continue;
                }

                // Gunakan action yang sudah tersedia
                // pada Resource Supplier.
                $urlPesanan = PesananRestokResource::getUrl(
                    'index',
                    [
                        'tableAction' => 'lihatRincian',
                        'tableActionRecord' =>
                            $pesanan->getKey(),
                    ],
                    isAbsolute: false,
                    panel: 'supplier'
                );

                // Bangun tombol dengan format Filament.
                $pesanBaru = Notification::make()
                    ->actions([
                        Action::make('lihatPesanan')
                            ->label('Lihat Pesanan')
                            ->icon('heroicon-o-eye')
                            ->button()
                            ->color('primary')
                            ->url($urlPesanan)
                            ->markAsRead(),
                    ])
                    ->getDatabaseMessage();

                $tombolBaru = $pesanBaru['actions'] ?? [];

                if (
                    ! is_array($tombolBaru)
                    || $tombolBaru === []
                ) {
                    $this->error(
                        'Gagal membuat format tombol Filament.'
                    );

                    return self::FAILURE;
                }

                // Pertahankan seluruh data lama.
                // Hanya tambahkan action baru.
                $data['actions'] = array_merge(
                    $actions,
                    $tombolBaru
                );

                $perubahan[] = [
                    'notifikasi' => $notifikasi,
                    'data' => $data,
                    'nomor' => $pesanan->number,
                ];
            }
        }

        $jumlah = count($perubahan);

        $this->info(
            'Notifikasi yang perlu diperbarui: ' . $jumlah
        );

        $this->line(
            'Notifikasi dilewati: ' . $dilewati
        );

        $this->line(
            'Pesanan tidak ditemukan: ' . $tidakDitemukan
        );

        if ($jumlah === 0) {
            $this->info(
                'Tidak ada notifikasi lama yang perlu diubah.'
            );

            return self::SUCCESS;
        }

        foreach (array_slice($perubahan, 0, 20) as $item) {
            $this->line(
                'Pesanan: ' . $item['nomor']
            );
        }

        // Mode default hanya pemeriksaan.
        if (! $terapkan) {
            $this->warn(
                'MODE PEMERIKSAAN: Database tidak diubah.'
            );

            $this->line(
                'Gunakan --apply setelah hasil diperiksa.'
            );

            return self::SUCCESS;
        }

        // Simpan seluruh perubahan dalam transaksi.
        // Jika terjadi kegagalan, lakukan rollback.
        try {
            DB::transaction(
                function () use ($perubahan): void {

                    foreach ($perubahan as $item) {

                        $notifikasi = $item['notifikasi'];

                        $notifikasi->data = $item['data'];

                        $notifikasi->save();
                    }
                },
                3
            );
        } catch (Throwable $exception) {
            report($exception);

            $this->error(
                'Gagal memperbarui notifikasi. ' .
                'Transaksi dibatalkan.'
            );

            return self::FAILURE;
        }

        $this->info(
            'Berhasil memperbarui ' .
            $jumlah .
            ' notifikasi restok lama.'
        );

        return self::SUCCESS;
    }
}
