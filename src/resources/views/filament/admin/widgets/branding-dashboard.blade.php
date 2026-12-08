@once
    <style>
        /*
        |--------------------------------------------------------------------------
        | ANGKRINGAN TERAS MALAM
        | DASHBOARD BRANDING
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-banner {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;

            min-height: 150px;
            padding: 24px 30px;

            overflow: hidden;

            background:
                linear-gradient(
                    115deg,
                    #38291f 0%,
                    #443024 55%,
                    #523c2c 100%
                );

            border: 1px solid #523c2c;
            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(56, 41, 31, 0.10);
        }

        /*
        |--------------------------------------------------------------------------
        | AKSEN DEKORATIF
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-banner::after {
            content: "";
            position: absolute;

            width: 220px;
            height: 220px;

            right: -70px;
            bottom: -145px;

            border: 1px solid rgba(
                232,
                170,
                69,
                0.20
            );

            border-radius: 50%;
            pointer-events: none;
        }

        /*
        |--------------------------------------------------------------------------
        | IDENTITAS UTAMA
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-identity {
            position: relative;
            z-index: 1;

            display: flex;
            align-items: center;
            gap: 22px;

            min-width: 0;
        }

        /*
        |--------------------------------------------------------------------------
        | LOGO GEROBAK
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-logo {
            display: block;

            width: 108px;
            height: 108px;

            max-width: none;
            flex-shrink: 0;

            object-fit: contain;
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI BRAND
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-brand-info {
            min-width: 0;
        }

        .atm-dashboard-eyebrow {
            margin: 0 0 8px;

            color: #e8aa45;

            font-family:
                'Plus Jakarta Sans',
                system-ui,
                sans-serif;

            font-size: 11px;
            font-weight: 800;

            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        /*
        |--------------------------------------------------------------------------
        | NAMA ANGKRINGAN
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-brand-name {
            margin: 0;

            color: #ffffff;

            font-family:
                'Pacifico',
                'Segoe Script',
                cursive;

            font-size: 27px;
            font-weight: 400;

            line-height: 1.65;
            letter-spacing: 0;
        }

        .atm-dashboard-brand-initial {
            font-family:
                'Dancing Script',
                'Segoe Script',
                cursive;

            font-size: 1.2em;
            font-weight: 700;
        }

        /*
        |--------------------------------------------------------------------------
        | DESKRIPSI
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-brand-desc {
            margin: 8px 0 0;

            color: #ead7c8;

            font-family:
                'Plus Jakarta Sans',
                system-ui,
                sans-serif;

            font-size: 12px;
            line-height: 1.7;
        }

        /*
        |--------------------------------------------------------------------------
        | LABEL PANEL
        |--------------------------------------------------------------------------
        */

        .atm-dashboard-panel-label {
            position: relative;
            z-index: 1;

            display: inline-flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            padding: 9px 14px;

            color: #fff4e3;

            background: rgba(
                255,
                255,
                255,
                0.08
            );

            border: 1px solid rgba(
                255,
                255,
                255,
                0.13
            );

            border-radius: 999px;

            font-family:
                'Plus Jakarta Sans',
                system-ui,
                sans-serif;

            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE TABLET
        |--------------------------------------------------------------------------
        */

        @media (max-width: 1024px) {
            .atm-dashboard-banner {
                padding: 20px 22px;
            }

            .atm-dashboard-logo {
                width: 88px;
                height: 88px;
            }

            .atm-dashboard-brand-name {
                font-size: 23px;
            }

            .atm-dashboard-panel-label {
                display: none;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE MOBILE
        |--------------------------------------------------------------------------
        */

        @media (max-width: 640px) {
            .atm-dashboard-banner {
                min-height: 0;
                padding: 20px 16px;
                border-radius: 14px;
            }

            .atm-dashboard-identity {
                align-items: center;
                gap: 13px;
            }

            .atm-dashboard-logo {
                width: 65px;
                height: 72px;
            }

            .atm-dashboard-eyebrow {
                font-size: 9px;
                letter-spacing: 1px;
                margin-bottom: 4px;
            }

            .atm-dashboard-brand-name {
                font-size: 17px;
                line-height: 1.65;
            }

            .atm-dashboard-brand-desc {
                margin-top: 5px;
                font-size: 10px;
                line-height: 1.5;
            }
        }
    </style>
@endonce

<x-filament-widgets::widget>
    <section
        class="atm-dashboard-banner"
        aria-label="Dashboard Angkringan Teras Malam"
    >
        <div class="atm-dashboard-identity">

            {{-- Logo gerobak transparan --}}
            <img
                class="atm-dashboard-logo"
                src="{{ asset('images/logo-gerobak-angkringan-teras-malam.png') }}"
                alt="Logo Gerobak Angkringan Teras Malam"
            />

            {{-- Informasi branding --}}
            <div class="atm-dashboard-brand-info">

                <p class="atm-dashboard-eyebrow">
                    Dashboard Operasional
                </p>

                <h2 class="atm-dashboard-brand-name">
                    <span class="atm-dashboard-brand-initial">A</span>ngkringan
                    Teras Malam
                </h2>

                <p class="atm-dashboard-brand-desc">
                    Pantau pesanan, pembayaran, dan stok
                    dalam satu tempat.
                </p>

            </div>
        </div>

        <span class="atm-dashboard-panel-label">
            Admin / Kasir
        </span>
    </section>
</x-filament-widgets::widget>
