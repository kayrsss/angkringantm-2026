<?php

namespace App\Filament\Supplier\Widgets;

use App\Models\BarangPemasok;
use App\Models\PesananRestok;
use App\Models\RiwayatPengiriman;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class RingkasanSupplier extends StatsOverviewWidget
{
    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $awalBulan = Carbon::now()->startOfMonth();
        $akhirBulan = Carbon::now()->endOfMonth();

        // Menghitung seluruh pesanan berdasarkan status.
        $jumlahPerStatus = PesananRestok::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $jumlah = fn (string $status): int =>
            (int) $jumlahPerStatus->get($status, 0);

        // Menghitung barang katalog yang masih aktif.
        $barangAktif = BarangPemasok::query()
            ->where('is_active', true)
            ->count();

        // Jumlah pesanan yang dibuat bulan ini.
        $pesananBulanIni = PesananRestok::query()
            ->whereBetween('created_at', [
                $awalBulan,
                $akhirBulan,
            ])
            ->count();

        // Total nilai pesanan bulan ini.
        // Pesanan ditolak dan dibatalkan tidak dihitung.
        $nilaiPembelianBulanIni = PesananRestok::query()
            ->whereBetween('created_at', [
                $awalBulan,
                $akhirBulan,
            ])
            ->whereNotIn('status', [
                PesananRestok::DITOLAK,
                PesananRestok::DIBATALKAN,
            ])
            ->sum('total_amount');

        // Menghitung pesanan yang tercatat dikirim bulan ini.
        // Menggunakan riwayat perubahan status pengiriman.
        $pengirimanBulanIni = RiwayatPengiriman::query()
            ->where(
                'to_status',
                PesananRestok::DIKIRIM
            )
            ->whereBetween('created_at', [
                $awalBulan,
                $akhirBulan,
            ])
            ->distinct()
            ->count('restock_order_id');

        return [
            Stat::make(
                'Menunggu Konfirmasi',
                $jumlah(PesananRestok::DIAJUKAN)
            )
                ->description('Pesanan baru dari Admin')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make(
                'Perlu Diproses',
                $jumlah(PesananRestok::DIKONFIRMASI)
                + $jumlah(PesananRestok::DIPROSES)
            )
                ->description('Pesanan yang perlu disiapkan')
                ->descriptionIcon('heroicon-m-cog-6-tooth')
                ->color('info'),

            Stat::make(
                'Dalam Pengiriman',
                $jumlah(PesananRestok::DIKIRIM)
            )
                ->description('Menunggu penerimaan Admin')
                ->descriptionIcon('heroicon-m-truck')
                ->color('primary'),

            Stat::make(
                'Diterima Sebagian',
                $jumlah(PesananRestok::DITERIMA_SEBAGIAN)
            )
                ->description('Masih ada barang yang belum diterima')
                ->descriptionIcon('heroicon-m-cube')
                ->color('warning'),

            Stat::make(
                'Pesanan Selesai',
                $jumlah(PesananRestok::SELESAI)
            )
                ->description('Seluruh barang sudah diterima')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make(
                'Barang Katalog Aktif',
                $barangAktif
            )
                ->description('Barang tersedia untuk restock')
                ->descriptionIcon('heroicon-m-archive-box')
                ->color('success'),

            Stat::make(
                'Pesanan Bulan Ini',
                $pesananBulanIni
            )
                ->description(
                    'Pesanan dibuat pada ' .
                    $awalBulan->translatedFormat('F Y')
                )
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('info'),

            Stat::make(
                'Pengiriman Bulan Ini',
                $pengirimanBulanIni
            )
                ->description('Pesanan dikirim bulan ini')
                ->descriptionIcon('heroicon-m-truck')
                ->color('primary'),

            Stat::make(
                'Nilai Pembelian Bulan Ini',
                'Rp ' . number_format(
                    (float) $nilaiPembelianBulanIni,
                    0,
                    ',',
                    '.'
                )
            )
                ->description(
                    'Nilai pesanan aktif yang dibuat bulan ini'
                )
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }
}
