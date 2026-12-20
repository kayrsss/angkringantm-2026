<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\AntreanPesananAktif;
use App\Filament\Admin\Widgets\GrafikPenjualan;
use App\Filament\Admin\Widgets\LatestAccessLogs;
use App\Filament\Admin\Widgets\PeringatanStokDashboard;
use App\Filament\Admin\Widgets\RingkasanOperasional;
use Awcodes\Overlook\Widgets\OverlookWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    /*
    |--------------------------------------------------------------------------
    | JUDUL DASHBOARD
    |--------------------------------------------------------------------------
    */

    protected static ?string $title = 'Dashboard';

    /*
    |--------------------------------------------------------------------------
    | BRANDING DASHBOARD
    |--------------------------------------------------------------------------
    |
    | Banner utama sudah ditampilkan melalui
    | AdminPanelProvider menggunakan renderHook.
    |
    | Widget BrandingDashboard tidak didaftarkan
    | lagi agar banner tidak muncul dua kali.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | WIDGET OPERASIONAL
    |--------------------------------------------------------------------------
    |
    | Seluruh widget operasional tetap dipertahankan.
    | Grafik penjualan ditampilkan setelah
    | ringkasan operasional.
    |
    */

    public function getWidgets(): array
    {
        return [
            RingkasanOperasional::class,

            GrafikPenjualan::class,

            AntreanPesananAktif::class,

            PeringatanStokDashboard::class,

            LatestAccessLogs::class,

            OverlookWidget::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GRID WIDGET OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function getColumns(): int|string|array
    {
        return 2;
    }
}
