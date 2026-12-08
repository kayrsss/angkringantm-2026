@php
    /*
    |--------------------------------------------------------------------------
    | ANGKRINGAN TERAS MALAM
    | BRANDING FILAMENT V3
    |--------------------------------------------------------------------------
    |
    | Halaman Login:
    | Menampilkan tulisan "angkringan" saja.
    |
    | Halaman Dashboard / Admin:
    | Menampilkan logo gerobak dan
    | tulisan Angkringan Teras Malam.
    |
    */

    $halamanLogin = request()->is('admin/login')
        || request()->routeIs('filament.admin.auth.login');
@endphp

@once
    <link
        href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Pacifico&display=swap"
        rel="stylesheet"
    />

    <style>
        /*
        |--------------------------------------------------------------------------
        | BRANDING UMUM
        |--------------------------------------------------------------------------
        */

        .atm-brand {
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;

            gap: 10px;

            width: max-content;
            max-width: 100%;
            min-width: 0;

            text-decoration: none;
            vertical-align: middle;
        }

        /*
        |--------------------------------------------------------------------------
        | LOGO GEROBAK
        |--------------------------------------------------------------------------
        */

        .atm-brand-icon {
            display: block !important;

            width: 58px !important;
            height: 66px !important;

            max-width: 58px !important;
            max-height: 66px !important;

            flex-shrink: 0;
            object-fit: contain;
        }

        /*
        |--------------------------------------------------------------------------
        | TULISAN BRANDING SIDEBAR
        |--------------------------------------------------------------------------
        */

        .atm-brand-name {
            display: block;
            flex-shrink: 0;

            color: #ffffff;

            font-family:
                'Pacifico',
                'Segoe Script',
                cursive;

            font-size: 20px;
            font-weight: 400;
            line-height: 1.45;
            white-space: nowrap;

            text-shadow:
                0 1px 2px rgba(0, 0, 0, 0.3);
        }

        /*
         * Kapital A pada Angkringan.
         */
        .atm-brand-initial {
            font-family:
                'Dancing Script',
                'Segoe Script',
                cursive;

            font-size: 1.2em;
            font-weight: 700;
        }

        /*
        |--------------------------------------------------------------------------
        | SIDEBAR ADMIN
        |--------------------------------------------------------------------------
        |
        | Pertahankan branding yang
        | sebelumnya sudah sesuai.
        |
        */

        .fi-sidebar .fi-sidebar-header {
            height: auto !important;
            min-height: 110px !important;

            padding-top: 14px !important;
            padding-bottom: 14px !important;

            background-color: #38291f !important;
        }

        .fi-sidebar .fi-logo {
            height: auto !important;
            min-height: 0 !important;

            padding-left: 0 !important;
            max-width: 100%;
        }

        .fi-sidebar .fi-logo::after {
            content: none !important;
            display: none !important;
        }

        /*
        |--------------------------------------------------------------------------
        | LOGIN - TULISAN ANGKRINGAN
        |--------------------------------------------------------------------------
        |
        | Tidak menggunakan logo gerobak.
        | Tidak menggunakan handwriting.
        |
        | Mengikuti tampilan login lama.
        |
        */

        .fi-simple-header .fi-logo {
            display: flex !important;
            align-items: center;
            justify-content: center;

            width: 100% !important;
            height: auto !important;

            max-height: none !important;
            max-width: 100% !important;

            padding: 0 !important;
            margin: 0 !important;

            object-fit: initial !important;
        }

        .atm-login-brand {
            display: block;

            width: auto;
            max-width: 100%;

            margin: 0 auto;
            padding: 0;

            color: #111827 !important;

            font-family:
                'Plus Jakarta Sans',
                'Montserrat',
                system-ui,
                sans-serif;

            font-size: 23px;
            font-weight: 800;
            line-height: 1.4;

            letter-spacing: -0.5px;
            text-align: center;

            text-decoration: none !important;
        }

        /*
         * Jangan tampilkan tulisan branding
         * tambahan dari style sidebar.
         */
        .fi-simple-header .fi-logo::after {
            content: none !important;
            display: none !important;
        }

        /*
        |--------------------------------------------------------------------------
        | TOPBAR MOBILE
        |--------------------------------------------------------------------------
        */

        .fi-topbar .atm-brand {
            gap: 7px;
        }

        .fi-topbar .atm-brand-icon {
            width: 36px !important;
            height: 42px !important;

            max-width: 36px !important;
            max-height: 42px !important;
        }

        .fi-topbar .atm-brand-name {
            font-size: 13px;
            line-height: 1.4;
        }

        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE MOBILE
        |--------------------------------------------------------------------------
        */

        @media (max-width: 640px) {
            .fi-simple-header .atm-login-brand {
                font-size: 21px;
            }

            .fi-sidebar .atm-brand {
                gap: 8px;
            }

            .fi-sidebar .atm-brand-icon {
                width: 50px !important;
                height: 58px !important;

                max-width: 50px !important;
                max-height: 58px !important;
            }

            .fi-sidebar .atm-brand-name {
                font-size: 17px;
            }
        }
    </style>
@endonce

@if ($halamanLogin)

    {{--
    |--------------------------------------------------------------------------
    | BRANDING KHUSUS LOGIN
    |--------------------------------------------------------------------------
    |
    | Menampilkan nama angkringantm saja,
    | sesuai tampilan localhost sebelumnya.
    |
    --}}

    <span class="atm-login-brand">
        angkringantm
    </span>

@else

    {{--
    |--------------------------------------------------------------------------
    | BRANDING SIDEBAR DAN PANEL ADMIN
    |--------------------------------------------------------------------------
    |
    | Gerobak transparan serta tulisan
    | handwriting tetap digunakan.
    |
    --}}

    <div
        class="atm-brand"
        aria-label="Angkringan Teras Malam"
    >
        <img
            class="atm-brand-icon"
            src="{{ asset('images/logo-gerobak-angkringan-teras-malam.png') }}"
            alt=""
            aria-hidden="true"
        />

        <span class="atm-brand-name">
            <span class="atm-brand-initial">A</span>ngkringan
            <br />
            Teras Malam
        </span>
    </div>

@endif
