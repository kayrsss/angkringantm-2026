@php
    $menuPerKategori = $daftarMenu->groupBy('category_id');

    $bannerLokal = 'images/banner-angkringan-malam.jpg';

    $menggunakanFotoCadangan = ! is_file(
        public_path($bannerLokal)
    );

    $bannerFoto = ! $menggunakanFotoCadangan
        ? asset($bannerLokal)
        : 'https://upload.wikimedia.org/wikipedia/commons/8/87/Angkringan_di_Jl._Jayabaya_Jombang_-_Malam_Tahun_Baru_2024.jpg';
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#38291F">

    <title>Menu - Angkringan Teras Malam</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>
        :root {
            --background: #FAF8F4;
            --surface: #FFFFFF;
            --espresso: #38291F;
            --espresso-dark: #241911;
            --terracotta: #C66A3D;
            --terracotta-dark: #A9522A;
            --text: #29231F;
            --muted: #82776F;
            --border: #EEE7DF;
            --red: #C74646;
            --shadow: 0 8px 28px rgba(56, 41, 31, .06);
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        body.cart-open {
            overflow: hidden;
        }

        button,
        input,
        textarea {
            font: inherit;
        }

        button {
            cursor: pointer;
        }

        button:disabled {
            cursor: not-allowed;
            opacity: .5;
        }

        [hidden] {
            display: none !important;
        }

        .site-shell {
            width: min(100%, 1200px);
            margin: 0 auto;
            padding: 0 20px 50px;
        }

        /* HEADER CUSTOMER */

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 20px 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .brand-icon {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 14px;
            background: var(--espresso);
            overflow: hidden;
        }

        .brand-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .brand-name {
            display: block;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: -.5px;
            line-height: 1.35;
        }

        .brand-caption {
            display: block;
            color: var(--muted);
            font-size: 10px;
            margin-top: 3px;
        }

        .table-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #FFFFFF;
            color: var(--espresso);
            border: 1px solid var(--border);
            border-radius: 100px;
            padding: 10px 14px;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        /* BANNER */

        .hero {
            min-height: 255px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: flex-end;
            border-radius: 24px;
            background: linear-gradient(135deg, #493021, #1E1712);
            color: #FFFFFF;
            margin-bottom: 26px;
            isolation: isolate;
        }

        .hero-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 46%;
            display: block;
            opacity: .88;
            z-index: -2;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            z-index: -1;
            background: linear-gradient(
                90deg,
                rgba(25, 16, 11, .92) 0%,
                rgba(25, 16, 11, .78) 52%,
                rgba(25, 16, 11, .22) 100%
            );
        }

        .hero-content {
            position: relative;
            z-index: 1;
            padding: 30px;
            max-width: 560px;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            background: rgba(255, 255, 255, .14);
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 100px;
            padding: 7px 12px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .4px;
            margin-bottom: 13px;
        }

        .hero h1 {
            font-size: clamp(26px, 4vw, 40px);
            line-height: 1.22;
            letter-spacing: -1.3px;
            margin: 0 0 10px;
            font-weight: 800;
        }

        .hero p {
            font-size: 13px;
            line-height: 1.8;
            color: #EDE1D6;
            margin: 0;
            max-width: 360px;
        }

        .hero-table {
            display: inline-flex;
            align-items: center;
            background: #FFF2DD;
            color: var(--espresso);
            border-radius: 100px;
            padding: 10px 16px;
            margin-top: 17px;
            font-size: 12px;
            font-weight: 800;
        }

        /* KATALOG */

        .content-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 340px;
            gap: 24px;
            align-items: start;
        }

        .catalog {
            min-width: 0;
        }

        .catalog-intro {
            margin-bottom: 16px;
        }

        .catalog-intro h2 {
            margin: 0 0 6px;
            font-size: 23px;
            letter-spacing: -.8px;
        }

        .catalog-intro p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .category-navigation {
            display: flex;
            align-items: center;
            gap: 9px;
            overflow-x: auto;
            padding: 5px 0 15px;
            margin-bottom: 12px;
            scrollbar-width: none;
            position: sticky;
            top: 0;
            z-index: 10;
            background: var(--background);
        }

        .category-navigation::-webkit-scrollbar {
            display: none;
        }

        .category-pill {
            border: 1px solid var(--border);
            background: #FFFFFF;
            color: var(--espresso);
            border-radius: 100px;
            padding: 11px 18px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            transition: background .15s, color .15s;
        }

        .category-pill.active {
            background: var(--espresso);
            border-color: var(--espresso);
            color: #FFFFFF;
        }

        .category-section {
            margin-bottom: 31px;
        }

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 15px;
        }

        .section-heading h3 {
            font-size: 17px;
            font-weight: 800;
            margin: 0;
            letter-spacing: -.5px;
        }

        .section-count {
            color: var(--muted);
            font-size: 11px;
        }

        .products {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        /* KARTU PRODUK */

        .product-card {
            min-width: 0;
            overflow: hidden;
            border-radius: 18px;
            background: var(--surface);
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
        }

        .product-media {
            position: relative;
            height: 175px;
            background: #F0E4D5;
            overflow: hidden;
        }

        .product-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .product-placeholder {
            height: 100%;
            display: grid;
            place-items: center;
            font-size: 52px;
            background: linear-gradient(135deg, #F0DDC5, #F9F2E9);
        }

        .availability-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            border-radius: 100px;
            padding: 7px 10px;
            font-size: 10px;
            font-weight: 800;
            background: #E7F5EB;
            color: #246C46;
        }

        .availability-badge.empty {
            background: #FCE9E7;
            color: var(--red);
        }

        .product-body {
            padding: 15px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-title {
            font-size: 14px;
            font-weight: 800;
            margin: 0 0 7px;
            line-height: 1.5;
        }

        .product-description {
            margin: 0;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.65;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
            min-height: 36px;
        }

        .product-spacer {
            flex: 1;
        }

        .product-stock {
            margin-top: 11px;
            color: var(--muted);
            font-size: 10px;
        }

        .product-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
        }

        .product-price {
            color: var(--espresso);
            font-size: 15px;
            font-weight: 800;
            letter-spacing: -.4px;
        }

        .add-button {
            border: 0;
            border-radius: 11px;
            background: var(--terracotta);
            color: #FFFFFF;
            min-width: 40px;
            height: 40px;
            padding: 0 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-weight: 800;
            font-size: 13px;
        }

        .add-button:not(:disabled):hover {
            background: var(--terracotta-dark);
        }

        .empty-menu {
            padding: 45px 20px;
            background: #FFFFFF;
            border: 1px dashed var(--border);
            border-radius: 18px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }

        /* KERANJANG */

        .cart-shell {
            min-width: 0;
        }

        .cart-backdrop {
            display: none;
        }

        .cart {
            background: #FFFFFF;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 21px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 20px;
        }

        .cart-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .cart-heading h2 {
            font-size: 19px;
            margin: 0;
            letter-spacing: -.5px;
        }

        .close-cart {
            display: none;
            border: 0;
            background: #F6F1EB;
            color: var(--espresso);
            border-radius: 10px;
            width: 36px;
            height: 36px;
            font-weight: 800;
            font-size: 18px;
        }

        .cart-subtitle {
            color: var(--muted);
            font-size: 12px;
            margin: 0 0 16px;
        }

        .cart-items {
            max-height: 315px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #C7B7A8 transparent;
        }

        .cart-empty {
            padding: 30px 14px;
            text-align: center;
            background: #FAF8F4;
            border-radius: 14px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .cart-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            border-bottom: 1px solid var(--border);
            padding: 13px 0;
        }

        .cart-item-media {
            width: 59px;
            height: 59px;
            flex-shrink: 0;
            overflow: hidden;
            border-radius: 10px;
            background: #F4E6D5;
            display: grid;
            place-items: center;
        }

        .cart-item-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cart-item-content {
            flex: 1;
            min-width: 0;
        }

        .cart-item-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
        }

        .cart-item-name {
            font-size: 12px;
            font-weight: 800;
            line-height: 1.5;
        }

        .cart-item-variant {
            font-size: 11px;
            color: var(--muted);
            margin-top: 3px;
        }

        .remove-item {
            border: 0;
            background: transparent;
            color: var(--red);
            font-size: 18px;
            padding: 0 4px;
        }

        .cart-item-price {
            color: var(--terracotta-dark);
            font-size: 12px;
            font-weight: 800;
            margin-top: 4px;
        }

        .cart-item-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .quantity-control button {
            width: 29px;
            height: 29px;
            border: 1px solid #E7DCD1;
            border-radius: 9px;
            background: #FFF9F2;
            color: var(--espresso);
            font-weight: 800;
        }

        .quantity-control span,
        .quantity-control strong {
            font-size: 12px;
            font-weight: 800;
            min-width: 12px;
            text-align: center;
        }

        .cart-item-subtotal {
            font-size: 11px;
            color: var(--muted);
            white-space: nowrap;
        }

        /* RINGKASAN KERANJANG */

        .cart-count-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 15px;
            margin-top: 17px;
            background: #F9F0E6;
            border-radius: 13px 13px 0 0;
            border-bottom: 1px solid #E9D9C7;
        }

        .cart-count-summary span {
            color: var(--espresso);
            font-size: 12px;
            font-weight: 700;
        }

        .cart-count-summary strong {
            color: var(--espresso);
            font-size: 13px;
            font-weight: 800;
            white-space: nowrap;
        }

        .cart-total-box {
            background: #F9F0E6;
            border-radius: 0 0 13px 13px;
            padding: 15px;
            margin-top: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .cart-total-box span {
            font-size: 12px;
            font-weight: 700;
        }

        .cart-total-box strong {
            font-size: 19px;
            color: var(--espresso);
            font-weight: 800;
        }

        /* FORM CHECKOUT */

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 800;
            margin: 17px 0 8px;
        }

        .form-label .required {
            color: var(--red);
        }

        .form-input {
            width: 100%;
            border: 1px solid #E9DED2;
            border-radius: 11px;
            padding: 12px 13px;
            background: #FFFFFF;
            color: var(--text);
            outline: none;
            font-size: 12px;
        }

        .form-input:focus {
            border-color: var(--terracotta);
            box-shadow: 0 0 0 3px rgba(198, 106, 61, .1);
        }

        textarea.form-input {
            resize: vertical;
            min-height: 75px;
        }

        .checkout-error {
            display: none;
            margin-top: 15px;
            background: #FFF0EF;
            color: #A92D2D;
            padding: 12px;
            border-radius: 11px;
            font-size: 12px;
            line-height: 1.6;
        }

        .checkout-button {
            width: 100%;
            border: 0;
            border-radius: 12px;
            background: var(--terracotta);
            color: #FFFFFF;
            padding: 15px;
            margin-top: 16px;
            font-size: 12px;
            font-weight: 800;
        }

        .checkout-button:not(:disabled):hover {
            background: var(--terracotta-dark);
        }

        .cart-note {
            color: var(--muted);
            font-size: 10px;
            line-height: 1.6;
            margin: 12px 0 0;
            text-align: center;
        }

        .mobile-cart-bar {
            display: none;
        }

        .footer {
            margin-top: 50px;
            padding: 22px 0;
            border-top: 1px solid var(--border);
            text-align: center;
            font-size: 11px;
            color: var(--muted);
            line-height: 1.8;
        }

        .footer a {
            color: var(--terracotta-dark);
        }

        /* MODAL VARIAN */

        .variant-modal {
            width: min(92vw, 460px);
            max-height: min(88dvh, 750px);
            border: 1px solid var(--border);
            border-radius: 22px;
            background: var(--surface);
            color: var(--text);
            padding: 23px;
            box-shadow: 0 22px 75px rgba(25, 18, 14, .22);
            overflow-y: auto;
        }

        .variant-modal::backdrop {
            background: rgba(25, 18, 14, .65);
        }

        .variant-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .variant-modal-caption {
            color: var(--terracotta-dark);
            font-size: 11px;
            font-weight: 800;
            margin: 0 0 5px;
        }

        .variant-modal-header h2 {
            font-size: 21px;
            letter-spacing: -.5px;
            margin: 0;
        }

        .variant-close {
            border: 0;
            background: #F6F1EB;
            color: var(--espresso);
            border-radius: 10px;
            font-size: 22px;
            width: 37px;
            height: 37px;
            flex-shrink: 0;
        }

        .variant-modal-instruction {
            font-size: 12px;
            line-height: 1.7;
            color: var(--muted);
            margin: 14px 0 17px;
        }

        .variant-options {
            display: grid;
            gap: 9px;
        }

        .variant-choice {
            display: flex;
            gap: 11px;
            align-items: center;
            padding: 13px;
            border: 1px solid #E9DED2;
            border-radius: 12px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
        }

        .variant-choice:has(input:checked) {
            border-color: var(--terracotta);
            background: #FFF6EF;
        }

        .variant-choice input {
            accent-color: var(--terracotta);
        }

        .variant-choice span {
            flex: 1;
        }

        .variant-choice strong {
            color: var(--espresso);
            font-size: 12px;
        }

        .variant-modal-bottom {
            border-top: 1px solid var(--border);
            margin-top: 18px;
            padding-top: 17px;
        }

        .variant-modal-quantity,
        .variant-modal-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-size: 13px;
        }

        .variant-modal-total {
            margin-top: 15px;
        }

        .variant-modal-total strong {
            font-size: 18px;
            color: var(--espresso);
        }

        .variant-error {
            color: var(--red);
            font-size: 11px;
            min-height: 16px;
            margin: 8px 0 0;
            line-height: 1.6;
        }

        /* RESPONSIVE TABLET */

        @media (max-width: 900px) {
            .content-layout {
                display: block;
            }

            .cart-shell {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 100;
            }

            .cart-shell.is-open {
                display: block;
            }

            .cart-backdrop {
                display: block;
                position: absolute;
                inset: 0;
                width: 100%;
                border: 0;
                background: rgba(25, 18, 14, .6);
            }

            .cart {
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                top: auto;
                width: 100%;
                max-height: 92dvh;
                overflow-y: auto;
                border-radius: 23px 23px 0 0;
                padding: 22px 18px 30px;
            }

            .close-cart {
                display: block;
            }

            .mobile-cart-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                position: fixed;
                left: 50%;
                transform: translateX(-50%);
                bottom: max(
                    12px,
                    env(safe-area-inset-bottom)
                );
                z-index: 50;
                width: calc(100% - 28px);
                max-width: 500px;
                border: 0;
                border-radius: 16px;
                background: var(--espresso);
                color: #FFFFFF;
                box-shadow: 0 10px 30px rgba(30, 19, 13, .24);
                padding: 13px 18px;
                text-align: left;
            }

            .mobile-cart-info {
                display: flex;
                flex-direction: column;
                gap: 4px;
            }

            .mobile-cart-count {
                font-size: 11px;
                opacity: .8;
            }

            .mobile-cart-total {
                font-weight: 800;
                font-size: 16px;
            }

            .mobile-cart-action {
                background: var(--terracotta);
                padding: 10px 15px;
                border-radius: 10px;
                font-size: 12px;
                font-weight: 800;
                white-space: nowrap;
            }

            .site-shell {
                padding-bottom: 110px;
            }
        }

        /* RESPONSIVE MOBILE */

        @media (max-width: 600px) {
            .site-shell {
                padding-left: 15px;
                padding-right: 15px;
            }

            .topbar {
                padding: 16px 0;
            }

            .brand-icon {
                width: 40px;
                height: 40px;
            }

            .brand-name {
                font-size: 12px;
            }

            .brand-caption {
                font-size: 9px;
            }

            .table-indicator {
                font-size: 10px;
                padding: 9px 11px;
            }

            .hero {
                min-height: 245px;
                border-radius: 20px;
                margin-bottom: 27px;
            }

            .hero-content {
                padding: 23px;
            }

            .hero h1 {
                font-size: 27px;
            }

            .hero p {
                font-size: 11px;
            }

            .catalog-intro h2 {
                font-size: 21px;
            }

            .products {
                gap: 11px;
            }

            .product-media {
                height: 135px;
            }

            .product-body {
                padding: 11px;
            }

            .product-title {
                font-size: 12px;
            }

            .product-description {
                font-size: 10px;
                min-height: 33px;
            }

            .product-price {
                font-size: 12px;
            }

            .add-button {
                min-width: 34px;
                height: 35px;
                padding: 0 9px;
                font-size: 11px;
            }

            .availability-badge {
                top: 8px;
                right: 8px;
                font-size: 9px;
                padding: 5px 8px;
            }

            .section-heading h3 {
                font-size: 15px;
            }

            .variant-modal {
                padding: 19px;
            }
        }

        @media (max-width: 350px) {
            .product-media {
                height: 115px;
            }

            .product-bottom {
                flex-wrap: wrap;
            }

            .add-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="site-shell">

        {{-- HEADER CUSTOMER --}}
        <div class="topbar">
            <div class="brand">
                <div class="brand-icon">
                    <img
                        src="{{ asset('images/logo-gerobak-angkringan-teras-malam.png') }}"
                        alt="Logo gerobak Angkringan Teras Malam"
                        width="44"
                        height="44"
                    >
                </div>

                <div>
                    <span class="brand-name">
                        Angkringan<br>Teras Malam
                    </span>

                    <span class="brand-caption">
                        Hangat · Nikmat · Bersahabat
                    </span>
                </div>
            </div>

            <div class="table-indicator">
                <span>▣</span>
                <span>Meja {{ $meja->number }}</span>
            </div>
        </div>

        {{-- BANNER --}}
        <section class="hero">
            <img
                class="hero-image"
                src="{{ $bannerFoto }}"
                alt="Suasana angkringan pada malam hari"
                loading="eager"
                fetchpriority="high"
                onerror="this.style.display='none'"
            >

            <div class="hero-overlay"></div>

            <div class="hero-content">
                <span class="hero-eyebrow">
                    ✦ ANGKRINGAN TERAS MALAM
                </span>

                <h1>
                    Selamat Datang<br>
                    di Teras Malam 👋
                </h1>

                <p>
                    Temani malam dengan menu favorit,
                    sajian hangat, dan suasana yang
                    bikin nyaman.
                </p>

                <div class="hero-table">
                    🍽️ &nbsp; Pesanan Meja {{ $meja->number }}
                </div>
            </div>
        </section>

        <div class="content-layout">

            {{-- DAFTAR MENU --}}
            <main class="catalog">

                <div class="catalog-intro">
                    <h2>Pilih Menu Favoritmu</h2>

                    <p>
                        Mau makan atau ngemil?
                        Pilih menu yang kamu suka.
                    </p>
                </div>

                {{-- NAVIGASI KATEGORI --}}
                <nav
                    class="category-navigation"
                    aria-label="Kategori menu"
                >
                    <button
                        type="button"
                        class="category-pill active"
                        data-category="all"
                        aria-pressed="true"
                    >
                        Semua Menu
                    </button>

                    @foreach ($menuPerKategori as $categoryId => $items)
                        <button
                            type="button"
                            class="category-pill"
                            data-category="{{ $categoryId }}"
                            aria-pressed="false"
                        >
                            {{ $kategori[$categoryId] ?? 'Kategori ' . $categoryId }}
                        </button>
                    @endforeach
                </nav>

                {{-- PRODUK PER KATEGORI --}}
                @forelse ($menuPerKategori as $categoryId => $items)

                    <section
                        class="category-section"
                        data-category-section="{{ $categoryId }}"
                    >
                        <div class="section-heading">
                            <h3>
                                {{ $kategori[$categoryId] ?? 'Kategori ' . $categoryId }}
                            </h3>

                            <span class="section-count">
                                {{ $items->count() }} menu
                            </span>
                        </div>

                        <div class="products">

                            @foreach ($items as $item)
                                @php
                                    $punyaVarian = (bool) (
                                        $item['has_variants'] ?? false
                                    );

                                    $pilihanVarian = $item['variants'] ?? [];

                                    $varianTersedia = count(
                                        $pilihanVarian
                                    ) > 0;

                                    $habis = $item['available'] < 1
                                        || (
                                            $punyaVarian
                                            && ! $varianTersedia
                                        );

                                    $hargaTampil = $punyaVarian
                                        && $varianTersedia
                                            ? min(
                                                array_column(
                                                    $pilihanVarian,
                                                    'price'
                                                )
                                            )
                                            : $item['price'];
                                @endphp

                                <article class="product-card">
                                    <div class="product-media">

                                        @if ($item['image_url'])
                                            <img
                                                src="{{ $item['image_url'] }}"
                                                alt="{{ $item['name'] }}"
                                                loading="lazy"
                                            >
                                        @else
                                            <div class="product-placeholder">
                                                🍽️
                                            </div>
                                        @endif

                                        <span
                                            class="availability-badge {{ $habis ? 'empty' : '' }}"
                                        >
                                            @if ($item['available'] < 1)
                                                Habis
                                            @elseif ($punyaVarian && ! $varianTersedia)
                                                Varian Habis
                                            @else
                                                Tersedia
                                            @endif
                                        </span>
                                    </div>

                                    <div class="product-body">
                                        <h4 class="product-title">
                                            {{ $item['name'] }}
                                        </h4>

                                        <p class="product-description">
                                            {{ $item['description'] ?: 'Menu pilihan Angkringan Teras Malam.' }}
                                        </p>

                                        <div class="product-spacer"></div>

                                        <div class="product-stock">
                                            @if ($item['available'] > 0)
                                                Stok tersedia:
                                                {{ $item['available'] }}
                                            @else
                                                Stok sedang habis
                                            @endif
                                        </div>

                                        <div class="product-bottom">
                                            <strong class="product-price">
                                                Rp {{ number_format(
                                                    $hargaTampil,
                                                    0,
                                                    ',',
                                                    '.'
                                                ) }}
                                            </strong>

                                            <button
                                                type="button"
                                                class="add-button"
                                                data-add="{{ $item['id'] }}"
                                                aria-label="{{ $punyaVarian ? 'Pilih varian' : 'Tambah' }} {{ $item['name'] }}"
                                                @disabled($habis)
                                            >
                                                <span>+</span>
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="empty-menu">
                        🍽️ Belum ada menu yang tersedia saat ini.
                    </div>
                @endforelse
            </main>

            {{-- KERANJANG --}}
            <div class="cart-shell" id="cart-shell">

                <button
                    type="button"
                    class="cart-backdrop"
                    id="cart-backdrop"
                    aria-label="Tutup keranjang"
                ></button>

                <aside class="cart" id="cart-panel">

                    <div class="cart-heading">
                        <h2>🛒 Keranjang Kamu</h2>

                        <button
                            type="button"
                            class="close-cart"
                            id="close-cart"
                            aria-label="Tutup keranjang"
                        >
                            ×
                        </button>
                    </div>

                    <p class="cart-subtitle">
                        Pesanan untuk Meja {{ $meja->number }}
                    </p>

                    <div
                        class="cart-items"
                        id="cart-items"
                        aria-live="polite"
                    >
                        <div class="cart-empty">
                            Belum ada menu dipilih.
                        </div>
                    </div>

                    <div
                        class="cart-count-summary"
                        aria-live="polite"
                        aria-atomic="true"
                    >
                        <span>Jumlah Item</span>
                        <strong id="cart-item-count">0 item</strong>
                    </div>

                    <div class="cart-total-box">
                        <span>Total Pembayaran</span>
                        <strong id="cart-total">Rp 0</strong>
                    </div>

                    <form id="checkout-form">

                        <label
                            class="form-label"
                            for="customer-name"
                        >
                            Nama Pelanggan
                            <span class="required">*</span>
                        </label>

                        <input
                            class="form-input"
                            id="customer-name"
                            type="text"
                            minlength="2"
                            maxlength="50"
                            required
                            autocomplete="name"
                            placeholder="Masukkan nama kamu"
                        >

                        <label
                            class="form-label"
                            for="order-notes"
                        >
                            Catatan Pesanan (Opsional)
                        </label>

                        <textarea
                            class="form-input"
                            id="order-notes"
                            maxlength="800"
                            placeholder="Contoh: Tidak terlalu pedas"
                        ></textarea>

                        <div
                            class="checkout-error"
                            id="checkout-error"
                            role="alert"
                        ></div>

                        <button
                            class="checkout-button"
                            id="checkout-button"
                            type="submit"
                            disabled
                        >
                            Lanjut ke Pembayaran QRIS →
                        </button>
                    </form>

                    <p class="cart-note">
                        Harga dan ketersediaan stok akan
                        diperiksa kembali saat checkout.
                    </p>
                </aside>
            </div>
        </div>

        {{-- FOOTER --}}
        <footer class="footer">
            © {{ date('Y') }} Angkringan Teras Malam
            <br>
            Dibuat untuk menemani malam kamu.

            @if ($menggunakanFotoCadangan)
                <br>
                <small>
                    Foto ilustrasi:
                    <a
                        href="https://commons.wikimedia.org/wiki/File:Angkringan_di_Jl._Jayabaya_Jombang_-_Malam_Tahun_Baru_2024.jpg"
                        target="_blank"
                        rel="noopener noreferrer"
                    >Indonesiagood / Wikimedia Commons</a>
                    ·
                    <a
                        href="https://creativecommons.org/licenses/by/4.0/"
                        target="_blank"
                        rel="noopener noreferrer"
                    >CC BY 4.0</a>
                </small>
            @endif
        </footer>
    </div>

    {{-- MODAL PILIH VARIAN --}}
    <dialog
        id="variant-modal"
        class="variant-modal"
        aria-labelledby="variant-product-name"
    >
        <div class="variant-modal-header">
            <div>
                <p
                    id="variant-modal-caption"
                    class="variant-modal-caption"
                >
                    Pilih varian favoritmu
                </p>

                <h2 id="variant-product-name">
                    Pilih Varian
                </h2>
            </div>

            <button
                type="button"
                id="variant-close"
                class="variant-close"
                aria-label="Tutup pilihan varian"
            >
                ×
            </button>
        </div>

        <p
            id="variant-modal-instruction"
            class="variant-modal-instruction"
        >
            Pilih satu varian dan tentukan jumlahnya.
            Kamu bisa memilih varian lain setelah ini.
        </p>

        <div
            id="variant-options"
            class="variant-options"
        ></div>

        <div class="variant-modal-bottom">
            <div class="variant-modal-quantity">
                <span>Jumlah</span>

                <div class="quantity-control">
                    <button
                        type="button"
                        id="variant-quantity-minus"
                        aria-label="Kurangi jumlah"
                    >
                        −
                    </button>

                    <strong id="variant-quantity">1</strong>

                    <button
                        type="button"
                        id="variant-quantity-plus"
                        aria-label="Tambah jumlah"
                    >
                        +
                    </button>
                </div>
            </div>

            <div class="variant-modal-total">
                <span>Subtotal</span>
                <strong id="variant-subtotal">Rp 0</strong>
            </div>

            <p
                id="variant-error"
                class="variant-error"
                role="status"
            ></p>

            <button
                type="button"
                id="variant-confirm"
                class="checkout-button"
                disabled
            >
                + Tambah ke Keranjang
            </button>
        </div>
    </dialog>

    {{-- TOMBOL KERANJANG MOBILE --}}
    <button
        type="button"
        class="mobile-cart-bar"
        id="open-cart"
        aria-label="Buka keranjang"
    >
        <span class="mobile-cart-info">
            <span
                class="mobile-cart-count"
                id="mobile-cart-count"
            >
                0 item dalam keranjang
            </span>

            <strong
                class="mobile-cart-total"
                id="mobile-cart-total"
            >
                Rp 0
            </strong>
        </span>

        <span class="mobile-cart-action">
            Lihat Keranjang →
        </span>
    </button>

    <script>
        /*
         * Produk dan varian berasal dari Laravel.
         */
        const produk = {{ \Illuminate\Support\Js::from(
            $daftarMenu->values()->all()
        ) }};

        const tokenMeja = {{ \Illuminate\Support\Js::from(
            $meja->qr_token
        ) }};

        const urlCheckout = {{ \Illuminate\Support\Js::from(
            route('customer.checkout')
        ) }};

        const csrfToken = document.querySelector(
            'meta[name="csrf-token"]'
        ).content;

        const katalog = new Map(
            produk.map(item => [
                Number(item.id),
                item
            ])
        );

        const storageKey = 'atm-cart:' + tokenMeja;

        const cartItems = document.getElementById(
            'cart-items'
        );

        const cartTotal = document.getElementById(
            'cart-total'
        );

        const cartItemCount = document.getElementById(
            'cart-item-count'
        );

        const mobileCartTotal = document.getElementById(
            'mobile-cart-total'
        );

        const mobileCartCount = document.getElementById(
            'mobile-cart-count'
        );

        const checkoutButton = document.getElementById(
            'checkout-button'
        );

        const errorElement = document.getElementById(
            'checkout-error'
        );

        const cartShell = document.getElementById(
            'cart-shell'
        );

        const modal = document.getElementById(
            'variant-modal'
        );

        const variantOptions = document.getElementById(
            'variant-options'
        );

        const variantQuantity = document.getElementById(
            'variant-quantity'
        );

        const variantProductName = document.getElementById(
            'variant-product-name'
        );

        const variantModalCaption = document.getElementById(
            'variant-modal-caption'
        );

        const variantModalInstruction = document.getElementById(
            'variant-modal-instruction'
        );

        const variantSubtotal = document.getElementById(
            'variant-subtotal'
        );

        const variantConfirm = document.getElementById(
            'variant-confirm'
        );

        const variantError = document.getElementById(
            'variant-error'
        );

        const variantQuantityMinus = document.getElementById(
            'variant-quantity-minus'
        );

        const variantQuantityPlus = document.getElementById(
            'variant-quantity-plus'
        );

        /*
         * Format keranjang:
         * productId:variantId => data item.
         */
        let keranjang = {};
        let sedangCheckout = false;
        let produkModal = null;
        let jumlahModal = 1;

        function rupiah(nilai) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(nilai);
        }

        function kunciItem(
            productId,
            variantId = null
        ) {
            return String(productId)
                + ':'
                + String(variantId ?? 0);
        }

        function varianAktif(item, variantId) {
            if (
                !item
                || variantId === null
                || variantId === undefined
            ) {
                return null;
            }

            return (item.variants || []).find(
                pilihan =>
                    Number(pilihan.id) === Number(variantId)
            ) || null;
        }

        function jumlahProdukDiKeranjang(productId) {
            return Object.values(keranjang)
                .filter(
                    baris =>
                        Number(baris.product_id)
                        === Number(productId)
                )
                .reduce(
                    (total, baris) =>
                        total + Number(baris.quantity),
                    0
                );
        }

        function jumlahBarisKeranjang() {
            return Object.keys(keranjang).length;
        }

        function simpanKeranjang() {
            try {
                localStorage.setItem(
                    storageKey,
                    JSON.stringify(keranjang)
                );
            } catch (error) {
                // Penyimpanan browser opsional.
            }
        }

        function tampilkanError(pesan) {
            errorElement.textContent = pesan;
            errorElement.style.display = 'block';
        }

        function hapusError() {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }

        function bukaKeranjang() {
            if (
                window.matchMedia(
                    '(max-width: 900px)'
                ).matches
            ) {
                cartShell.classList.add('is-open');

                document.body.classList.add(
                    'cart-open'
                );
            } else {
                cartShell.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }

        function tutupKeranjang() {
            cartShell.classList.remove('is-open');

            document.body.classList.remove(
                'cart-open'
            );
        }

        document.getElementById('open-cart')
            .addEventListener(
                'click',
                bukaKeranjang
            );

        document.getElementById('close-cart')
            .addEventListener(
                'click',
                tutupKeranjang
            );

        document.getElementById('cart-backdrop')
            .addEventListener(
                'click',
                tutupKeranjang
            );

        window.addEventListener('resize', () => {
            if (
                !window.matchMedia(
                    '(max-width: 900px)'
                ).matches
            ) {
                tutupKeranjang();
            }
        });

        /*
         * Filter kategori.
         */
        const categoryButtons = document.querySelectorAll(
            '[data-category]'
        );

        const categorySections = document.querySelectorAll(
            '[data-category-section]'
        );

        categoryButtons.forEach(button => {
            button.addEventListener('click', () => {
                const kategoriDipilih =
                    button.dataset.category;

                categoryButtons.forEach(item => {
                    const aktif = item === button;

                    item.classList.toggle(
                        'active',
                        aktif
                    );

                    item.setAttribute(
                        'aria-pressed',
                        String(aktif)
                    );
                });

                categorySections.forEach(section => {
                    const kategoriSection =
                        section.dataset.categorySection;

                    section.hidden =
                        kategoriDipilih !== 'all'
                        && kategoriSection !== kategoriDipilih;
                });
            });
        });

        function pilihanSaatIni() {
            if (!produkModal) {
                return null;
            }

            const dipilih = variantOptions.querySelector(
                'input[name="variant-choice"]:checked'
            );

            return dipilih
                ? varianAktif(
                    produkModal,
                    Number(dipilih.value)
                )
                : null;
        }

        function perbaruiModal() {
            const varian = pilihanSaatIni();

            const sisaStok = produkModal
                ? Math.max(
                    0,
                    Number(produkModal.available)
                    - jumlahProdukDiKeranjang(
                        produkModal.id
                    )
                )
                : 0;

            const kunci = varian && produkModal
                ? kunciItem(
                    produkModal.id,
                    varian.id
                )
                : null;

            const jumlahVarianSaatIni = kunci
                ? Number(keranjang[kunci]?.quantity || 0)
                : 0;

            const batas = Math.max(
                0,
                Math.min(
                    sisaStok,
                    100 - jumlahVarianSaatIni
                )
            );

            jumlahModal = Math.min(
                Math.max(1, jumlahModal),
                Math.max(1, batas)
            );

            variantQuantity.textContent =
                String(jumlahModal);

            variantQuantityMinus.disabled =
                jumlahModal <= 1;

            variantQuantityPlus.disabled =
                jumlahModal >= batas;

            variantConfirm.disabled =
                !varian
                || batas < 1
                || sedangCheckout;

            variantSubtotal.textContent = varian
                ? rupiah(
                    Number(varian.price) * jumlahModal
                )
                : 'Rp 0';

            variantError.textContent = batas < 1
                ? 'Stok produk sudah habis atau batas jumlah varian sudah tercapai.'
                : '';
        }

        /*
         * Deskripsi modal menyesuaikan jenis produk.
         */
        function sesuaikanTeksModalVarian(item) {
            const nama = String(item.name || '')
                .toLowerCase()
                .trim();

            let judul = 'Pilih varian favoritmu';
            let petunjuk =
                'Pilih satu varian dan tentukan jumlahnya. ' +
                'Kamu bisa memilih varian lain setelah ini.';

            if (
                nama.includes('tea jus')
                || nama.includes('nutrisari')
            ) {
                judul = 'Pilih rasa favoritmu';

                petunjuk =
                    'Pilih rasa minuman yang kamu suka, lalu ' +
                    'tentukan jumlahnya. Kamu bisa memilih ' +
                    'rasa lain setelah ini.';

            } else if (nama.startsWith('indomie')) {
                judul = 'Pilih rasa Indomie favoritmu';

                petunjuk =
                    'Pilih rasa Indomie yang kamu suka, lalu ' +
                    'tentukan jumlahnya. Kamu bisa memilih ' +
                    'rasa lain setelah ini.';

            } else if (
                nama.includes('nasi bakar')
                || nama.includes('nasi kucing')
            ) {
                judul = 'Pilih lauk favoritmu';

                petunjuk =
                    'Pilih lauk yang kamu suka, lalu tentukan ' +
                    'jumlahnya. Kamu bisa memilih lauk lain ' +
                    'setelah ini.';

            } else if (nama.includes('sate dumpling')) {
                judul = 'Pilih varian dumpling';

                petunjuk =
                    'Pilih varian Ayam atau Keju, lalu tentukan ' +
                    'jumlahnya. Kamu bisa memilih varian lain ' +
                    'setelah ini.';
            }

            variantModalCaption.textContent = judul;
            variantModalInstruction.textContent = petunjuk;
        }

        function bukaModalVarian(productId) {
            const item = katalog.get(
                Number(productId)
            );

            if (
                !item
                || !item.has_variants
                || !(item.variants || []).length
                || Number(item.available) < 1
            ) {
                return;
            }

            produkModal = item;
            jumlahModal = 1;

            variantProductName.textContent =
                item.name;

            sesuaikanTeksModalVarian(item);

            variantOptions.replaceChildren();

            item.variants.forEach((pilihan, index) => {
                const label = document.createElement(
                    'label'
                );

                label.className = 'variant-choice';

                const input = document.createElement(
                    'input'
                );

                input.type = 'radio';
                input.name = 'variant-choice';
                input.value = String(pilihan.id);
                input.checked = index === 0;

                input.addEventListener(
                    'change',
                    () => {
                        jumlahModal = 1;
                        perbaruiModal();
                    }
                );

                const nama = document.createElement(
                    'span'
                );

                nama.textContent = pilihan.name;

                /*
                 * STEP UI-159.2
                 *
                 * Harga pada setiap baris pilihan varian
                 * tidak ditampilkan.
                 *
                 * Harga tetap digunakan oleh perbaruiModal()
                 * untuk menghitung subtotal.
                 */
                label.append(
                    input,
                    nama
                );

                variantOptions.append(label);
            });

            perbaruiModal();
            modal.showModal();
        }

        function tutupModalVarian() {
            if (modal.open) {
                modal.close();
            }

            produkModal = null;
        }

        document.getElementById('variant-close')
            .addEventListener(
                'click',
                tutupModalVarian
            );

        modal.addEventListener('click', event => {
            if (event.target === modal) {
                tutupModalVarian();
            }
        });

        modal.addEventListener('close', () => {
            produkModal = null;
        });

        variantQuantityMinus.addEventListener(
            'click',
            () => {
                jumlahModal -= 1;
                perbaruiModal();
            }
        );

        variantQuantityPlus.addEventListener(
            'click',
            () => {
                jumlahModal += 1;
                perbaruiModal();
            }
        );

        variantConfirm.addEventListener(
            'click',
            () => {
                const varian = pilihanSaatIni();

                if (!produkModal || !varian) {
                    return;
                }

                const berhasil = ubahJumlah(
                    produkModal.id,
                    varian.id,
                    jumlahModal
                );

                if (berhasil) {
                    tutupModalVarian();
                }
            }
        );

        function ubahJumlah(
            productId,
            variantId,
            perubahan
        ) {
            const item = katalog.get(
                Number(productId)
            );

            if (!item || sedangCheckout) {
                return false;
            }

            if (
                item.has_variants
                && !varianAktif(item, variantId)
            ) {
                return false;
            }

            if (
                !item.has_variants
                && variantId !== null
            ) {
                return false;
            }

            const key = kunciItem(
                productId,
                variantId
            );

            const sebelumnya = Number(
                keranjang[key]?.quantity || 0
            );

            const setelah = Math.max(
                0,
                sebelumnya + perubahan
            );

            const totalTanpaBarisIni =
                jumlahProdukDiKeranjang(productId)
                - sebelumnya;

            const sisa = Math.max(
                0,
                Number(item.available)
                - totalTanpaBarisIni
            );

            if (
                setelah > sisa
                || setelah > 100
            ) {
                const pesan =
                    'Jumlah ' + item.name
                    + ' melebihi stok tersedia.';

                if (modal.open) {
                    variantError.textContent = pesan;
                } else {
                    tampilkanError(pesan);
                }

                return false;
            }

            if (
                setelah > 0
                && sebelumnya === 0
                && jumlahBarisKeranjang() >= 17
            ) {
                const pesan =
                    'Maksimal 17 baris pilihan menu dalam satu pesanan.';

                if (modal.open) {
                    variantError.textContent = pesan;
                } else {
                    tampilkanError(pesan);
                }

                return false;
            }

            if (setelah === 0) {
                delete keranjang[key];
            } else {
                keranjang[key] = {
                    product_id: Number(productId),

                    variant_id: variantId === null
                        ? null
                        : Number(variantId),

                    quantity: setelah
                };
            }

            hapusError();
            simpanKeranjang();
            renderKeranjang();

            return true;
        }

        function hapusProduk(key) {
            if (sedangCheckout) {
                return;
            }

            delete keranjang[key];

            hapusError();
            simpanKeranjang();
            renderKeranjang();
        }

        /*
         * Render keranjang.
         * Total item mengikuti jumlah seluruh porsi.
         */
        function renderKeranjang() {
            cartItems.replaceChildren();

            let total = 0;
            let jumlahProduk = 0;

            Object.entries(keranjang).forEach(
                ([key, baris]) => {
                    const item = katalog.get(
                        Number(baris.product_id)
                    );

                    const jumlah = Number(
                        baris.quantity
                    );

                    if (!item || jumlah < 1) {
                        return;
                    }

                    const pilihan =
                        baris.variant_id === null
                            ? null
                            : varianAktif(
                                item,
                                baris.variant_id
                            );

                    if (
                        item.has_variants
                        && !pilihan
                    ) {
                        return;
                    }

                    const hargaSatuan = pilihan
                        ? Number(pilihan.price)
                        : Number(item.price);

                    const subtotal =
                        hargaSatuan * jumlah;

                    total += subtotal;
                    jumlahProduk += jumlah;

                    const wrapper =
                        document.createElement('div');

                    wrapper.className =
                        'cart-item';

                    const media =
                        document.createElement('div');

                    media.className =
                        'cart-item-media';

                    if (item.image_url) {
                        const image =
                            document.createElement('img');

                        image.src = item.image_url;
                        image.alt = '';

                        media.appendChild(image);
                    } else {
                        media.textContent = '🍽️';
                    }

                    const content =
                        document.createElement('div');

                    content.className =
                        'cart-item-content';

                    const top =
                        document.createElement('div');

                    top.className =
                        'cart-item-top';

                    const nama =
                        document.createElement('div');

                    nama.className =
                        'cart-item-name';

                    nama.textContent = item.name;

                    const hapus =
                        document.createElement('button');

                    hapus.type = 'button';
                    hapus.className = 'remove-item';
                    hapus.textContent = '×';
                    hapus.disabled = sedangCheckout;
                    hapus.dataset.remove = key;

                    hapus.setAttribute(
                        'aria-label',
                        'Hapus ' + item.name
                    );

                    top.append(
                        nama,
                        hapus
                    );

                    content.appendChild(top);

                    if (pilihan) {
                        const labelVarian =
                            document.createElement(
                                'div'
                            );

                        labelVarian.className =
                            'cart-item-variant';

                        labelVarian.textContent =
                            'Varian: ' + pilihan.name;

                        content.appendChild(
                            labelVarian
                        );
                    }

                    const harga =
                        document.createElement('div');

                    harga.className =
                        'cart-item-price';

                    harga.textContent =
                        rupiah(hargaSatuan);

                    content.appendChild(harga);

                    const bottom =
                        document.createElement('div');

                    bottom.className =
                        'cart-item-bottom';

                    const kontrol =
                        document.createElement('div');

                    kontrol.className =
                        'quantity-control';

                    const kurang =
                        document.createElement('button');

                    kurang.type = 'button';
                    kurang.textContent = '−';
                    kurang.disabled = sedangCheckout;
                    kurang.dataset.change = '-1';
                    kurang.dataset.key = key;

                    kurang.setAttribute(
                        'aria-label',
                        'Kurangi ' + item.name
                    );

                    const qty =
                        document.createElement('span');

                    qty.textContent =
                        String(jumlah);

                    const tambah =
                        document.createElement('button');

                    tambah.type = 'button';
                    tambah.textContent = '+';
                    tambah.dataset.change = '1';
                    tambah.dataset.key = key;

                    tambah.disabled =
                        sedangCheckout
                        || jumlah >= 100
                        || jumlahProdukDiKeranjang(
                            item.id
                        ) >= Number(item.available);

                    tambah.setAttribute(
                        'aria-label',
                        'Tambah ' + item.name
                    );

                    kontrol.append(
                        kurang,
                        qty,
                        tambah
                    );

                    const subtotalElement =
                        document.createElement('span');

                    subtotalElement.className =
                        'cart-item-subtotal';

                    subtotalElement.textContent =
                        rupiah(subtotal);

                    bottom.append(
                        kontrol,
                        subtotalElement
                    );

                    content.appendChild(bottom);

                    wrapper.append(
                        media,
                        content
                    );

                    cartItems.appendChild(wrapper);
                }
            );

            if (jumlahProduk === 0) {
                const kosong =
                    document.createElement('div');

                kosong.className =
                    'cart-empty';

                kosong.textContent =
                    '🛒 Keranjang masih kosong. Yuk pilih menu favoritmu!';

                cartItems.appendChild(kosong);
            }

            cartItemCount.textContent =
                jumlahProduk + ' item';

            cartTotal.textContent =
                rupiah(total);

            mobileCartTotal.textContent =
                rupiah(total);

            mobileCartCount.textContent =
                jumlahProduk
                + ' item dalam keranjang';

            checkoutButton.disabled =
                jumlahProduk === 0
                || sedangCheckout;

            checkoutButton.textContent =
                sedangCheckout
                    ? 'Memproses Pesanan...'
                    : 'Lanjut ke Pembayaran QRIS →';
        }

        /*
         * Pulihkan keranjang dari localStorage.
         */
        try {
            const tersimpan = JSON.parse(
                localStorage.getItem(storageKey) || '{}'
            );

            if (
                tersimpan
                && typeof tersimpan === 'object'
                && !Array.isArray(tersimpan)
            ) {
                Object.entries(tersimpan).forEach(
                    ([key, value]) => {
                        const formatLama =
                            typeof value === 'number';

                        const productId = Number(
                            formatLama
                                ? key
                                : value?.product_id
                        );

                        const variantId =
                            formatLama
                            || value?.variant_id == null
                                ? null
                                : Number(value.variant_id);

                        const jumlah = Number(
                            formatLama
                                ? value
                                : value?.quantity
                        );

                        const item = katalog.get(
                            productId
                        );

                        if (
                            !item
                            || !Number.isInteger(jumlah)
                            || jumlah < 1
                        ) {
                            return;
                        }

                        if (
                            item.has_variants
                            && !varianAktif(
                                item,
                                variantId
                            )
                        ) {
                            return;
                        }

                        if (
                            !item.has_variants
                            && variantId !== null
                        ) {
                            return;
                        }

                        const stokSisa = Math.max(
                            0,
                            Number(item.available)
                            - jumlahProdukDiKeranjang(
                                productId
                            )
                        );

                        const jumlahAman = Math.min(
                            jumlah,
                            stokSisa,
                            100
                        );

                        if (
                            jumlahAman < 1
                            || jumlahBarisKeranjang() >= 17
                        ) {
                            return;
                        }

                        const keyBaru = kunciItem(
                            productId,
                            variantId
                        );

                        if (keranjang[keyBaru]) {
                            return;
                        }

                        keranjang[keyBaru] = {
                            product_id: productId,
                            variant_id: variantId,
                            quantity: jumlahAman
                        };
                    }
                );
            }
        } catch (error) {
            keranjang = {};
        }

        simpanKeranjang();

        /*
         * Tombol tambah pada kartu produk.
         * Seluruh tombol menampilkan simbol +.
         */
        document.querySelectorAll('[data-add]')
            .forEach(button => {
                button.addEventListener(
                    'click',
                    () => {
                        const productId = Number(
                            button.dataset.add
                        );

                        const item = katalog.get(
                            productId
                        );

                        if (!item) {
                            return;
                        }

                        if (item.has_variants) {
                            bukaModalVarian(
                                productId
                            );
                        } else {
                            ubahJumlah(
                                productId,
                                null,
                                1
                            );
                        }
                    }
                );
            });

        /*
         * Kontrol keranjang.
         */
        cartItems.addEventListener(
            'click',
            event => {
                const tombolJumlah =
                    event.target.closest(
                        'button[data-change]'
                    );

                if (tombolJumlah) {
                    const baris = keranjang[
                        tombolJumlah.dataset.key
                    ];

                    if (baris) {
                        ubahJumlah(
                            baris.product_id,
                            baris.variant_id,
                            Number(
                                tombolJumlah.dataset.change
                            )
                        );
                    }

                    return;
                }

                const tombolHapus =
                    event.target.closest(
                        'button[data-remove]'
                    );

                if (tombolHapus) {
                    hapusProduk(
                        tombolHapus.dataset.remove
                    );
                }
            }
        );

        /*
         * Checkout satu pesanan, satu QRIS.
         */
        document.getElementById('checkout-form')
            .addEventListener(
                'submit',
                async event => {
                    event.preventDefault();

                    if (sedangCheckout) {
                        return;
                    }

                    hapusError();

                    const nama = document
                        .getElementById('customer-name')
                        .value.trim();

                    const catatan = document
                        .getElementById('order-notes')
                        .value.trim();

                    const items = Object.values(
                        keranjang
                    ).map(baris => ({
                        product_id: Number(
                            baris.product_id
                        ),

                        variant_id:
                            baris.variant_id === null
                                ? null
                                : Number(
                                    baris.variant_id
                                ),

                        quantity: Number(
                            baris.quantity
                        )
                    }));

                    if (
                        nama.length < 2
                        || nama.length > 50
                    ) {
                        tampilkanError(
                            'Nama pelanggan harus 2 sampai 50 karakter.'
                        );

                        return;
                    }

                    if (items.length === 0) {
                        tampilkanError(
                            'Pilih minimal satu menu.'
                        );

                        return;
                    }

                    const notes =
                        'Nama pelanggan: ' + nama
                        + (
                            catatan
                                ? '\nCatatan: ' + catatan
                                : ''
                        );

                    sedangCheckout = true;
                    renderKeranjang();

                    try {
                        const response = await fetch(
                            urlCheckout,
                            {
                                method: 'POST',
                                credentials: 'same-origin',

                                headers: {
                                    'Accept':
                                        'application/json',

                                    'Content-Type':
                                        'application/json',

                                    'X-CSRF-TOKEN':
                                        csrfToken
                                },

                                body: JSON.stringify({
                                    token_meja: tokenMeja,
                                    items: items,
                                    notes: notes
                                })
                            }
                        );

                        const result =
                            await response.json();

                        if (!response.ok) {
                            const pesanValidasi =
                                result.errors
                                    ? Object.values(
                                        result.errors
                                    ).flat()[0]
                                    : null;

                            throw new Error(
                                pesanValidasi
                                || result.message
                                || 'Checkout gagal diproses.'
                            );
                        }

                        if (!result.payment_url) {
                            throw new Error(
                                'URL pembayaran belum tersedia.'
                            );
                        }

                        try {
                            localStorage.removeItem(
                                storageKey
                            );
                        } catch (error) {
                            // Tidak menghalangi pembayaran.
                        }

                        window.location.assign(
                            result.payment_url
                        );

                    } catch (error) {
                        tampilkanError(
                            error.message
                            || 'Checkout belum berhasil. Coba lagi.'
                        );

                        bukaKeranjang();

                    } finally {
                        sedangCheckout = false;
                        renderKeranjang();
                    }
                }
            );

        renderKeranjang();
    </script>
</body>
</html>
