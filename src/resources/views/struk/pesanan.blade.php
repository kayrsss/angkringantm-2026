@php
    $formatRupiah = static function ($nominal): string {
        return 'Rp ' . number_format((int) $nominal, 0, ',', '.');
    };

    $waktuPesanan = $pesanan->created_at;

    $waktuPembayaran = $pembayaran->paid_at
        ?? $pesanan->paid_at;

    $jumlahItem = (int) $pesanan->rincian->sum('quantity');

    $strukCustomer = request()->routeIs('customer.struk.pesanan');

    $namaWifi = 'AngkringanTerasMalam';
    $passwordWifi = 'SakMejoSewuCrita';
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="robots" content="noindex, nofollow">

    <title>
        Struk {{ $pesanan->number }} | Angkringan Teras Malam
    </title>

    <style>
        :root {
            --cokelat: #38291f;
            --cokelat-muda: #795642;
            --krem: #f7f1e9;
            --latar: #f2f1ee;
            --garis: #e5dcd2;
            --teks: #292522;
            --abu: #756d67;
            --hijau: #286b45;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 28px 12px;
            background: var(--latar);
            color: var(--teks);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .struk {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 6mm 5mm;
            background: white;
            border: 1px solid #ebe5de;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .05);
        }

        /*
        |--------------------------------------------------------------------------
        | Header dan Logo
        |--------------------------------------------------------------------------
        */

        .header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 11px;
            padding: 2px 0 12px;
        }

        .logo {
            width: 65px;
            height: 65px;
            object-fit: contain;
            flex-shrink: 0;
            opacity: 1;
            filter:
                sepia(1)
                saturate(5)
                hue-rotate(340deg)
                brightness(0.55)
                contrast(1.25);
        }

        .identitas {
            min-width: 0;
        }

        .nama-angkringan {
            margin: 0;
            color: var(--cokelat);
            font-size: 15px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -.2px;
        }

        .tagline {
            margin: 5px 0 0;
            color: var(--abu);
            font-size: 9px;
        }

        .judul {
            text-align: center;
            margin: 5px 0 3px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .7px;
            color: var(--cokelat);
        }

        .subjudul {
            text-align: center;
            color: var(--abu);
            font-size: 9px;
        }

        /*
        |--------------------------------------------------------------------------
        | Garis Pemisah
        |--------------------------------------------------------------------------
        */

        .garis {
            border: 0;
            border-top: 1px dashed #bcb0a3;
            margin: 13px 0;
        }

        /*
        |--------------------------------------------------------------------------
        | Informasi Pesanan
        |--------------------------------------------------------------------------
        */

        .nomor-pesanan {
            margin-bottom: 10px;
        }

        .label-kecil {
            display: block;
            color: var(--abu);
            font-size: 9px;
            margin-bottom: 3px;
        }

        .nomor-value {
            font-size: 10px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin: 6px 0;
        }

        .baris .label {
            color: var(--abu);
            flex-shrink: 0;
        }

        .baris .nilai {
            min-width: 0;
            text-align: right;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /*
        |--------------------------------------------------------------------------
        | Tabel Menu
        |--------------------------------------------------------------------------
        */

        .judul-bagian {
            font-size: 11px;
            font-weight: 800;
            color: var(--cokelat);
            margin: 0 0 10px;
        }

        .tabel-menu {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .tabel-menu th {
            padding: 8px 3px;
            color: var(--cokelat);
            background: var(--krem);
            font-size: 9px;
            font-weight: 800;
        }

        .tabel-menu td {
            padding: 9px 3px;
            border-bottom: 1px solid #eee9e3;
            vertical-align: top;
            font-size: 10px;
            font-variant-numeric: tabular-nums;
        }

        .tabel-menu tbody tr:last-child td {
            border-bottom: none;
        }

        .kolom-menu {
            width: 36%;
            text-align: left;
        }

        .kolom-jumlah {
            width: 12%;
            text-align: center;
        }

        .kolom-harga {
            width: 24%;
            text-align: right;
        }

        .kolom-subtotal {
            width: 28%;
            text-align: right;
        }

        .nama-menu {
            display: block;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .catatan-menu {
            display: block;
            color: var(--abu);
            font-size: 9px;
            font-weight: normal;
            overflow-wrap: anywhere;
            margin-top: 4px;
        }

        .angka {
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | Total Pembayaran
        |--------------------------------------------------------------------------
        */

        .ringkasan {
            margin-top: 9px;
        }

        .jumlah-item {
            color: var(--abu);
            font-size: 10px;
        }

        .total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
            padding: 11px 9px;
            background: var(--krem);
            color: var(--cokelat);
            font-weight: 800;
        }

        .total .label {
            font-size: 11px;
        }

        .total .nominal {
            font-size: 15px;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | Pembayaran QRIS
        |--------------------------------------------------------------------------
        */

        .status-lunas {
            color: var(--hijau);
            font-weight: 800;
        }

        .referensi {
            font-size: 9px;
        }

        /*
        |--------------------------------------------------------------------------
        | Informasi WiFi
        |--------------------------------------------------------------------------
        */

        .wifi {
            margin-top: 14px;
            padding: 12px;
            border: 1px solid var(--garis);
            background: #fbfaf8;
        }

        .wifi-title {
            margin: 0 0 9px;
            color: var(--cokelat);
            text-align: center;
            font-size: 11px;
            font-weight: 800;
        }

        .wifi .baris {
            margin: 5px 0;
            font-size: 10px;
        }

        .wifi .nilai {
            overflow-wrap: anywhere;
        }

        .wifi-tagline {
            margin: 10px 0 0;
            color: var(--cokelat-muda);
            font-size: 9px;
            font-style: italic;
            text-align: center;
        }

        /*
        |--------------------------------------------------------------------------
        | Footer
        |--------------------------------------------------------------------------
        */

        .footer {
            margin-top: 16px;
            text-align: center;
        }

        .footer strong {
            display: block;
            color: var(--cokelat);
            font-size: 11px;
        }

        .footer p {
            margin: 5px 0;
            color: var(--abu);
            font-size: 9px;
        }

        /*
        |--------------------------------------------------------------------------
        | Tombol Aksi
        |--------------------------------------------------------------------------
        */

        .aksi {
            width: 80mm;
            max-width: 100%;
            margin: 15px auto 0;
        }

        .tombol-cetak,
        .tombol-pdf,
        .tombol-whatsapp {
            display: block;
            width: 100%;
            padding: 13px 12px;
            border: 1px solid transparent;
            border-radius: 7px;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
        }

        .tombol-cetak {
            background: var(--cokelat);
            color: white;
        }

        .tombol-cetak:hover {
            background: #241911;
        }

        .tombol-pdf {
            margin-top: 9px;
            background: white;
            color: var(--cokelat);
            border-color: var(--cokelat);
        }

        .tombol-pdf:hover {
            background: var(--krem);
        }

        .tombol-whatsapp {
            margin-top: 9px;
            background: #247747;
            color: white;
        }

        .tombol-whatsapp:hover {
            background: #1a6038;
        }

        .tombol-whatsapp:disabled {
            opacity: .65;
            cursor: wait;
        }

        .keterangan {
            margin-top: 9px;
            color: #746e68;
            font-size: 10px;
            text-align: center;
            line-height: 1.6;
        }

        .pesan-bagikan {
            margin-top: 10px;
            padding: 10px;
            background: white;
            border: 1px solid var(--garis);
            border-radius: 6px;
            color: var(--cokelat);
            font-size: 11px;
            line-height: 1.6;
        }

        .pesan-bagikan[hidden] {
            display: none;
        }

        /*
        |--------------------------------------------------------------------------
        | Mode Cetak Thermal 80mm
        |--------------------------------------------------------------------------
        |
        | Ukuran awal digunakan sebagai fallback.
        | Tinggi halaman akan dihitung ulang sebelum print.
        |
        */

        @page {
            size: 80mm 200mm;
            margin: 0;
        }

        @media print {
            html,
            body {
                width: 80mm;
                margin: 0;
                padding: 0;
                background: white;
            }

            .struk {
                width: 80mm;
                max-width: none;
                margin: 0;
                padding: 5mm;
                box-shadow: none;
                border: none;
            }

            .aksi {
                display: none !important;
            }

            .tabel-menu th {
                background: #f7f1e9 !important;
            }

            .total {
                background: #f7f1e9 !important;
            }

            .wifi {
                background: #fbfaf8 !important;
            }
        }
    </style>
</head>

<body>

    <main class="struk">

        {{-- Header --}}
        <header class="header">

            <img
                class="logo"
                src="{{ asset('images/logo-gerobak-angkringan-teras-malam.png') }}"
                alt="Logo Angkringan Teras Malam"
                width="65"
                height="65"
            >

            <div class="identitas">
                <h1 class="nama-angkringan">
                    Angkringan<br>
                    Teras Malam
                </h1>

                <p class="tagline">
                    Hangat · Nikmat · Bersahabat
                </p>
            </div>

        </header>

        <div class="judul">
            STRUK PEMBAYARAN
        </div>

        <div class="subjudul">
            Bukti transaksi pembelian
        </div>

        <hr class="garis">

        {{-- Informasi Pesanan --}}
        <section>

            <div class="nomor-pesanan">
                <span class="label-kecil">
                    Nomor Pesanan
                </span>

                <span class="nomor-value">
                    {{ $pesanan->number }}
                </span>
            </div>

            <div class="baris">
                <span class="label">
                    Customer
                </span>

                <span class="nilai">
                    {{ $pesanan->customer_name ?: '-' }}
                </span>
            </div>

            <div class="baris">
                <span class="label">
                    Nomor Meja
                </span>

                <span class="nilai">
                    {{ $pesanan->meja?->number ?? '-' }}
                </span>
            </div>

            <div class="baris">
                <span class="label">
                    Waktu Pesanan
                </span>

                <span class="nilai">
                    {{ $waktuPesanan?->format('d/m/Y H:i:s') ?? '-' }}
                </span>
            </div>

            <div class="baris">
                <span class="label">
                    Waktu Pembayaran
                </span>

                <span class="nilai">
                    {{ $waktuPembayaran?->format('d/m/Y H:i:s') ?? '-' }}
                </span>
            </div>

        </section>

        <hr class="garis">

        {{-- Rincian Menu --}}
        <section>

            <h2 class="judul-bagian">
                Rincian Pesanan
            </h2>

            <table class="tabel-menu">

                <thead>
                    <tr>
                        <th class="kolom-menu">
                            Menu
                        </th>

                        <th class="kolom-jumlah">
                            Qty
                        </th>

                        <th class="kolom-harga">
                            Harga
                        </th>

                        <th class="kolom-subtotal">
                            Subtotal
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($pesanan->rincian as $item)
                        <tr>

                            <td class="kolom-menu">

                                <span class="nama-menu">
                                    {{ $item->product_name }}
                                </span>

                                @if (filled($item->notes))
                                    <span class="catatan-menu">
                                        {{ $item->notes }}
                                    </span>
                                @endif

                            </td>

                            <td class="kolom-jumlah">
                                {{ $item->quantity }}
                            </td>

                            <td class="kolom-harga angka">
                                {{ $formatRupiah($item->unit_price) }}
                            </td>

                            <td class="kolom-subtotal angka">
                                {{ $formatRupiah($item->line_total) }}
                            </td>

                        </tr>
                    @endforeach

                </tbody>

            </table>

            <div class="ringkasan">

                <div class="jumlah-item">
                    Jumlah: {{ $jumlahItem }} item
                </div>

                <div class="total">

                    <span class="label">
                        TOTAL
                    </span>

                    <span class="nominal">
                        {{ $formatRupiah($pesanan->total_amount) }}
                    </span>

                </div>

            </div>

        </section>

        <hr class="garis">

        {{-- Pembayaran --}}
        <section>

            <div class="baris">

                <span class="label">
                    Metode Pembayaran
                </span>

                <span class="nilai">
                    {{ strtoupper($pembayaran->method) }}
                </span>

            </div>

            <div class="baris">

                <span class="label">
                    Status
                </span>

                <span class="nilai status-lunas">
                    PEMBAYARAN BERHASIL
                </span>

            </div>

            <div class="baris referensi">

                <span class="label">
                    Referensi
                </span>

                <span class="nilai">
                    {{ $pembayaran->reference }}
                </span>

            </div>

        </section>

        {{-- Informasi WiFi --}}
        <section class="wifi">

            <h2 class="wifi-title">
                WIFI GRATIS
            </h2>

            <div class="baris">

                <span class="label">
                    Nama WiFi
                </span>

                <span class="nilai">
                    {{ $namaWifi }}
                </span>

            </div>

            <div class="baris">

                <span class="label">
                    Password
                </span>

                <span class="nilai">
                    {{ $passwordWifi }}
                </span>

            </div>

            <p class="wifi-tagline">
                Sak mejo, sewu crita.
            </p>

        </section>

        {{-- Footer --}}
        <footer class="footer">

            <strong>
                Terima kasih sudah mampir!
            </strong>

            <p>
                Sampai jumpa lagi di Angkringan Teras Malam.
            </p>

            <p>
                Simpan struk ini sebagai bukti pembayaran.
            </p>

        </footer>

    </main>

    {{-- Tombol Aksi --}}
    <div
        class="aksi"
        @if ($strukCustomer)
            id="aksi-struk-customer"
            data-pdf-url="{{ route('customer.struk.pdf', ['nomor' => $pesanan->number]) }}"
            data-nomor-pesanan="{{ $pesanan->number }}"
        @endif
    >

                @if (! $strukCustomer)

            <button
                type="button"
                class="tombol-cetak"
                onclick="cetakStrukThermal()"
            >
                Cetak Struk
            </button>

        @endif

        @if ($strukCustomer)

            <a
                href="{{ route('customer.struk.pdf', ['nomor' => $pesanan->number]) }}"
                class="tombol-pdf"
            >
                Download Struk
            </a>

            <button
                type="button"
                class="tombol-whatsapp"
                id="tombol-bagikan-struk"
            >
                Bagikan ke WhatsApp
            </button>

            <div
                id="pesan-bagikan-struk"
                class="pesan-bagikan"
                role="status"
                aria-live="polite"
                hidden
            ></div>

            <p class="keterangan">
                Bagikan file PDF melalui WhatsApp
                jika HP mendukung berbagi file.
            </p>

        @endif

    </div>

    {{-- Pengaturan Cetak Thermal --}}
    <script>
        function cetakStrukThermal() {
            const struk = document.querySelector('.struk');

            if (!struk) {
                return;
            }

            /*
             * Tunggu browser menyelesaikan tata letak,
             * termasuk pengukuran elemen struk.
             */
            const tinggiPx = struk.getBoundingClientRect().height;

            /*
             * 96 CSS pixel setara dengan 25,4 mm.
             * Tambahan ruang digunakan sebagai
             * toleransi hasil cetak.
             */
            const tinggiMm = Math.max(
                90,
                Math.ceil(tinggiPx * 25.4 / 96) + 4
            );

            let styleCetak = document.getElementById(
                'ukuran-kertas-thermal'
            );

            if (!styleCetak) {
                styleCetak = document.createElement('style');
                styleCetak.id = 'ukuran-kertas-thermal';
                document.head.appendChild(styleCetak);
            }

            /*
             * Meminta ukuran halaman sesuai
             * lebar 80 mm dan tinggi isi struk.
             */
            styleCetak.textContent = `
                @page {
                    size: 80mm ${tinggiMm}mm;
                    margin: 0;
                }
            `;

            window.print();
        }
    </script>

    {{-- Bagikan PDF Khusus Customer --}}
    @if ($strukCustomer)

        <script>
            (function () {
                'use strict';

                const aksi = document.getElementById(
                    'aksi-struk-customer'
                );

                const tombol = document.getElementById(
                    'tombol-bagikan-struk'
                );

                const pesan = document.getElementById(
                    'pesan-bagikan-struk'
                );

                if (!aksi || !tombol || !pesan) {
                    return;
                }

                const pdfUrl = aksi.dataset.pdfUrl;
                const nomorPesanan = aksi.dataset.nomorPesanan;

                function tampilkanPesan(teks) {
                    pesan.textContent = teks;
                    pesan.hidden = false;
                }

                tombol.addEventListener(
                    'click',
                    async function () {
                        if (tombol.disabled) {
                            return;
                        }

                        tombol.disabled = true;
                        tombol.textContent = 'Menyiapkan PDF...';
                        pesan.hidden = true;

                        try {
                            const response = await fetch(
                                pdfUrl,
                                {
                                    method: 'GET',
                                    credentials: 'same-origin',
                                    headers: {
                                        Accept: 'application/pdf'
                                    },
                                    cache: 'no-store'
                                }
                            );

                            if (!response.ok) {
                                if (
                                    response.status === 401
                                    || response.status === 403
                                ) {
                                    throw new Error(
                                        'Sesi akses struk sudah tidak tersedia. ' +
                                        'Silakan buka struk dari sesi checkout yang sama.'
                                    );
                                }

                                throw new Error(
                                    'PDF belum bisa diambil. ' +
                                    'Silakan coba tombol Download PDF.'
                                );
                            }

                            const blob = await response.blob();

                            if (
                                !blob.size
                                || (
                                    blob.type
                                    && !blob.type.includes('application/pdf')
                                )
                            ) {
                                throw new Error(
                                    'File yang diterima bukan PDF yang valid.'
                                );
                            }

                            const namaFile =
                                'Struk-' + nomorPesanan + '.pdf';

                            const file = new File(
                                [blob],
                                namaFile,
                                {
                                    type: 'application/pdf'
                                }
                            );

                            /*
                             * Web Share API menggunakan menu berbagi HP.
                             * Customer dapat memilih WhatsApp jika tersedia.
                             */
                            if (
                                typeof navigator.share === 'function'
                                && typeof navigator.canShare === 'function'
                                && navigator.canShare({
                                    files: [file]
                                })
                            ) {
                                try {
                                    await navigator.share({
                                        files: [file],
                                        title: 'Struk Angkringan Teras Malam',
                                        text:
                                            'Struk pembayaran ' +
                                            nomorPesanan
                                    });

                                    tampilkanPesan(
                                        'Menu berbagi sudah diproses. ' +
                                        'Pastikan file terkirim melalui WhatsApp.'
                                    );

                                    return;
                                } catch (error) {
                                    if (
                                        error
                                        && error.name === 'AbortError'
                                    ) {
                                        return;
                                    }
                                }
                            }

                            /*
                             * Fallback jika browser tidak mendukung
                             * berbagi file PDF.
                             */
                            const urlFile = URL.createObjectURL(blob);

                            const link = document.createElement('a');

                            link.href = urlFile;
                            link.download = namaFile;

                            document.body.appendChild(link);
                            link.click();
                            link.remove();

                            setTimeout(function () {
                                URL.revokeObjectURL(urlFile);
                            }, 60000);

                            tampilkanPesan(
                                'HP atau browser ini belum mendukung ' +
                                'berbagi PDF langsung. File PDF sudah ' +
                                'diminta untuk diunduh. Setelah tersimpan, ' +
                                'buka WhatsApp lalu lampirkan PDF tersebut ' +
                                'sebagai dokumen.'
                            );

                        } catch (error) {
                            tampilkanPesan(
                                error instanceof Error
                                    ? error.message
                                    : 'Terjadi kendala saat menyiapkan PDF.'
                            );
                        } finally {
                            tombol.disabled = false;
                            tombol.textContent = 'Bagikan ke WhatsApp';
                        }
                    }
                );
            })();
        </script>

    @endif

</body>
</html>
