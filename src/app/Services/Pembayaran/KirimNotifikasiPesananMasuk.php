<?php

namespace App\Services\Pembayaran;

use App\Filament\Admin\Resources\PesananResource;
use App\Models\Pesanan;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\DatabaseNotification;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class KirimNotifikasiPesananMasuk
{
    public function jalankan(Pesanan $pesanan): void
    {
        $panelAdmin = Filament::getPanel('admin');

        $nomorMeja = $pesanan->meja?->number;

        $judul = filled($nomorMeja)
            ? 'Pesanan Baru - Meja ' . $nomorMeja
            : 'Pesanan Baru Masuk';

        $totalPembayaran = 'Rp ' . number_format(
            (int) $pesanan->total_amount,
            0,
            ',',
            '.'
        );

        $waktuPembayaran = $pesanan->paid_at
            ?->format('d/m/Y H:i:s') ?? '-';

        $urlPesanan = PesananResource::getUrl(
            'index',
            [
                'tableAction' => 'lihatRincian',
                'tableActionRecord' => $pesanan->getKey(),
            ],
            isAbsolute: false,
            panel: 'admin'
        );

        $penerima = User::query()
            ->whereHas('roles', function (Builder $query) {
                $query->whereIn('name', [
                    'Super Admin',
                    'super_admin',
                    'admin_kasir',
                ]);
            })
            ->get();

        foreach ($penerima as $pengguna) {
            if (! $pengguna->canAccessPanel($panelAdmin)) {
                continue;
            }

            $notifikasi = Notification::make()
                ->title($judul)
                ->body(
                    'Pesanan ' . $pesanan->number .
                    ' telah dibayar dan siap diproses.' .
                    "\n\n" .
                    'Total: ' . $totalPembayaran .
                    "\n\n" .
                    'Waktu bayar: ' . $waktuPembayaran . ' WIB'
                )
                ->icon('heroicon-o-shopping-cart')
                ->success()
                ->actions([
                    Action::make('lihatPesanan')
                        ->label('Lihat Pesanan')
                        ->icon('heroicon-o-eye')
                        ->button()
                        ->color('primary')
                        ->url($urlPesanan)
                        ->markAsRead(),
                ]);

            /*
             * Pertahankan format notifikasi Filament.
             */
            $data = $notifikasi->getDatabaseMessage();

            /*
             * Metadata untuk antrean suara.
             */
            $data['angkringan'] = [
                'event' => 'pesanan_customer_masuk',

                'order_id' => (int) $pesanan->getKey(),

                'order_number' => (string) $pesanan->number,

                'table_number' => filled($nomorMeja)
                    ? (string) $nomorMeja
                    : null,

                'paid_at' => $pesanan->paid_at
                    ?->toIso8601String(),

                'paid_timestamp' => $pesanan->paid_at
                    ?->getTimestamp(),

                /*
                 * Waktu asli pesanan dibuat.
                 * Digunakan untuk pengurutan audio.
                 */
                'order_created_timestamp' => $pesanan->created_at
                    ?->getTimestamp(),
            ];

            $pengguna->notifyNow(
                new DatabaseNotification($data)
            );
        }
    }
}
