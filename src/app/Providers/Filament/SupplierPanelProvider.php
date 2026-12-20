<?php

namespace App\Providers\Filament;

use App\Filament\Supplier\Widgets\GrafikPenjualanSupplier;
use App\Filament\Admin\Pages\Auth\LoginBerdasarkanRole;
use App\Filament\Supplier\Resources\BarangPemasokResource;
use App\Filament\Supplier\Resources\LaporanRestokResource;
use App\Filament\Supplier\Resources\PesananRestokResource;
use App\Filament\Supplier\Widgets\PesananRestokTerbaru;
use App\Filament\Supplier\Widgets\RingkasanSupplier;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class SupplierPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel

            /*
            |--------------------------------------------------------------------------
            | IDENTITAS PANEL SUPPLIER
            |--------------------------------------------------------------------------
            */

            ->id('supplier')
            ->path('supplier')

            /*
            |--------------------------------------------------------------------------
            | AUTENTIKASI
            |--------------------------------------------------------------------------
            |
            | Menggunakan halaman login yang sama dengan Admin.
            | Pengguna diarahkan berdasarkan role dan hak akses.
            |
            */

            ->login(LoginBerdasarkanRole::class)

            /*
            |--------------------------------------------------------------------------
            | NOTIFIKASI DATABASE SUPPLIER
            |--------------------------------------------------------------------------
            */

            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')

            /*
            |--------------------------------------------------------------------------
            | BRANDING
            |--------------------------------------------------------------------------
            */

            ->brandName('Angkringan Teras Malam')

            ->brandLogo(
                fn () => view('filament.admin.brand')
            )

            ->brandLogoHeight('72px')

            /*
            |--------------------------------------------------------------------------
            | TEMA PANEL SUPPLIER
            |--------------------------------------------------------------------------
            |
            | Espresso   : #38291F
            | Terracotta : #C66A3D
            | Cream      : #FAF8F4
            |
            */

            ->defaultThemeMode(ThemeMode::Light)

            ->font('Plus Jakarta Sans')

            ->colors([
                'primary' => Color::hex('#C66A3D'),
            ])

            /*
            |--------------------------------------------------------------------------
            | LAYOUT PANEL SUPPLIER
            |--------------------------------------------------------------------------
            */

            ->maxContentWidth(
                MaxWidth::SevenExtraLarge
            )

            ->sidebarCollapsibleOnDesktop()

            /*
            |--------------------------------------------------------------------------
            | RESOURCE SUPPLIER
            |--------------------------------------------------------------------------
            |
            | Tidak mengubah resource,
            | data, atau alur restok.
            |
            */

            ->resources([
                PesananRestokResource::class,
                BarangPemasokResource::class,
                LaporanRestokResource::class,
            ])

            /*
            |--------------------------------------------------------------------------
            | DASHBOARD SUPPLIER
            |--------------------------------------------------------------------------
            */

            ->pages([
                Pages\Dashboard::class,
            ])

            /*
            |--------------------------------------------------------------------------
            | WIDGET DASHBOARD
            |--------------------------------------------------------------------------
            |
            | Tetap mempertahankan:
            |
            | 1. Sembilan kartu statistik.
            | 2. Tabel lima pesanan terbaru.
            |
            */

           ->widgets([
            RingkasanSupplier::class,
            GrafikPenjualanSupplier::class,
            PesananRestokTerbaru::class,
            ])

            /*
            |--------------------------------------------------------------------------
            | TEMA FILAMENT
            |--------------------------------------------------------------------------
            */

            ->viteTheme(
                'resources/css/filament/admin/theme.css'
            )

            /*
            |--------------------------------------------------------------------------
            | CSS DASHBOARD DAN LOGIN SUPPLIER
            |--------------------------------------------------------------------------
            |
            | Dashboard menggunakan CSS Angkringan Admin.
            | Login menggunakan CSS yang sama dengan Admin.
            |
            | Tidak menggunakan override warna biru
            | maupun layout split-screen sebelumnya.
            |
            */

            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string =>
                    '<link rel="stylesheet" href="' .
                    e(asset('css/angkringan-admin.css')) .
                    '?v=3">' .
                    '<link rel="stylesheet" href="' .
                    e(asset('css/angkringan-login.css')) .
                    '?v=1">'
            )

            /*
            |--------------------------------------------------------------------------
            | FOOTER HALAMAN LOGIN
            |--------------------------------------------------------------------------
            */

            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => '
                    <div class="angkringan-login-footer">
                        Hemat · Nikmat · Bersahabat
                    </div>
                '
            )

            /*
            |--------------------------------------------------------------------------
            | BANNER DASHBOARD SUPPLIER
            |--------------------------------------------------------------------------
            |
            | Ditampilkan hanya pada:
            | /supplier
            |
            | Tidak ditampilkan pada login
            | atau halaman resource lainnya.
            |
            */

            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,

                function (): string {

                    if (
                        ! request()->is('supplier') &&
                        ! request()->routeIs(
                            'filament.supplier.pages.dashboard'
                        )
                    ) {
                        return '';
                    }

                    $logoUrl = e(
                        asset(
                            'images/logo-gerobak-angkringan-teras-malam.png'
                        )
                    );

                    $namaSupplier = e(
                        (string) (
                            auth()->user()?->name ?? 'Supplier'
                        )
                    );

                    return <<<HTML
<style>
    /* Dashboard Supplier: gunakan seluruh lebar area konten. */
    body .fi-main {
        max-width: none !important;
        width: 100% !important;
    }
</style>
<div
    role="region"
    aria-label="Selamat Datang di Portal Supplier"
    style="
        box-sizing: border-box;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        padding: 24px 28px;
        margin-bottom: 12px;
        background: linear-gradient(
            115deg,
            #38291f 0%,
            #443024 55%,
            #523c2c 100%
        );
        border: 1px solid #523c2c;
        border-radius: 18px;
        box-shadow: 0 8px 24px rgba(56, 41, 31, 0.10);
    "
>
    <div
        style="
            display: flex;
            align-items: center;
            gap: 20px;
            flex: 1;
            min-width: 0;
        "
    >
        <img
            src="{$logoUrl}"
            alt="Logo Gerobak Angkringan Teras Malam"
            style="
                display: block;
                width: 88px;
                height: 88px;
                max-width: 24%;
                flex-shrink: 0;
                object-fit: contain;
            "
        />

        <div style="min-width: 0;">
            <p
                style="
                    margin: 0 0 7px;
                    color: #e8aa45;
                    font-family:
                        'Plus Jakarta Sans',
                        system-ui,
                        sans-serif;
                    font-size: 11px;
                    font-weight: 800;
                    letter-spacing: 1.5px;
                    text-transform: uppercase;
                "
            >
                Portal Pengelolaan Restok
            </p>

            <h2
                style="
                    margin: 0;
                    color: #ffffff;
                    font-family:
                        'Plus Jakarta Sans',
                        system-ui,
                        sans-serif;
                    font-size: clamp(19px, 2vw, 27px);
                    font-weight: 800;
                    line-height: 1.5;
                "
            >
                Halo, {$namaSupplier} 👋
            </h2>

            <p
                style="
                    margin: 7px 0 0;
                    color: #ead7c8;
                    font-family:
                        'Plus Jakarta Sans',
                        system-ui,
                        sans-serif;
                    font-size: 12px;
                    line-height: 1.7;
                "
            >
                Kelola pesanan restok, pengiriman,
                dan katalog barang dari satu tempat.
            </p>
        </div>
    </div>

    <span
        style="
            display: inline-flex;
            align-items: center;
            padding: 8px 13px;
            color: #fff4e3;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.13);
            border-radius: 999px;
            font-family:
                'Plus Jakarta Sans',
                system-ui,
                sans-serif;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        "
    >
        Portal Supplier
    </span>
</div>
HTML;
                }
            )

            /*
            |--------------------------------------------------------------------------
            | MIDDLEWARE
            |--------------------------------------------------------------------------
            |
            | Tidak ada middleware yang dihapus.
            |
            */

            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])

            /*
            |--------------------------------------------------------------------------
            | AUTH MIDDLEWARE
            |--------------------------------------------------------------------------
            */

            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
