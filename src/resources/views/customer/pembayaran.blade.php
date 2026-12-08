
@php
    $nomor = $pesanan->number;
    $jumlahItem = (int) $pesanan->rincian->sum('quantity');
    $modeStatus = ($tampilan ?? 'pembayaran') === 'status';

    $sudahDibayar =
        $pembayaran->status === \App\Models\Pembayaran::BERHASIL
        && $pesanan->sudahDibayar();

    $bolehBuatUlang =
        $pesanan->status === \App\Models\Pesanan::KEDALUWARSA
        && $pembayaran->status === \App\Models\Pembayaran::KEDALUWARSA;

    $pembayaranGagal =
        $pembayaran->status === \App\Models\Pembayaran::GAGAL
        || $pesanan->status === \App\Models\Pesanan::DIBATALKAN;

    $pembayaranFinal =
        $sudahDibayar
        || $bolehBuatUlang
        || $pembayaranGagal;

    $tahapanPesanan = [
        \App\Models\Pesanan::DIBUAT => 'Dibuat',
        \App\Models\Pesanan::DITERIMA => 'Diterima',
        \App\Models\Pesanan::DIPROSES => 'Diproses',
        \App\Models\Pesanan::SELESAI => 'Selesai',
    ];

    $urutanStatus = array_keys($tahapanPesanan);

    $posisiStatus = array_search(
        $pesanan->status,
        $urutanStatus,
        true
    );

    $posisiStatus = $posisiStatus === false
        ? -1
        : $posisiStatus;
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="robots"
        content="noindex, nofollow"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <meta
        name="theme-color"
        content="#38291F"
    >

    <title>
        {{ $modeStatus ? 'Status Pesanan' : 'Pembayaran QRIS' }}
        - Angkringan Teras Malam
    </title>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Pacifico&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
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
            --amber: #E8AA45;
            --text: #29231F;
            --muted: #82776F;
            --border: #EEE7DF;
            --green: #34865B;
            --green-light: #E7F5EB;
            --red: #C74646;
            --red-light: #FFF0EE;
            --shadow: 0 12px 35px rgba(56, 41, 31, .06);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
        }

        button {
            font: inherit;
            cursor: pointer;
        }

        button:disabled {
            opacity: .55;
            cursor: not-allowed;
        }

        [hidden] {
            display: none !important;
        }

        .app-shell {
            width: min(100%, 560px);
            margin: 0 auto;
            padding: 0 16px 35px;
        }

        /*
        |--------------------------------------------------------------------------
        | HEADER DAN BRANDING
        |--------------------------------------------------------------------------
        */

        .site-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 22px 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: var(--espresso);
            overflow: hidden;
        }

        .brand-icon img {
            display: block;
            width: 38px;
            height: 42px;
            object-fit: contain;
        }

        .brand-name {
            display: block;
            color: var(--espresso);
            font-family:
                'Pacifico',
                'Segoe Script',
                cursive;
            font-size: 15px;
            font-weight: 400;
            line-height: 1.45;
            letter-spacing: 0;
            white-space: nowrap;
        }

        .brand-initial {
            font-family:
                'Dancing Script',
                'Segoe Script',
                cursive;
            font-size: 1.2em;
            font-weight: 700;
        }

        .brand-tagline {
            display: block;
            margin-top: 3px;
            font-family:
                'Plus Jakarta Sans',
                system-ui,
                sans-serif;
            font-size: 9px;
            color: var(--muted);
        }

        .secure-label {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #FFFFFF;
            border: 1px solid var(--border);
            border-radius: 100px;
            padding: 8px 11px;
            font-size: 10px;
            font-weight: 800;
            color: var(--espresso);
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | JUDUL HALAMAN
        |--------------------------------------------------------------------------
        */

        .page-intro {
            margin: 5px 0 21px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 10px;
            color: var(--terracotta-dark);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .page-intro h1 {
            margin: 0 0 9px;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -.9px;
            line-height: 1.3;
        }

        .page-intro p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        /*
        |--------------------------------------------------------------------------
        | IDENTITAS PESANAN
        |--------------------------------------------------------------------------
        */

        .order-identity {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 15px;
            padding: 18px;
            background: #F6E9D8;
            border: 1px solid #F0DFC9;
            border-radius: 17px;
            margin-bottom: 15px;
        }

        .identity-label {
            display: block;
            margin-bottom: 7px;
            color: #866E5D;
            font-size: 10px;
            font-weight: 700;
        }

        .identity-value {
            display: block;
            color: var(--espresso);
            font-size: 13px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .identity-table {
            text-align: right;
            min-width: 64px;
        }

        .payment-state {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 18px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 100px;
            padding: 9px 13px;
            background: #FFF0D6;
            color: #96601A;
            font-size: 11px;
            font-weight: 800;
        }

        .badge.success {
            background: var(--green-light);
            color: #216C41;
        }

        .badge.error {
            background: var(--red-light);
            color: var(--red);
        }

        .payment-state-caption {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.5;
        }

        /*
        |--------------------------------------------------------------------------
        | KARTU UMUM
        |--------------------------------------------------------------------------
        */

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 19px;
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 16px;
        }

        .card-heading {
            margin: 0 0 15px;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: -.35px;
        }

        .card-description {
            margin: -8px 0 17px;
            font-size: 11px;
            line-height: 1.7;
            color: var(--muted);
        }

        /*
        |--------------------------------------------------------------------------
        | KARTU QRIS
        |--------------------------------------------------------------------------
        */

        .qris-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }

        .qris-brand {
            font-size: 17px;
            font-weight: 800;
            color: var(--espresso);
            letter-spacing: -.5px;
        }

        .qris-provider {
            font-size: 10px;
            color: var(--muted);
            font-weight: 700;
            text-align: right;
        }

        .amount {
            text-align: center;
            padding: 19px 0 14px;
        }

        .amount-label {
            display: block;
            color: var(--muted);
            font-size: 11px;
            margin-bottom: 7px;
        }

        .amount strong {
            display: block;
            font-size: 29px;
            font-weight: 800;
            letter-spacing: -1px;
            color: var(--espresso);
        }

        .qr-area {
            text-align: center;
            margin: 0 auto;
        }

        .qr-frame {
            width: min(100%, 282px);
            margin: 0 auto;
            padding: 15px;
            background: #FFFFFF;
            border: 1px solid var(--border);
            border-radius: 16px;
        }

        .qr-frame img {
            display: block;
            width: 100%;
            height: auto;
            margin: 0 auto;
            object-fit: contain;
        }

        .qr-caption {
            margin: 14px auto 0;
            max-width: 290px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.8;
        }

        .qr-unavailable {
            background: #FFF5E7;
            color: #885924;
            padding: 17px;
            border-radius: 12px;
            font-size: 12px;
            line-height: 1.7;
        }

        /*
        |--------------------------------------------------------------------------
        | COUNTDOWN
        |--------------------------------------------------------------------------
        */

        .timer-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 19px;
            padding: 15px;
            border-radius: 14px;
            background: #FFF0ED;
            border: 1px solid #F9E0D9;
        }

        .timer-title {
            display: block;
            margin-bottom: 5px;
            font-size: 11px;
            font-weight: 800;
            color: #965038;
        }

        .timer-caption {
            font-size: 10px;
            color: #A16E5C;
        }

        .timer {
            font-size: 26px;
            font-weight: 800;
            color: #B8432E;
            font-variant-numeric: tabular-nums;
            letter-spacing: -.6px;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | INSTRUKSI
        |--------------------------------------------------------------------------
        */

        .instruction-list {
            list-style: none;
            counter-reset: step;
            margin: 0;
            padding: 0;
        }

        .instruction-list li {
            counter-increment: step;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 10px 0;
            font-size: 12px;
            color: #655B54;
            line-height: 1.7;
        }

        .instruction-list li::before {
            content: counter(step);
            flex: 0 0 27px;
            height: 27px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #F7EADD;
            color: var(--espresso);
            font-size: 11px;
            font-weight: 800;
        }

        /*
        |--------------------------------------------------------------------------
        | TIMELINE STATUS PESANAN
        |--------------------------------------------------------------------------
        */

        .timeline {
            margin-top: 6px;
        }

        .timeline-step {
            display: flex;
            align-items: stretch;
            gap: 13px;
            min-height: 75px;
            color: #9A928B;
        }

        .timeline-marker {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 32px;
            flex-shrink: 0;
        }

        .timeline-circle {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #ECE8E4;
            color: #98918B;
            font-size: 12px;
            font-weight: 800;
        }

        .timeline-line {
            width: 2px;
            flex: 1;
            margin: 5px 0;
            background: #EAE5DF;
        }

        .timeline-step:last-child .timeline-line {
            visibility: hidden;
        }

        .timeline-content {
            padding: 5px 0 19px;
            flex: 1;
        }

        .timeline-title {
            display: block;
            font-size: 13px;
            font-weight: 800;
        }

        .timeline-caption {
            display: block;
            margin-top: 5px;
            font-size: 11px;
            line-height: 1.6;
            color: var(--muted);
        }

        .timeline-step.active .timeline-circle {
            background: var(--green);
            color: #FFFFFF;
        }

        .timeline-step.active .timeline-title {
            color: var(--espresso);
        }

        .timeline-step.active .timeline-line {
            background: var(--green);
        }

        .timeline-step.current .timeline-circle {
            background: var(--terracotta);
            color: #FFFFFF;
        }

        .timeline-step.current .timeline-title {
            color: var(--terracotta-dark);
        }

        /*
        |--------------------------------------------------------------------------
        | DETAIL PESANAN
        |--------------------------------------------------------------------------
        */

        .detail-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
            font-size: 12px;
        }

        .detail-row:last-child {
            border-bottom: 0;
        }

        .detail-row span:first-child {
            color: var(--muted);
            flex-shrink: 0;
        }

        .detail-row span:last-child {
            text-align: right;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .section-divider {
            height: 1px;
            background: var(--border);
            margin: 20px 0;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid var(--border);
        }

        .order-item:last-child {
            border-bottom: 0;
        }

        .order-item-name {
            font-size: 12px;
            font-weight: 800;
            line-height: 1.5;
        }

        .order-item-meta {
            margin-top: 6px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.6;
        }

        .order-item-price {
            font-size: 12px;
            font-weight: 800;
            color: var(--espresso);
            white-space: nowrap;
        }

        /*
         * Ringkasan jumlah item dan total pembayaran.
         * Keduanya berada dalam satu kotak krem.
         */

        .total-row {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
            margin-top: 17px;
            padding: 16px;
            background: #F9EFE3;
            border-radius: 12px;
        }

        .total-row-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .total-row-line + .total-row-line {
            padding-top: 12px;
            border-top: 1px solid #EADFCF;
        }

        .total-row span {
            font-size: 12px;
            font-weight: 800;
        }

        .total-row strong {
            font-size: 18px;
            font-weight: 800;
            color: var(--espresso);
        }

        .total-row-line.item-count strong {
            font-size: 12px;
        }

        .customer-notes {
            margin-top: 15px;
            padding: 13px;
            background: #FAF8F4;
            border-radius: 12px;
            color: #655B54;
            font-size: 12px;
            line-height: 1.7;
            white-space: pre-line;
        }

        /*
        |--------------------------------------------------------------------------
        | PESAN DAN TOMBOL AKSI
        |--------------------------------------------------------------------------
        */

        .message {
            padding: 15px;
            margin-bottom: 16px;
            background: #F4EDE5;
            color: var(--espresso);
            border: 1px solid #EADFD2;
            border-radius: 14px;
            font-size: 12px;
            line-height: 1.8;
            text-align: center;
        }

        .actions {
            margin-top: 18px;
        }

        .action-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 47px;
            padding: 13px;
            border: 0;
            border-radius: 12px;
            background: var(--terracotta);
            color: #FFFFFF;
            text-decoration: none;
            text-align: center;
            font-size: 12px;
            font-weight: 800;
            margin-top: 11px;
        }

        .action-button:hover {
            background: var(--terracotta-dark);
        }

        .action-button.secondary {
            background: #FFFFFF;
            color: var(--espresso);
            border: 1px solid #DDD0C3;
        }

        .action-button.secondary:hover {
            background: #F9F3ED;
        }

        .action-button.retry {
            background: var(--green);
        }

        .action-button.retry:hover {
            background: #27724B;
        }

        .page-footer {
            text-align: center;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.8;
            margin: 24px auto 0;
            max-width: 350px;
        }

        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE
        |--------------------------------------------------------------------------
        */

        @media (max-width: 420px) {
            .app-shell {
                padding-left: 14px;
                padding-right: 14px;
            }

            .site-header {
                padding: 17px 0;
            }

            .brand-icon {
                width: 42px;
                height: 42px;
            }

            .brand-icon img {
                width: 34px;
                height: 38px;
            }

            .brand-name {
                font-size: 13px;
            }

            .brand-tagline {
                font-size: 9px;
            }

            .secure-label {
                font-size: 9px;
                padding: 8px 9px;
            }

            .page-intro h1 {
                font-size: 24px;
            }

            .card {
                padding: 17px;
                border-radius: 17px;
            }

            .amount strong {
                font-size: 27px;
            }
        }

        @media (max-width: 340px) {
            .secure-label {
                display: none;
            }

            .order-identity {
                grid-template-columns: 1fr;
            }

            .identity-table {
                text-align: left;
            }
        }
    </style>
