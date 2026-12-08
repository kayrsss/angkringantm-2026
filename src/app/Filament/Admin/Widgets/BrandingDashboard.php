<?php

namespace App\Filament\Admin\Widgets;

use Filament\Widgets\Widget;

class BrandingDashboard extends Widget
{
    /*
    |--------------------------------------------------------------------------
    | VIEW BRANDING DASHBOARD
    |--------------------------------------------------------------------------
    */

    protected static string $view =
        'filament.admin.widgets.branding-dashboard';

    /*
    |--------------------------------------------------------------------------
    | POSISI WIDGET
    |--------------------------------------------------------------------------
    */

    protected static ?int $sort = -100;

    /*
    |--------------------------------------------------------------------------
    | LEBAR WIDGET
    |--------------------------------------------------------------------------
    */

    protected int|string|array $columnSpan = 'full';

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES WIDGET BRANDING
    |--------------------------------------------------------------------------
    |
    | Widget ini hanya menampilkan
    | logo, nama angkringan, dan deskripsi.
    |
    | Tidak memuat informasi transaksi.
    |
    | Hak akses halaman Dashboard
    | tetap diatur oleh Filament Panel.
    |
    */

    public static function canView(): bool
    {
        return true;
    }
}
