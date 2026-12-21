<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Auth\LoginBerdasarkanRole;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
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
use Joaopaulolndev\FilamentEditProfile\Pages\EditProfilePage;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->spa()

            /*
            |--------------------------------------------------------------------------
            | AUTENTIKASI
            |--------------------------------------------------------------------------
            */

            ->login(LoginBerdasarkanRole::class)
            ->passwordReset()
            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')
            ->profile(
                \App\Filament\Pages\Auth\EditProfile::class,
                isSimple: false
            )

            /*
            |--------------------------------------------------------------------------
            | BRANDING SIDEBAR DAN LOGIN
            |--------------------------------------------------------------------------
            */

            ->brandName('Angkringan Teras Malam')
            ->brandLogo(
                fn () => view('filament.admin.brand')
            )
            ->brandLogoHeight('72px')

            /*
            |--------------------------------------------------------------------------
            | TEMA ADMIN
            |--------------------------------------------------------------------------
            */

            ->defaultThemeMode(ThemeMode::Light)
            ->font('Plus Jakarta Sans')
            ->colors([
                'primary' => Color::hex('#C66A3D'),
            ])

            /*
            |--------------------------------------------------------------------------
            | LAYOUT
            |--------------------------------------------------------------------------
            */

            ->maxContentWidth(
                MaxWidth::SevenExtraLarge
            )
            ->sidebarCollapsibleOnDesktop()

            /*
            |--------------------------------------------------------------------------
            | RESOURCES
            |--------------------------------------------------------------------------
            */

            ->discoverResources(
                in: app_path('Filament/Admin/Resources'),
                for: 'App\\Filament\\Admin\\Resources'
            )

            /*
            |--------------------------------------------------------------------------
            | PAGES
            |--------------------------------------------------------------------------
            */

            ->discoverPages(
                in: app_path('Filament/Admin/Pages'),
                for: 'App\\Filament\\Admin\\Pages'
            )
            ->pages([])

            /*
            |--------------------------------------------------------------------------
            | CLUSTERS
            |--------------------------------------------------------------------------
            */

            ->discoverClusters(
                in: app_path('Filament/Admin/Clusters'),
                for: 'App\\Filament\\Admin\\Clusters'
            )

            /*
            |--------------------------------------------------------------------------
            | WIDGETS
            |--------------------------------------------------------------------------
            */

            ->discoverWidgets(
                in: app_path('Filament/Admin/Widgets'),
                for: 'App\\Filament\\Admin\\Widgets'
            )
            ->widgets([
                \Awcodes\Overlook\Widgets\OverlookWidget::class,
            ])

            /*
            |--------------------------------------------------------------------------
            | NAVIGASI
            |--------------------------------------------------------------------------
            */

            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Administration'),
            ])

            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label(
                        fn () => auth()->user()->name
                    )
                    ->url(
                        fn (): string => EditProfilePage::getUrl()
                    )
                    ->icon('heroicon-m-user-circle'),
            ])

            /*
            |--------------------------------------------------------------------------
            | PLUGINS
            |--------------------------------------------------------------------------
            */

            ->plugins([
                \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make()
                    ->gridColumns([
                        'default' => 2,
                        'lg' => 3,
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 2,
                        'lg' => 3,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 2,
                        'lg' => 3,
                    ]),

                \Hasnayeen\Themes\ThemesPlugin::make(),

                \Njxqlus\FilamentProgressbar\FilamentProgressbarPlugin::make()
                    ->color('#29b'),

                \Awcodes\LightSwitch\LightSwitchPlugin::make()
                    ->position(
                        \Awcodes\LightSwitch\Enums\Alignment::BottomCenter
                    )
                    ->enabledOn([
                        'auth.password',
                    ]),

                \Awcodes\Overlook\OverlookPlugin::make()
                    ->includes([
                        \App\Filament\Admin\Resources\UserResource::class,
                    ]),

                \Joaopaulolndev\FilamentEditProfile\FilamentEditProfilePlugin::make()
                    ->slug('my-profile')
                    ->setTitle('My Profile')
                    ->shouldRegisterNavigation(false)
                    ->shouldShowDeleteAccountForm(false)
                    ->shouldShowSanctumTokens(false)
                    ->shouldShowBrowserSessionsForm()
                    ->shouldShowAvatarForm(),
            ])

            /*
            |--------------------------------------------------------------------------
            | ACTIVITY LOG
            |--------------------------------------------------------------------------
            */

            ->resources([
                config('filament-logger.activity_resource'),
            ])

            /*
            |--------------------------------------------------------------------------
            | CSS FILAMENT
            |--------------------------------------------------------------------------
            */

            ->viteTheme(
                'resources/css/filament/admin/theme.css'
            )

            /*
            |--------------------------------------------------------------------------
            | CUSTOM CSS ADMIN DAN LOGIN
            |--------------------------------------------------------------------------
            |
            | CSS Admin tetap digunakan untuk dashboard.
            | CSS Login menggunakan selector khusus form autentikasi.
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
            | KONTROL NOTIFIKASI SUARA PESANAN
            |--------------------------------------------------------------------------
            |
            | Tombol speaker ditampilkan pada navbar Admin.
            | Pemutaran suara diproses oleh browser.
            | Mendukung navigasi SPA Filament.
            |
            */

            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.admin.suara-pesanan')
            )

           ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string =>
                    '<script src="' .
                    e(asset('js/angkringan-notifikasi-suara.js')) .
                    '?v=8" data-navigate-once></script>'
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
            | BANNER BRANDING DASHBOARD
            |--------------------------------------------------------------------------
            |
            | Banner hanya ditampilkan di:
            | /admin
            |
            | Tetap menggunakan logo gerobak
            | yang sudah tersedia di public/images.
            |
            | Huruf A pada kata Angkringan
            | menggunakan Dancing Script
            | agar kapital lebih jelas.
            |
            */

            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,

                function (): string {

                    if (
                        ! request()->is('admin') &&
                        ! request()->routeIs(
                            'filament.admin.pages.dashboard'
                        )
                    ) {
                        return '';
                    }

                    $logoUrl = e(
                        asset(
                            'images/logo-gerobak-angkringan-teras-malam.png'
                        )
                    );

                    return <<<HTML
<div
    role="region"
    aria-label="Branding Dashboard Angkringan Teras Malam"
    style="
        width: 100%;
        box-sizing: border-box;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 22px 26px;
        margin: 0 0 8px;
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
            gap: 18px;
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
                    margin: 0 0 6px;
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
                Dashboard Operasional
            </p>

            <h2
                style="
                    margin: 0;
                    color: #ffffff;
                    font-family:
                        'Pacifico',
                        'Segoe Script',
                        cursive;
                    font-size: clamp(19px, 2vw, 27px);
                    font-weight: 400;
                    line-height: 1.5;
                "
            >
                <span
                    style="
                        font-family:
                            'Dancing Script',
                            'Segoe Script',
                            cursive;
                        font-size: 1.35em;
                        font-weight: 700;
                        text-transform: uppercase;
                    "
                >A</span>ngkringan Teras Malam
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
                    line-height: 1.6;
                "
            >
                Pantau pesanan, pembayaran, dan stok dalam satu tempat.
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
        Admin / Kasir
    </span>
</div>
HTML;
                }
            )

            /*
            |--------------------------------------------------------------------------
            | MIDDLEWARE
            |--------------------------------------------------------------------------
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
                \Hasnayeen\Themes\Http\Middleware\SetTheme::class,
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
