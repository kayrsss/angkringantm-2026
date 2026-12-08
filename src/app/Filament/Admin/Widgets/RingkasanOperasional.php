<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class RingkasanOperasional extends BaseWidget
{
    /*
     * Prioritas tinggi agar tampil sebelum
     * widget bawaan dan widget lainnya.
     */
    protected static ?int $sort = -100;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    protected function getStats(): array
    {
        /*
         * Hanya pesanan selesai dengan
         * pembayaran berhasil yang dihitung.
         */
        $pesananTerbayar = Pesanan::query()
            ->where(
                'status',
                Pesanan::SELESAI
            )
            ->whereHas(
                'riwayatPembayaran',
                function (Builder $query): void {
                    $query->where(
                        'status',
                        Pembayaran::BERHASIL
                    );
                }
            );

        $totalOmzet = (int) (
            clone $pesananTerbayar
        )->sum('total_amount');

        $jumlahSelesai = (
            clone $pesananTerbayar
        )->count();

        /*
         * Pesanan yang sedang ditangani.
         */
        $pesananAktif = Pesanan::query()
            ->whereIn('status', [
                Pesanan::DIBUAT,
                Pesanan::DITERIMA,
                Pesanan::DIPROSES,
            ])
            ->count();

        /*
         * Pesanan yang belum dibayar.
         */
        $menungguPembayaran = Pesanan::query()
            ->where(
                'status',
                Pesanan::MENUNGGU_PEMBAYARAN
            )
            ->count();

        return [
            Stat::make(
                'Total Omzet',
                'Rp ' . number_format(
                    $totalOmzet,
                    0,
                    ',',
                    '.'
                )
            )
                ->description(
                    'Seluruh periode · selesai dan terbayar'
                )
                ->descriptionIcon(
                    'heroicon-m-banknotes'
                )
                ->color('success'),

            Stat::make(
                'Pesanan Aktif',
                number_format(
                    $pesananAktif,
                    0,
                    ',',
                    '.'
                )
            )
                ->description(
                    'Dibuat, diterima, dan diproses'
                )
                ->descriptionIcon(
                    'heroicon-m-shopping-bag'
                )
                ->color('primary'),

            Stat::make(
                'Menunggu Pembayaran',
                number_format(
                    $menungguPembayaran,
                    0,
                    ',',
                    '.'
                )
            )
                ->description(
                    'Belum terkonfirmasi pembayaran'
                )
                ->descriptionIcon(
                    'heroicon-m-clock'
                )
                ->color('warning'),

            Stat::make(
                'Pesanan Selesai',
                number_format(
                    $jumlahSelesai,
                    0,
                    ',',
                    '.'
                )
            )
                ->description(
                    'Selesai dan pembayaran berhasil'
                )
                ->descriptionIcon(
                    'heroicon-m-check-circle'
                )
                ->color('success'),
        ];
    }
}
