@php
    $formatRupiah = static function ($nominal): string {
        return 'Rp ' . number_format((int) $nominal, 0, ',', '.');
    };

    $waktuPesanan = $pesanan->created_at;

    $waktuPembayaran = $pembayaran->paid_at
        ?? $pesanan->paid_at;

    $jumlahItem = (int) $pesanan->rincian->sum('quantity');

    $namaWifi = 'AngkringanTerasMalam';
    $passwordWifi = 'SakMejoSewuCrita';

    /*
     * Perkiraan tinggi halaman berdasarkan isi pesanan.
     */
    $tinggiHalaman = 206;

    foreach ($pesanan->rincian as $item) {
        $tinggiHalaman += 14;

        $panjangNama = mb_strlen((string) $item->product_name);

        if ($panjangNama > 25) {
            $tinggiHalaman += 5 * ceil(
                ($panjangNama - 25) / 22
            );
        }

        if (filled($item->notes)) {
            $panjangCatatan = mb_strlen((string) $item->notes);

            $tinggiHalaman += 10 + 5 * floor(
                $panjangCatatan / 25
            );
        }
    }

    $tinggiHalaman = min(
        1500,
        max(220, (int) ceil($tinggiHalaman))
    );

    /*
     * Logo lokal untuk DomPDF.
     * Warna cokelat keemasan tetap dipertahankan.
     */
    $pathLogo = public_path(
        'images/logo-gerobak-angkringan-teras-malam.png'
    );

    $logoBase64 = null;

    if (is_file($pathLogo) && is_readable($pathLogo)) {
        $isiLogo = @file_get_contents($pathLogo);

        if ($isiLogo !== false) {
            $logoBase64 = 'data:image/png;base64,'
                . base64_encode($isiLogo);
        }

        if (
            function_exists('imagecreatefrompng')
            && function_exists('imagecreatetruecolor')
            && function_exists('imagecopyresampled')
            && function_exists('imagepng')
        ) {
            $sumber = @imagecreatefrompng($pathLogo);

            if ($sumber !== false) {
                $lebarSumber = imagesx($sumber);
                $tinggiSumber = imagesy($sumber);

                $lebarLogo = 190;

                $tinggiLogo = max(
                    1,
                    (int) round(
                        $tinggiSumber * $lebarLogo / $lebarSumber
                    )
                );

                $hasil = imagecreatetruecolor(
                    $lebarLogo,
                    $tinggiLogo
                );

                if ($hasil !== false) {
                    imagealphablending($hasil, false);
                    imagesavealpha($hasil, true);

                    $transparan = imagecolorallocatealpha(
                        $hasil,
                        0,
                        0,
                        0,
                        127
                    );

                    imagefill(
                        $hasil,
                        0,
                        0,
                        $transparan
                    );

                    imagecopyresampled(
                        $hasil,
                        $sumber,
                        0,
                        0,
                        0,
                        0,
                        $lebarLogo,
                        $tinggiLogo,
                        $lebarSumber,
                        $tinggiSumber
                    );

                    for ($y = 0; $y < $tinggiLogo; $y++) {
                        for ($x = 0; $x < $lebarLogo; $x++) {
                            $warna = imagecolorat(
                                $hasil,
                                $x,
                                $y
                            );

                            $alpha = ($warna >> 24) & 0x7F;

                            if ($alpha >= 127) {
                                continue;
                            }

                            $r = ($warna >> 16) & 0xFF;
                            $g = ($warna >> 8) & 0xFF;
                            $b = $warna & 0xFF;

                            $kecerahan = (
                                0.299 * $r
                                + 0.587 * $g
                                + 0.114 * $b
                            ) / 255;

                            $baruR = (int) round(
                                38 + 107 * $kecerahan
                            );

                            $baruG = (int) round(
                                29 + 91 * $kecerahan
                            );

                            $baruB = (int) round(
                                19 + 43 * $kecerahan
                            );

                            $warnaBaru = imagecolorallocatealpha(
                                $hasil,
                                $baruR,
                                $baruG,
                                $baruB,
                                $alpha
                            );

                            imagesetpixel(
                                $hasil,
                                $x,
                                $y,
                                $warnaBaru
                            );
                        }
                    }

                    ob_start();
                    imagepng($hasil);
                    $logoWarna = ob_get_clean();

                    if (
                        is_string($logoWarna)
                        && $logoWarna !== ''
                    ) {
                        $logoBase64 = 'data:image/png;base64,'
                            . base64_encode($logoWarna);
                    }

                    imagedestroy($hasil);
                }

                imagedestroy($sumber);
            }
        }
    }
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <title>Struk {{ $pesanan->number }}</title>

    <style>
        /*
        |--------------------------------------------------------------------------
        | KERTAS 80 MM
        |--------------------------------------------------------------------------
        */

        @page {
            size: 80mm {{ $tinggiHalaman }}mm;
            margin: 0;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            width: 80mm;
            background: #ffffff;
            color: #292522;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            line-height: 1.5;
        }

        .struk {
            width: 70mm;
            margin: 0 5mm;
            padding: 5mm 0;
        }

        /*
        |--------------------------------------------------------------------------
        | HEADER — DISESUAIKAN DENGAN STRUK REFERENSI
        |--------------------------------------------------------------------------
        |
        | Posisi dihitung relatif terhadap konten 70 mm.
        | Logo dan teks tidak lagi menggunakan tabel,
        | sehingga DomPDF tidak menambah jarak kolom.
        */

        .header {
            position: relative;
            width: 70mm;
            height: 18mm;
            margin: 0 0 6px;
        }

        .logo {
            position: absolute;
            left: 8.9mm;
            top: 0;
            display: block;
            width: 17.7mm;
            height: auto;
        }

        .brand {
            position: absolute;
            left: 29.3mm;
            top: 0.5mm;
            width: 40mm;
            text-align: left;
        }

        .nama-angkringan {
            margin: 0;
            color: #38291f;
            font-size: 14px;
            font-weight: bold;
            line-height: 1.05;
        }

        .tagline {
            display: block;
            margin-top: 4px;
            color: #756d67;
            font-size: 8px;
            line-height: 1.3;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | JUDUL STRUK
        |--------------------------------------------------------------------------
        */

        .judul {
            margin: 9px 0 3px;
            color: #38291f;
            text-align: center;
            font-size: 10px;
            font-weight: bold;
        }

        .subjudul {
            color: #756d67;
            text-align: center;
            font-size: 7px;
        }

        /*
        |--------------------------------------------------------------------------
        | GARIS PEMISAH
        |--------------------------------------------------------------------------
        */

        .garis {
            border: 0;
            border-top: 1px dashed #bcb0a3;
            margin: 11px 0;
            height: 0;
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI PESANAN
        |--------------------------------------------------------------------------
        */

        .label-kecil {
            color: #756d67;
            font-size: 7px;
        }

        .nomor-pesanan {
            margin: 4px 0 10px;
            font-size: 8px;
            font-weight: bold;
            word-wrap: break-word;
            word-break: break-all;
        }

        .info {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .info td {
            padding: 4px 0;
            vertical-align: top;
            border: none;
        }

        .info-label {
            width: 40%;
            color: #756d67;
            font-size: 7px;
            text-align: left;
        }

        .info-value {
            width: 60%;
            font-size: 7px;
            font-weight: bold;
            text-align: right;
            word-wrap: break-word;
            word-break: break-all;
        }

        /*
        |--------------------------------------------------------------------------
        | RINCIAN MENU
        |--------------------------------------------------------------------------
        */

        .judul-bagian {
            margin-bottom: 9px;
            color: #38291f;
            font-size: 9px;
            font-weight: bold;
        }

        .menu {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .menu th {
            padding: 7px 1px;
            background: #f7f1e9;
            color: #38291f;
            font-size: 7px;
            font-weight: bold;
            vertical-align: middle;
        }

        .menu td {
            padding: 8px 1px;
            border-bottom: 1px solid #eee9e3;
            font-size: 7px;
            vertical-align: top;
        }

        .menu-col {
            width: 36%;
            text-align: left;
        }

        .qty-col {
            width: 12%;
            text-align: center;
        }

        .harga-col {
            width: 24%;
            text-align: right;
        }

        .subtotal-col {
            width: 28%;
            text-align: right;
        }

        .nama-menu {
            font-weight: bold;
            word-wrap: break-word;
        }

        .catatan-menu {
            margin-top: 4px;
            color: #756d67;
            font-size: 6px;
            word-wrap: break-word;
        }

        .angka {
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | TOTAL PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        .jumlah-item {
            margin-top: 10px;
            color: #756d67;
            font-size: 7px;
        }

        .total {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
            table-layout: fixed;
            background: #f7f1e9;
        }

        .total td {
            padding: 10px 6px;
            color: #38291f;
            font-weight: bold;
            border: none;
        }

        .total-label {
            width: 40%;
            font-size: 9px;
            text-align: left;
        }

        .total-angka {
            width: 60%;
            font-size: 11px;
            text-align: right;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | STATUS PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        .status {
            color: #286b45;
            font-size: 7px;
            font-weight: bold;
        }

        .referensi-box {
            margin-top: 7px;
        }

        .referensi-value {
            margin-top: 4px;
            font-size: 7px;
            font-weight: bold;
            word-wrap: break-word;
            word-break: break-all;
        }

        /*
        |--------------------------------------------------------------------------
        | WIFI
        |--------------------------------------------------------------------------
        */

        .wifi {
            margin-top: 14px;
            padding: 9px 7px;
            border: 1px solid #e5dcd2;
            background: #fbfaf8;
        }

        .wifi-title {
            margin-bottom: 8px;
            color: #38291f;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
        }

        .wifi .info-label {
            width: 30%;
        }

        .wifi .info-value {
            width: 70%;
        }

        .wifi-tagline {
            margin-top: 9px;
            color: #795642;
            text-align: center;
            font-size: 7px;
            font-style: italic;
        }

        /*
        |--------------------------------------------------------------------------
        | FOOTER
        |--------------------------------------------------------------------------
        */

        .footer {
            margin-top: 15px;
            text-align: center;
        }

        .footer-title {
            color: #38291f;
            font-size: 9px;
            font-weight: bold;
        }

        .footer-text {
            margin-top: 5px;
            color: #756d67;
            font-size: 7px;
            line-height: 1.5;
        }
    </style>
</head>

<body>

    <main class="struk">

        {{-- HEADER --}}
        <header class="header">

            @if ($logoBase64)
                <img
                    class="logo"
                    src="{{ $logoBase64 }}"
                    alt="Logo Angkringan Teras Malam"
                >
            @endif

            <div class="brand">

                <div class="nama-angkringan">
                    Angkringan<br>
                    Teras Malam
                </div>

                <div class="tagline">
                    Hangat · Nikmat · Bersahabat
                </div>

            </div>

        </header>

        <div class="judul">
            STRUK PEMBAYARAN
        </div>

        <div class="subjudul">
            Bukti transaksi pembelian
        </div>

        <hr class="garis">

        {{-- INFORMASI PESANAN --}}
        <section>

            <div class="label-kecil">
                Nomor Pesanan
            </div>

            <div class="nomor-pesanan">
                {{ $pesanan->number }}
            </div>

            <table class="info">

                <tr>
                    <td class="info-label">Customer</td>
                    <td class="info-value">
                        {{ $pesanan->customer_name ?: '-' }}
                    </td>
                </tr>

                <tr>
                    <td class="info-label">Nomor Meja</td>
                    <td class="info-value">
                        {{ $pesanan->meja?->number ?? '-' }}
                    </td>
                </tr>

                <tr>
                    <td class="info-label">Waktu Pesanan</td>
                    <td class="info-value">
                        {{ $waktuPesanan?->format('d/m/Y H:i:s') ?? '-' }}
                    </td>
                </tr>

                <tr>
                    <td class="info-label">Waktu Pembayaran</td>
                    <td class="info-value">
                        {{ $waktuPembayaran?->format('d/m/Y H:i:s') ?? '-' }}
                    </td>
                </tr>

            </table>

        </section>

        <hr class="garis">

        {{-- RINCIAN PESANAN --}}
        <section>

            <div class="judul-bagian">
                Rincian Pesanan
            </div>

            <table class="menu">

                <thead>
                    <tr>
                        <th class="menu-col">Menu</th>
                        <th class="qty-col">Qty</th>
                        <th class="harga-col">Harga</th>
                        <th class="subtotal-col">Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($pesanan->rincian as $item)
                        <tr>

                            <td class="menu-col">

                                <div class="nama-menu">
                                    {{ $item->product_name }}
                                </div>

                                @if (filled($item->notes))
                                    <div class="catatan-menu">
                                        {{ $item->notes }}
                                    </div>
                                @endif

                            </td>

                            <td class="qty-col angka">
                                {{ $item->quantity }}
                            </td>

                            <td class="harga-col angka">
                                {{ $formatRupiah($item->unit_price) }}
                            </td>

                            <td class="subtotal-col angka">
                                {{ $formatRupiah($item->line_total) }}
                            </td>

                        </tr>
                    @endforeach

                </tbody>

            </table>

            <div class="jumlah-item">
                Jumlah: {{ $jumlahItem }} item
            </div>

            <table class="total">
                <tr>
                    <td class="total-label">
                        TOTAL
                    </td>

                    <td class="total-angka">
                        {{ $formatRupiah($pesanan->total_amount) }}
                    </td>
                </tr>
            </table>

        </section>

        <hr class="garis">

        {{-- PEMBAYARAN --}}
        <section>

            <table class="info">
                <tr>
                    <td class="info-label">
                        Metode Pembayaran
                    </td>
                    <td class="info-value">
                        {{ strtoupper((string) $pembayaran->method) }}
                    </td>
                </tr>

                <tr>
                    <td class="info-label">
                        Status
                    </td>
                    <td class="info-value status">
                        PEMBAYARAN BERHASIL
                    </td>
                </tr>
            </table>

            <div class="referensi-box">
                <div class="label-kecil">
                    Referensi
                </div>

                <div class="referensi-value">
                    {{ $pembayaran->reference ?: '-' }}
                </div>
            </div>

        </section>

        {{-- INFORMASI WIFI --}}
        <section class="wifi">

            <div class="wifi-title">
                WIFI GRATIS
            </div>

            <table class="info">
                <tr>
                    <td class="info-label">
                        Nama WiFi
                    </td>
                    <td class="info-value">
                        {{ $namaWifi }}
                    </td>
                </tr>

                <tr>
                    <td class="info-label">
                        Password
                    </td>
                    <td class="info-value">
                        {{ $passwordWifi }}
                    </td>
                </tr>
            </table>

            <div class="wifi-tagline">
                Sak mejo, sewu crita.
            </div>

        </section>

        {{-- FOOTER --}}
        <footer class="footer">

            <div class="footer-title">
                Terima kasih sudah mampir!
            </div>

            <div class="footer-text">
                Sampai jumpa lagi di Angkringan Teras Malam.
            </div>

            <div class="footer-text">
                Simpan struk ini sebagai bukti pembayaran.
            </div>

        </footer>

    </main>

</body>
</html>