</head>

<body
    data-status-url="{{ route('customer.pembayaran.status', ['nomor' => $nomor]) }}"
    data-check-url="{{ route('customer.pembayaran.cek-ulang', ['nomor' => $nomor]) }}"
    data-retry-url="{{ url('/pembayaran/' . $nomor . '/buat-ulang') }}"
    data-payment-url="{{ route('customer.pembayaran', ['nomor' => $nomor]) }}"
    data-order-url="{{ route('customer.pesanan.status', ['nomor' => $nomor]) }}"
    data-mode="{{ $modeStatus ? 'status' : 'pembayaran' }}"
    data-expires-at="{{ $pembayaran->expires_at?->toIso8601String() }}"
>
    <div class="app-shell">

        {{-- Branding --}}
        <header class="site-header">
            <div class="brand">
                <div class="brand-icon">
                    <img
                        src="{{ asset('images/logo-gerobak-angkringan-teras-malam.png') }}"
                        alt="Logo Angkringan Teras Malam"
                        width="38"
                        height="42"
                    >
                </div>

                <div>
                    <span class="brand-name">
                        <span class="brand-initial">A</span>ngkringan
                        <br>
                        Teras Malam
                    </span>

                    <span class="brand-tagline">
                        Hangat · Nikmat · Bersahabat
                    </span>
                </div>
            </div>

            <div class="secure-label">
                {{ $modeStatus ? '📋 Status Pesanan' : '🔒 QRIS Midtrans' }}
            </div>
        </header>

        <main>

            {{-- Judul --}}
            <div class="page-intro">
                <span class="eyebrow">
                    {{ $modeStatus ? '✦ INFORMASI PESANAN' : '✦ PEMBAYARAN DIGITAL' }}
                </span>

                <h1>
                    {{ $modeStatus ? 'Status Pesanan' : 'Pembayaran QRIS' }}
                </h1>

                <p>
                    @if ($modeStatus)
                        Pantau perkembangan pesananmu
                        sampai selesai disiapkan.
                    @else
                        Selesaikan pembayaranmu dengan
                        scan QRIS di bawah ini.
                    @endif
                </p>
            </div>

            {{-- Identitas pesanan --}}
            <section class="order-identity">
                <div>
                    <span class="identity-label">
                        Nomor Pesanan
                    </span>

                    <strong class="identity-value">
                        {{ $nomor }}
                    </strong>
                </div>

                <div class="identity-table">
                    <span class="identity-label">
                        Nomor Meja
                    </span>

                    <strong class="identity-value">
                        Meja {{ $pesanan->meja?->number ?? '-' }}
                    </strong>
                </div>
            </section>

            {{-- Status pembayaran --}}
            <div class="payment-state">
                <span
                    id="payment-badge"
                    class="badge {{ $sudahDibayar ? 'success' : ($bolehBuatUlang || $pembayaranGagal ? 'error' : '') }}"
                >
                    {{ \App\Models\Pembayaran::labelStatus(
                        (string) $pembayaran->status
                    ) }}
                </span>

                <span class="payment-state-caption">
                    Status pembayaran pesanan
                </span>
            </div>

            {{-- Khusus halaman pembayaran QRIS --}}
            @if (! $modeStatus)
                <div
                    id="payment-area"
                    @if ($pembayaranFinal) hidden @endif
                >
                    <section class="card">
                        <div class="qris-head">
                            <span class="qris-brand">
                                QRIS
                            </span>

                            <span class="qris-provider">
                                Pembayaran via<br>Midtrans
                            </span>
                        </div>

                        <div class="amount">
                            <span class="amount-label">
                                Total yang Harus Dibayar
                            </span>

                            <strong>
                                Rp {{ number_format(
                                    (int) $pesanan->total_amount,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </strong>
                        </div>

                        <div class="qr-area">
                            @if ($pembayaran->qr_image_url)
                                <div class="qr-frame">
                                    <img
                                        id="qr-image"
                                        src="{{ $pembayaran->qr_image_url }}"
                                        alt="Kode QRIS pembayaran Midtrans"
                                        referrerpolicy="no-referrer"
                                    >
                                </div>

                                <p class="qr-caption">
                                    Scan QRIS menggunakan aplikasi
                                    pembayaran yang mendukung QRIS.
                                </p>
                            @else
                                <div class="qr-unavailable">
                                    QRIS belum tersedia.
                                    Gunakan tombol Cek Ulang Pembayaran
                                    atau hubungi kasir.
                                </div>
                            @endif
                        </div>

                        <div class="timer-box">
                            <div>
                                <span class="timer-title">
                                    ⏱ Sisa Waktu Pembayaran
                                </span>

                                <span class="timer-caption">
                                    Selesaikan sebelum waktu habis
                                </span>
                            </div>

                            <strong
                                id="timer"
                                class="timer"
                            >
                                --:--
                            </strong>
                        </div>
                    </section>

                    {{-- Petunjuk pembayaran --}}
                    <section class="card">
                        <h2 class="card-heading">
                            Cara Membayar
                        </h2>

                        <p class="card-description">
                            Ikuti langkah berikut untuk
                            menyelesaikan pembayaran.
                        </p>

                        <ol class="instruction-list">
                            <li>
                                Buka aplikasi pembayaran
                                yang mendukung QRIS.
                            </li>

                            <li>
                                Pilih menu Scan QRIS
                                pada aplikasi.
                            </li>

                            <li>
                                Scan kode QRIS yang
                                ditampilkan di atas.
                            </li>

                            <li>
                                Pastikan nominal pembayaran
                                sudah sesuai.
                            </li>

                            <li>
                                Selesaikan pembayaran
                                melalui aplikasi.
                            </li>

                            <li>
                                Tunggu konfirmasi pembayaran
                                dari Midtrans.
                            </li>
                        </ol>
                    </section>
                </div>
            @endif

            {{-- Khusus halaman status pesanan --}}
            @if ($modeStatus)
                <section class="card">
                    <h2 class="card-heading">
                        Perjalanan Pesanan
                    </h2>

                    <p class="card-description">
                        Perkembangan pesanan akan diperbarui
                        berdasarkan status dari sistem.
                    </p>

                    <div
                        class="timeline"
                        id="order-timeline"
                    >
                        @foreach ($tahapanPesanan as $status => $label)
                            <div
                                class="timeline-step
                                    {{ $loop->index <= $posisiStatus ? 'active' : '' }}
                                    {{ $loop->index === $posisiStatus ? 'current' : '' }}"
                                data-order-step="{{ $status }}"
                            >
                                <div class="timeline-marker">
                                    <div class="timeline-circle">
                                        {{ $loop->index < $posisiStatus
                                            ? '✓'
                                            : $loop->iteration
                                        }}
                                    </div>

                                    <div class="timeline-line"></div>
                                </div>

                                <div class="timeline-content">
                                    <span class="timeline-title">
                                        {{ $label }}
                                    </span>

                                    <span class="timeline-caption">
                                        @switch($status)
                                            @case(\App\Models\Pesanan::DIBUAT)
                                                Pesanan berhasil dibuat.
                                                @break

                                            @case(\App\Models\Pesanan::DITERIMA)
                                                Pesanan diterima kasir.
                                                @break

                                            @case(\App\Models\Pesanan::DIPROSES)
                                                Pesanan sedang disiapkan.
                                                @break

                                            @case(\App\Models\Pesanan::SELESAI)
                                                Pesanan telah selesai disiapkan.
                                                @break
                                        @endswitch
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Rincian pesanan --}}
            <section class="card">
                <h2 class="card-heading">
                    Rincian Pesanan
                </h2>

                <div class="detail-row">
                    <span>Nama Pelanggan</span>

                    <span>
                        {{ $pesanan->customer_name ?? '-' }}
                    </span>
                </div>

                <div class="detail-row">
                    <span>Nomor Meja</span>

                    <span>
                        Meja {{ $pesanan->meja?->number ?? '-' }}
                    </span>
                </div>

                <div class="detail-row">
                    <span>Status Pesanan</span>

                    <span id="order-status">
                        {{ \App\Models\Pesanan::labelStatus(
                            (string) $pesanan->status
                        ) }}
                    </span>
                </div>

                <div class="section-divider"></div>

                <h2 class="card-heading">
                    Menu yang Dipesan
                </h2>

                @foreach ($pesanan->rincian as $item)
                    <div class="order-item">
                        <div>
                            <div class="order-item-name">
                                {{ $item->product_name }}
                            </div>

                            <div class="order-item-meta">
                                {{ $item->quantity }} ×
                                Rp {{ number_format(
                                    (int) $item->unit_price,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </div>

                            @if ($item->notes)
                                <div class="order-item-meta">
                                    Catatan: {{ $item->notes }}
                                </div>
                            @endif
                        </div>

                        <strong class="order-item-price">
                            Rp {{ number_format(
                                (int) $item->line_total,
                                0,
                                ',',
                                '.'
                            ) }}
                        </strong>
                    </div>
                @endforeach

                {{-- Jumlah item dan total dalam satu ringkasan --}}
                <div class="total-row">
                    <div class="total-row-line item-count">
                        <span>Jumlah Item</span>
                        <strong>{{ $jumlahItem }} Item</strong>
                    </div>

                    <div class="total-row-line">
                        <span>Total Pembayaran</span>

                        <strong>
                            Rp {{ number_format(
                                (int) $pesanan->total_amount,
                                0,
                                ',',
                                '.'
                            ) }}
                        </strong>
                    </div>
                </div>

                @if ($pesanan->notes)
                    <div class="customer-notes">
                        <strong>Catatan Pesanan</strong>

                        {{ $pesanan->notes }}
                    </div>
                @endif
            </section>

            {{-- Informasi status yang diperbarui JavaScript --}}
            <div
                id="message"
                class="message"
                role="status"
                aria-live="polite"
            >
                @if ($sudahDibayar)
                    Pembayaran berhasil diverifikasi Midtrans.
                    Pesananmu sedang ditangani oleh angkringan.
                @elseif ($bolehBuatUlang)
                    QRIS sebelumnya sudah kedaluwarsa.
                    Kamu bisa membuat QRIS baru tanpa
                    mengisi ulang keranjang.
                @elseif ($pembayaranGagal)
                    Pembayaran tidak berhasil.
                    Silakan hubungi kasir untuk bantuan.
                @else
                    Menunggu konfirmasi pembayaran
                    dari Midtrans.
                @endif
            </div>

            {{-- Tombol aksi --}}
            <div class="actions">
                <button
                    type="button"
                    id="check-button"
                    class="action-button"
                    @if ($sudahDibayar) hidden @endif
                >
                    ↻ Cek Ulang Pembayaran
                </button>

                <button
                    type="button"
                    id="retry-button"
                    class="action-button retry"
                    @if (! $bolehBuatUlang) hidden @endif
                >
                    Buat QRIS Baru
                </button>

                @if ($modeStatus)
                    <a
                        class="action-button secondary"
                        href="{{ route(
                            'customer.pembayaran',
                            ['nomor' => $nomor]
                        ) }}"
                    >
                        Kembali ke Halaman Pembayaran
                    </a>
                @endif
            </div>

            <footer class="page-footer">
                Simpan nomor pesananmu untuk
                memeriksa status kembali.

                <div style="margin-top: 12px;">
                    © {{ date('Y') }} Angkringan Teras Malam
                </div>
            </footer>
        </main>
    </div>

    <script>
        /*
         * Konfigurasi endpoint dari Laravel.
         * Menggunakan route yang sama dengan kode sebelumnya.
         */

        const body = document.body;

        const statusUrl = body.dataset.statusUrl;
        const checkUrl = body.dataset.checkUrl;
        const retryUrl = body.dataset.retryUrl;
        const paymentUrl = body.dataset.paymentUrl;
        const orderUrl = body.dataset.orderUrl;
        const mode = body.dataset.mode;

        const expiry = body.dataset.expiresAt
            ? new Date(body.dataset.expiresAt).getTime()
            : null;

        const csrf = document.querySelector(
            'meta[name="csrf-token"]'
        ).content;

        const badge = document.getElementById(
            'payment-badge'
        );

        const orderStatus = document.getElementById(
            'order-status'
        );

        const message = document.getElementById(
            'message'
        );

        const checkButton = document.getElementById(
            'check-button'
        );

        const retryButton = document.getElementById(
            'retry-button'
        );

        const paymentArea = document.getElementById(
            'payment-area'
        );

        const timer = document.getElementById('timer');
        const qrImage = document.getElementById('qr-image');

        let busy = false;
        let sudahBerhasil = @json($sudahDibayar);
        let statusFinal = @json($pembayaranFinal);
        let bolehBuatUlang = @json($bolehBuatUlang);

        /*
         * Menampilkan pesan status.
         */

        function tampilkanPesan(teks) {
            message.textContent = teks;
        }

        /*
         * Memperbarui timeline status pesanan.
         */

        function perbaruiTimeline(status) {
            const urutan = [
                'dibuat',
                'diterima',
                'diproses',
                'selesai'
            ];

            const posisi = urutan.indexOf(status);

            document.querySelectorAll(
                '[data-order-step]'
            ).forEach(element => {
                const index = urutan.indexOf(
                    element.dataset.orderStep
                );

                const sudahDilalui =
                    posisi >= 0 && index <= posisi;

                const sedangAktif =
                    posisi >= 0 && index === posisi;

                element.classList.toggle(
                    'active',
                    sudahDilalui
                );

                element.classList.toggle(
                    'current',
                    sedangAktif
                );

                const circle = element.querySelector(
                    '.timeline-circle'
                );

                if (circle) {
                    circle.textContent =
                        posisi >= 0 && index < posisi
                            ? '✓'
                            : String(index + 1);
                }
            });
        }

        /*
         * Countdown menggunakan expires_at
         * dari database.
         *
         * Timer habis bukan bukti pembayaran
         * benar-benar kedaluwarsa di Midtrans.
         */

        function hitungWaktu() {
            if (
                !timer
                || !expiry
                || sudahBerhasil
                || statusFinal
            ) {
                return;
            }

            const sisa = Math.max(
                0,
                Math.ceil((expiry - Date.now()) / 1000)
            );

            const menit = Math.floor(sisa / 60);
            const detik = sisa % 60;

            timer.textContent =
                String(menit).padStart(2, '0') +
                ':' +
                String(detik).padStart(2, '0');

            if (sisa === 0) {
                /*
                 * Jangan memperlihatkan QRIS yang
                 * waktu tampilnya telah habis.
                 */

                if (qrImage) {
                    qrImage.hidden = true;
                }

                tampilkanPesan(
                    'Waktu QRIS pada layar sudah habis. ' +
                    'Klik Cek Ulang Pembayaran untuk ' +
                    'memastikan status dari Midtrans.'
                );
            }
        }

        /*
         * Menerapkan status pembayaran
         * berdasarkan respons backend.
         */

        function tampilkanStatus(data) {
            badge.textContent = data.label_pembayaran;
            orderStatus.textContent = data.label_pesanan;

            perbaruiTimeline(data.status_pesanan);

            /*
             * Pembayaran berhasil.
             */

            if (data.berhasil) {
                sudahBerhasil = true;
                statusFinal = true;
                bolehBuatUlang = false;

                badge.className = 'badge success';

                checkButton.hidden = true;
                retryButton.hidden = true;

                if (paymentArea) {
                    paymentArea.hidden = true;
                }

                tampilkanPesan(
                    'Pembayaran berhasil diverifikasi. ' +
                    'Pesanan sudah masuk ke antrean Admin.'
                );

                if (mode === 'pembayaran') {
                    window.location.replace(orderUrl);
                }

                return;
            }

            /*
             * QRIS telah dikonfirmasi kedaluwarsa.
             */

            const benarBenarExpired =
                data.status_pembayaran === 'kedaluwarsa'
                && data.status_pesanan === 'kedaluwarsa';

            if (benarBenarExpired) {
                statusFinal = true;
                bolehBuatUlang = true;

                badge.className = 'badge error';

                retryButton.hidden = false;
                checkButton.hidden = false;

                if (paymentArea) {
                    paymentArea.hidden = true;
                }

                tampilkanPesan(
                    'QRIS sebelumnya sudah dikonfirmasi ' +
                    'kedaluwarsa. Klik Buat QRIS Baru ' +
                    'untuk melanjutkan pesanan yang sama.'
                );

                return;
            }

            /*
             * Pembayaran gagal atau dibatalkan.
             */

            if (data.gagal) {
                statusFinal = true;
                bolehBuatUlang = false;

                badge.className = 'badge error';

                retryButton.hidden = true;

                if (paymentArea) {
                    paymentArea.hidden = true;
                }

                tampilkanPesan(
                    'Pembayaran tidak berhasil. ' +
                    'Silakan hubungi kasir untuk bantuan.'
                );

                return;
            }

            /*
             * Pembayaran masih menunggu.
             */

            statusFinal = false;
            bolehBuatUlang = false;

            badge.className = 'badge';

            retryButton.hidden = true;

            if (paymentArea) {
                paymentArea.hidden = false;
            }

            if (!expiry || Date.now() < expiry) {
                tampilkanPesan(
                    'Menunggu konfirmasi pembayaran Midtrans.'
                );
            } else {
                tampilkanPesan(
                    'Waktu QRIS sudah habis. Klik Cek Ulang ' +
                    'agar status diperiksa langsung ke Midtrans.'
                );
            }
        }

        /*
         * Membaca respons JSON dari backend.
         */

        async function bacaJson(response) {
            const data = await response.json().catch(
                () => ({})
            );

            if (!response.ok) {
                const kesalahanValidasi = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : null;

                throw new Error(
                    kesalahanValidasi
                    || data.message
                    || 'Permintaan belum berhasil.'
                );
            }

            return data;
        }

        /*
         * Memeriksa pembayaran:
         *
         * false = membaca status database.
         * true  = meminta pengecekan langsung Midtrans.
         */

        async function periksaPembayaran(
            cekLangsungMidtrans = false
        ) {
            if (busy) {
                return;
            }

            busy = true;

            checkButton.disabled = true;
            retryButton.disabled = true;

            try {
                const response = await fetch(
                    cekLangsungMidtrans
                        ? checkUrl
                        : statusUrl,
                    {
                        method: cekLangsungMidtrans
                            ? 'POST'
                            : 'GET',

                        credentials: 'same-origin',
                        cache: 'no-store',

                        headers: {
                            'Accept': 'application/json',

                            ...(cekLangsungMidtrans
                                ? {
                                    'X-CSRF-TOKEN': csrf
                                }
                                : {}
                            ),
                        },
                    }
                );

                const data = await bacaJson(response);

                tampilkanStatus(data);

            } catch (error) {
                tampilkanPesan(
                    error.message
                    || 'Koneksi terganggu. Coba lagi.'
                );

            } finally {
                busy = false;

                checkButton.disabled = false;
                retryButton.disabled = false;
            }
        }

        /*
         * Membuat QRIS baru pada pesanan
         * yang sama setelah kedaluwarsa.
         */

        async function buatQrisBaru() {
            if (
                busy
                || sudahBerhasil
                || !bolehBuatUlang
            ) {
                return;
            }

            busy = true;

            retryButton.disabled = true;
            checkButton.disabled = true;

            tampilkanPesan(
                'Sedang meminta QRIS baru ke Midtrans...'
            );

            try {
                const response = await fetch(
                    retryUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        cache: 'no-store',

                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'Content-Type': 'application/json',
                        },

                        body: JSON.stringify({}),
                    }
                );

                const data = await bacaJson(response);

                if (!data.payment_url) {
                    throw new Error(
                        'QRIS baru belum dapat ditampilkan.'
                    );
                }

                /*
                 * Tetap menggunakan pesanan yang sama.
                 * Referensi pembayaran baru dibuat
                 * oleh backend.
                 */

                window.location.assign(
                    data.payment_url
                );

            } catch (error) {
                tampilkanPesan(
                    error.message
                    || 'Gagal membuat QRIS baru.'
                );

            } finally {
                busy = false;

                retryButton.disabled = false;
                checkButton.disabled = false;
            }
        }

        /*
         * Event tombol cek status.
         */

        checkButton.addEventListener(
            'click',
            () => periksaPembayaran(true)
        );

        /*
         * Event tombol buat QRIS baru.
         */

        retryButton.addEventListener(
            'click',
            buatQrisBaru
        );

        /*
         * Inisialisasi saat halaman dibuka.
         */

        hitungWaktu();

        /*
         * Baca status database saat halaman dibuka.
         */

        periksaPembayaran(false);

        /*
         * Hitung mundur setiap detik.
         */

        setInterval(
            hitungWaktu,
            1000
        );

        /*
         * Perbarui countdown saat Customer
         * kembali ke tab browser.
         */

        document.addEventListener(
            'visibilitychange',
            () => {
                if (!document.hidden) {
                    hitungWaktu();
                }
            }
        );

        /*
         * Polling database setiap 5 detik.
         * Tidak langsung memanggil API Midtrans.
         */

        setInterval(
            () => periksaPembayaran(false),
            5000
        );
    </script>

</body>
</html>
