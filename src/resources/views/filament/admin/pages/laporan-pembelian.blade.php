<x-filament-panels::page>
    @php
        $ringkasan = $laporan['ringkasan'] ?? [];
        $daftarPesanan = $laporan['pesanan'] ?? [];
        $daftarPenerimaan = $laporan['penerimaan'] ?? [];
        $periode = $laporan['periode'] ?? [];
    @endphp

    <style>
        .lp-dashboard {
            --lp-surface: #ffffff;
            --lp-background: #f9fafb;
            --lp-border: #e5e7eb;
            --lp-text: #111827;
            --lp-muted: #6b7280;
            --lp-heading: #374151;
            --lp-input: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 20px;
            color: var(--lp-text);
        }

        .dark .lp-dashboard {
            --lp-surface: #18181b;
            --lp-background: #27272a;
            --lp-border: #3f3f46;
            --lp-text: #f4f4f5;
            --lp-muted: #a1a1aa;
            --lp-heading: #e4e4e7;
            --lp-input: #27272a;
        }

        .lp-heading {
            margin-bottom: 15px;
        }

        .lp-heading h2 {
            font-size: 16px;
            font-weight: 700;
            color: var(--lp-text);
        }

        .lp-heading p {
            margin-top: 5px;
            font-size: 12px;
            line-height: 1.7;
            color: var(--lp-muted);
        }

        .lp-filter-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .lp-date-fields {
            grid-column: span 2;
            min-width: 0;
        }

        .lp-field {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 0;
        }

        .lp-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--lp-heading);
        }

        .lp-input {
            width: 100%;
            min-height: 42px;
            padding: 9px 12px;
            border: 1px solid var(--lp-border);
            border-radius: 9px;
            background-color: var(--lp-input);
            color: var(--lp-text);
            font-size: 13px;
            outline: none;
            box-sizing: border-box;
        }

        .lp-input:focus {
            border-color: #d97706;
            box-shadow: 0 0 0 2px rgba(217, 119, 6, .12);
        }

        select.lp-input {
            appearance: auto !important;
            -webkit-appearance: auto !important;
            -moz-appearance: auto !important;
            background-color: var(--lp-input) !important;
            background-image: none !important;
            background-repeat: no-repeat !important;
            background-size: auto !important;
            padding-right: 12px !important;
            cursor: pointer;
        }

        select.lp-input option {
            background-color: var(--lp-input);
            color: var(--lp-text);
        }

        .lp-error {
            font-size: 11px;
            color: #dc2626;
            line-height: 1.5;
        }

        .lp-filter-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
        }

        .lp-metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .lp-metric {
            background: var(--lp-surface);
            border: 1px solid var(--lp-border);
            border-radius: 13px;
            padding: 19px;
            min-width: 0;
        }

        .lp-metric-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.6;
            color: var(--lp-muted);
        }

        .lp-metric-value {
            display: block;
            margin-top: 10px;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -.5px;
            color: var(--lp-text);
            overflow-wrap: anywhere;
        }

        .lp-metric-description {
            display: block;
            margin-top: 8px;
            font-size: 11px;
            line-height: 1.6;
            color: var(--lp-muted);
        }

        .lp-information {
            padding: 14px 16px;
            border: 1px solid var(--lp-border);
            border-radius: 11px;
            background: var(--lp-background);
            font-size: 12px;
            line-height: 1.8;
            color: var(--lp-muted);
        }

        .lp-information strong {
            color: var(--lp-text);
        }

        .lp-section-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 16px;
        }

        .lp-section-heading h2 {
            font-size: 15px;
            font-weight: 700;
            color: var(--lp-text);
        }

        .lp-section-heading p {
            margin-top: 5px;
            font-size: 12px;
            line-height: 1.6;
            color: var(--lp-muted);
        }

        .lp-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 11px;
            border: 1px solid var(--lp-border);
            border-radius: 100px;
            background: var(--lp-background);
            color: var(--lp-heading);
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .lp-table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--lp-border);
            border-radius: 10px;
        }

        .lp-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .lp-table th {
            background: var(--lp-background);
            padding: 13px 12px;
            color: var(--lp-muted);
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
        }

        .lp-table td {
            padding: 13px 12px;
            border-top: 1px solid var(--lp-border);
            color: var(--lp-text);
            vertical-align: top;
            line-height: 1.6;
        }

        .lp-table .lp-right {
            text-align: right;
            white-space: nowrap;
        }

        .lp-table .lp-strong {
            font-weight: 700;
        }

        .lp-table .lp-secondary {
            display: block;
            font-size: 11px;
            color: var(--lp-muted);
        }

        .lp-status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 7px;
            background: var(--lp-background);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .lp-status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .lp-empty {
            padding: 35px 16px;
            text-align: center;
            font-size: 12px;
            line-height: 1.8;
            color: var(--lp-muted);
        }

        .lp-details {
            margin-top: 10px;
            border: 1px solid var(--lp-border);
            border-radius: 9px;
            overflow: hidden;
        }

        .lp-details summary {
            cursor: pointer;
            padding: 11px 13px;
            background: var(--lp-background);
            color: var(--lp-heading);
            font-size: 12px;
            font-weight: 600;
        }

        .lp-details-content {
            padding: 12px;
        }

        .lp-details .lp-table {
            min-width: 520px;
        }

        @media (max-width: 900px) {
            .lp-metrics {
                grid-template-columns: repeat(
                    2,
                    minmax(0, 1fr)
                );
            }
        }

        @media (max-width: 640px) {
            .lp-filter-grid,
            .lp-metrics {
                grid-template-columns: 1fr;
            }

            .lp-date-fields {
                grid-column: 1 / -1;
            }

            .lp-metric-value {
                font-size: 19px;
            }

            .lp-section-heading {
                flex-wrap: wrap;
            }

            .lp-filter-actions {
                justify-content: stretch;
            }

            .lp-filter-actions > * {
                width: 100%;
            }
        }
    </style>

    <div class="lp-dashboard">

        {{-- FILTER LAPORAN PEMBELIAN --}}

        <x-filament::section>

            <div class="lp-heading">
                <h2>Filter Laporan Pembelian</h2>

                <p>
                    Pilih periode dan Supplier untuk
                    melihat pesanan restok serta
                    barang yang diterima.
                </p>
            </div>

            <form wire:submit="tampilkan">

                <div class="lp-filter-grid">

                    {{-- TANGGAL MULAI DAN SELESAI --}}

                    <div class="lp-date-fields">
                        {{ $this->form }}
                    </div>

                    {{-- FILTER SUPPLIER --}}

                    <div class="lp-field">

                        <label
                            for="lp-pemasok"
                            class="lp-label"
                        >
                            Supplier
                        </label>

                        <select
                            id="lp-pemasok"
                            wire:model="pemasokId"
                            class="lp-input"
                        >
                            <option value="">
                                Semua Supplier
                            </option>

                            @foreach (
                                $pilihanPemasok as $id => $nama
                            )
                                <option value="{{ $id }}">
                                    {{ $nama }}
                                </option>
                            @endforeach
                        </select>

                        @error('pemasokId')
                            <span class="lp-error">
                                {{ $message }}
                            </span>
                        @enderror

                    </div>

                </div>

                {{-- TOMBOL FILTER --}}

                <div class="lp-filter-actions">

                    <x-filament::button
                        type="submit"
                        icon="heroicon-m-magnifying-glass"
                        wire:loading.attr="disabled"
                        wire:target="tampilkan"
                    >
                        Tampilkan Laporan
                    </x-filament::button>

                </div>

            </form>

        </x-filament::section>

        {{-- RINGKASAN PEMBELIAN --}}

        <div>

            <div class="lp-heading">

                <h2>Ringkasan Pembelian</h2>

                <p>
                    Periode:

                    {{ ! empty($periode['mulai']) ? \Carbon\CarbonImmutable::parse($periode['mulai'])->format('d/m/Y') : '-' }}

                    sampai

                    {{ ! empty($periode['selesai']) ? \Carbon\CarbonImmutable::parse($periode['selesai'])->format('d/m/Y') : '-' }}
                </p>

            </div>

            <div class="lp-metrics">

                {{-- JUMLAH PESANAN RESTOK --}}

                <div class="lp-metric">

                    <span class="lp-metric-label">
                        Jumlah Pesanan Restok
                    </span>

                    <strong class="lp-metric-value">
                        {{ number_format(
                            (int) ($ringkasan['jumlah_pesanan'] ?? 0),
                            0,
                            ',',
                            '.'
                        ) }}
                    </strong>

                    <span class="lp-metric-description">
                        Pesanan diajukan dalam periode yang dipilih.
                    </span>

                </div>

                {{-- NILAI SELURUH PESANAN --}}

                <div class="lp-metric">

                    <span class="lp-metric-label">
                        Nilai Seluruh Pesanan
                    </span>

                    <strong class="lp-metric-value">
                        Rp {{ number_format(
                            (int) ($ringkasan['nilai_seluruh_pesanan'] ?? 0),
                            0,
                            ',',
                            '.'
                        ) }}
                    </strong>

                    <span class="lp-metric-description">
                        Termasuk pesanan yang kemudian
                        ditolak atau dibatalkan.
                    </span>

                </div>

                {{-- NILAI PESANAN VALID --}}

                <div class="lp-metric">

                    <span class="lp-metric-label">
                        Nilai Pesanan Valid
                    </span>

                    <strong class="lp-metric-value">
                        Rp {{ number_format(
                            (int) ($ringkasan['nilai_pesanan_aktif'] ?? 0),
                            0,
                            ',',
                            '.'
                        ) }}
                    </strong>

                    <span class="lp-metric-description">
                        Tidak termasuk pesanan ditolak
                        atau dibatalkan.
                    </span>

                </div>

                {{-- DOKUMEN PENERIMAAN --}}

                <div class="lp-metric">

                    <span class="lp-metric-label">
                        Dokumen Penerimaan
                    </span>

                    <strong class="lp-metric-value">
                        {{ number_format(
                            (int) ($ringkasan['jumlah_penerimaan'] ?? 0),
                            0,
                            ',',
                            '.'
                        ) }}
                    </strong>

                    <span class="lp-metric-description">
                        Jumlah dokumen barang diterima
                        pada periode laporan.
                    </span>

                </div>

                {{-- KEMASAN DITERIMA --}}

                <div class="lp-metric">

                    <span class="lp-metric-label">
                        Jumlah Kemasan Diterima
                    </span>

                    <strong class="lp-metric-value">
                        {{ number_format(
                            (int) ($ringkasan['jumlah_kemasan_diterima'] ?? 0),
                            0,
                            ',',
                            '.'
                        ) }}
                    </strong>

                    <span class="lp-metric-description">
                        Jumlah kemasan pembelian,
                        bukan satuan stok produk.
                    </span>

                </div>

                {{-- NILAI BARANG DITERIMA --}}

                <div class="lp-metric">

                    <span class="lp-metric-label">
                        Nilai Barang Diterima
                    </span>

                    <strong class="lp-metric-value">
                        Rp {{ number_format(
                            (int) ($ringkasan['nilai_barang_diterima'] ?? 0),
                            0,
                            ',',
                            '.'
                        ) }}
                    </strong>

                    <span class="lp-metric-description">
                        Berdasarkan jumlah kemasan yang
                        diterima dan harga saat pemesanan.
                    </span>

                </div>

            </div>

        </div>

        {{-- CATATAN PERHITUNGAN --}}

        <div class="lp-information">

            <strong>Catatan Perhitungan:</strong>

            Nilai pesanan menggunakan tanggal
            pengajuan restok, sedangkan nilai
            barang diterima menggunakan tanggal
            penerimaan barang.

            Kedua nilai dapat berasal dari
            periode pesanan yang berbeda.

            Nilai barang diterima bukan berarti
            Supplier sudah dibayar.

            Laporan ini belum menghitung
            pengeluaran kas aktual.

        </div>

        {{-- DAFTAR PESANAN RESTOK --}}

        <x-filament::section>

            <div class="lp-section-heading">

                <div>
                    <h2>Daftar Pesanan Restok</h2>

                    <p>
                        Riwayat pesanan pembelian
                        yang diajukan kepada Supplier.
                    </p>
                </div>

                <span class="lp-count">
                    {{ count($daftarPesanan) }} Pesanan
                </span>

            </div>

            <div class="lp-table-wrap">

                <table class="lp-table">

                    <thead>
                        <tr>
                            <th>Nomor Restok</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Supplier</th>
                            <th>Status</th>
                            <th class="lp-right">Nilai Pesanan</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($daftarPesanan as $pesananRow)

                            @php
                                $statusTidakAktif = in_array(
                                    $pesananRow['status'],
                                    ['ditolak', 'dibatalkan'],
                                    true
                                );
                            @endphp

                            <tr>

                                <td class="lp-strong">
                                    {{ $pesananRow['nomor'] }}
                                </td>

                                <td>
                                    @if ($pesananRow['tanggal'])
                                        {{ \Carbon\Carbon::parse(
                                            $pesananRow['tanggal']
                                        )->format('d/m/Y H:i') }}
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    {{ $pesananRow['supplier'] }}
                                </td>

                                <td>
                                    <span
                                        class="lp-status {{ $statusTidakAktif ? 'lp-status-inactive' : '' }}"
                                    >
                                        {{ $pesananRow['label_status'] }}
                                    </span>
                                </td>

                                <td class="lp-right lp-strong">
                                    Rp {{ number_format(
                                        (int) $pesananRow['nominal'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5">
                                    <div class="lp-empty">
                                        Belum ada pesanan restok
                                        pada periode dan Supplier
                                        yang dipilih.
                                    </div>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </x-filament::section>

        {{-- DAFTAR PENERIMAAN BARANG --}}

        <x-filament::section>

            <div class="lp-section-heading">

                <div>
                    <h2>Daftar Penerimaan Barang</h2>

                    <p>
                        Nilai barang yang benar-benar
                        diterima dari Supplier.
                    </p>
                </div>

                <span class="lp-count">
                    {{ count($daftarPenerimaan) }} Penerimaan
                </span>

            </div>

            <div class="lp-table-wrap">

                <table class="lp-table">

                    <thead>
                        <tr>
                            <th>Nomor Penerimaan</th>
                            <th>Tanggal Diterima</th>
                            <th>Supplier</th>
                            <th>Pesanan Restok</th>
                            <th class="lp-right">Kemasan</th>
                            <th class="lp-right">Nilai Diterima</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($daftarPenerimaan as $penerimaanRow)

                            <tr>

                                <td class="lp-strong">
                                    {{ $penerimaanRow['nomor'] }}

                                    <span class="lp-secondary">
                                        {{ $penerimaanRow['jumlah_jenis_barang'] }}
                                        jenis barang
                                    </span>
                                </td>

                                <td>
                                    @if ($penerimaanRow['tanggal'])
                                        {{ \Carbon\Carbon::parse(
                                            $penerimaanRow['tanggal']
                                        )->format('d/m/Y H:i') }}
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    {{ $penerimaanRow['supplier'] }}
                                </td>

                                <td>
                                    {{ $penerimaanRow['nomor_pesanan'] }}
                                </td>

                                <td class="lp-right">
                                    {{ number_format(
                                        (int) $penerimaanRow['jumlah_kemasan'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </td>

                                <td class="lp-right lp-strong">
                                    Rp {{ number_format(
                                        (int) $penerimaanRow['nilai_diterima'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </td>

                            </tr>

                            {{-- RINCIAN BARANG DITERIMA --}}

                            <tr>

                                <td colspan="6">

                                    <details class="lp-details">

                                        <summary>
                                            Lihat Rincian Barang —
                                            {{ $penerimaanRow['nomor'] }}
                                        </summary>

                                        <div class="lp-details-content">

                                            <div class="lp-table-wrap">

                                                <table class="lp-table">

                                                    <thead>
                                                        <tr>
                                                            <th>Nama Barang</th>
                                                            <th>SKU Supplier</th>
                                                            <th class="lp-right">
                                                                Kemasan
                                                            </th>
                                                            <th class="lp-right">
                                                                Harga Satuan
                                                            </th>
                                                            <th class="lp-right">
                                                                Subtotal
                                                            </th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>

                                                        @foreach (
                                                            $penerimaanRow['barang'] as $barang
                                                        )

                                                            <tr>

                                                                <td>
                                                                    {{ $barang['nama_barang'] }}
                                                                </td>

                                                                <td>
                                                                    {{ $barang['supplier_sku'] ?? '-' }}
                                                                </td>

                                                                <td class="lp-right">
                                                                    {{ number_format(
                                                                        (int) $barang['jumlah_kemasan'],
                                                                        0,
                                                                        ',',
                                                                        '.'
                                                                    ) }}
                                                                </td>

                                                                <td class="lp-right">
                                                                    Rp {{ number_format(
                                                                        (int) $barang['harga_satuan'],
                                                                        0,
                                                                        ',',
                                                                        '.'
                                                                    ) }}
                                                                </td>

                                                                <td class="lp-right lp-strong">
                                                                    Rp {{ number_format(
                                                                        (int) $barang['subtotal'],
                                                                        0,
                                                                        ',',
                                                                        '.'
                                                                    ) }}
                                                                </td>

                                                            </tr>

                                                        @endforeach

                                                    </tbody>

                                                </table>

                                            </div>

                                        </div>

                                    </details>

                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="6">
                                    <div class="lp-empty">
                                        Belum ada barang yang diterima
                                        pada periode dan Supplier
                                        yang dipilih.
                                    </div>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </x-filament::section>

    </div>

</x-filament-panels::page>
