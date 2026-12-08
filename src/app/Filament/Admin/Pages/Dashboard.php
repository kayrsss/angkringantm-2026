<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\AntreanPesananAktif;
use App\Filament\Admin\Widgets\BrandingDashboard;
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
    | BRANDING DI BAGIAN ATAS
    |--------------------------------------------------------------------------
    |
    | Banner Angkringan Teras Malam
    | ditampilkan sebelum statistik.
    |
    */

    protected function getHeaderWidgets(): array
    {
        return [
            BrandingDashboard::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | BANNER SATU KOLOM PENUH
    |--------------------------------------------------------------------------
    */

    public function getHeaderWidgetsColumns(): int|string|array
    {
        return 1;
    }

    /*
    |--------------------------------------------------------------------------
    | WIDGET OPERASIONAL
    |--------------------------------------------------------------------------
    |
    | Semua widget lama tetap dipertahankan.
    | Tidak ada perubahan query maupun data.
    |
    */

    public function getWidgets(): array
    {
        return [
            RingkasanOperasional::class,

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
