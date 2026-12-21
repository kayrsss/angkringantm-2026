<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Invoice Supplier - {{ $pesanan->number }}
    </title>

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #f1f1f1;
            color: #111111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.6;
        }

        .invoice {
            width: 210mm;
            max-width: 100%;
            min-height: 297mm;
            margin: 24px auto;
            padding: 18mm;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.10);
        }

        /* HEADER INVOICE */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
        }

        .judul {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.3;
        }

        .subjudul {
            margin-top: 6px;
            font-size: 12px;
            color: #555555;
            letter-spacing: 0.4px;
        }

        .tanggal {
            text-align: right;
            white-space: nowrap;
        }

        .label {
            color: #666666;
            font-size: 11px;
        }

        .nilai {
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .pemisah {
            border: 0;
            border-top: 1px solid #222222;
            margin: 22px 0;
        }

        /* INFORMASI TRANSAKSI */
        .nomor-invoice {
            margin-bottom: 22px;
        }

        .nomor-invoice .nilai {
            font-size: 14px;
        }

        .identitas {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .identitas .label {
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .identitas .nilai {
            margin-top: 5px;
        }

        /* TABEL BARANG */
        .tabel-barang {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
            table-layout: fixed;
        }

        .tabel-barang th {
            padding: 12px 8px;
            border-top: 1px solid #111111;
            border-bottom: 1px solid #111111;
            font-size: 12px;
            text-align: left;
            font-weight: 700;
            background: #ffffff;
        }

        .tabel-barang td {
            padding: 13px 8px;
            border-bottom: 1px solid #dddddd;
            vertical-align: top;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .tabel-barang th:first-child,
        .tabel-barang tbody td:first-child {
            width: 42%;
        }

        .tabel-barang th:nth-child(2),
        .tabel-barang tbody td:nth-child(2) {
            width: 10%;
            text-align: center;
        }

        .tabel-barang th:nth-child(3),
        .tabel-barang tbody td:nth-child(3) {
            width: 23%;
            text-align: right;
        }

        .tabel-barang th:nth-child(4),
        .tabel-barang tbody td:nth-child(4) {
            width: 25%;
            text-align: right;
        }

        /* TOTAL DAN STATUS SEJAJAR DENGAN TABEL */
        .tabel-barang tfoot td {
            padding: 12px 8px;
            border-bottom: none;
            vertical-align: middle;
        }

        .tabel-barang tfoot tr:first-child td {
            border-top: 1px solid #111111;
            padding-top: 16px;
        }

        .tabel-barang tfoot .total-label,
        .tabel-barang tfoot .total-nilai {
            font-size: 16px;
            font-weight: 800;
        }

        .tabel-barang tfoot .status-label,
        .tabel-barang tfoot .status-nilai {
            font-size: 12px;
            font-weight: 600;
        }

        .tabel-barang tfoot .total-nilai,
        .tabel-barang tfoot .status-nilai {
            text-align: right;
            white-space: nowrap;
        }

        /* FOOTER */
        .footer {
            margin-top: auto;
            padding-top: 30px;
            text-align: center;
        }

        .footer hr {
            border: 0;
            border-top: 1px solid #dddddd;
            margin-bottom: 18px;
        }

        .footer-judul {
            font-size: 14px;
            font-weight: 700;
        }

        .footer p {
            margin: 5px 0;
            font-size: 11px;
            color: #555555;
        }

        /* TOMBOL CETAK */
        .aksi {
            display: flex;
            justify-content: center;
            padding: 0 12px 28px;
        }

        .tombol-cetak {
            padding: 12px 24px;
            background: #ffffff;
            color: #111111;
            border: 1px solid #111111;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .tombol-cetak:hover {
            background: #eeeeee;
        }

        /* RESPONSIVE HP */
        @media screen and (max-width: 600px) {
            .invoice {
                margin: 0 auto;
                min-height: 100vh;
                padding: 24px 16px;
                box-shadow: none;
            }

            .judul {
                font-size: 18px;
            }

            .header {
                flex-wrap: wrap;
            }

            .tanggal {
                text-align: left;
            }

            .identitas {
                gap: 12px;
            }

            .tabel-barang th,
            .tabel-barang td,
            .tabel-barang tfoot td {
                padding: 8px 4px;
                font-size: 11px;
            }

            .tabel-barang tfoot .total-label,
            .tabel-barang tfoot .total-nilai {
                font-size: 12px;
            }

            .aksi {
                padding-top: 20px;
            }
        }

        /* PENGATURAN CETAK A4 */
        @page {
            size: A4 portrait;
            margin: 15mm;
        }

        @media print {
            html,
            body {
                margin: 0;
                padding: 0;
                background: #ffffff !important;
                color: #111111 !important;
            }

            .invoice {
                width: 100%;
                max-width: none;
                min-height: 250mm;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
                box-shadow: none;
                background: #ffffff;
            }

            .aksi {
                display: none !important;
            }

            .tabel-barang thead {
                display: table-header-group;
            }

            .tabel-barang tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .footer {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    <main class="invoice">

        <!-- HEADER -->
        <header class="header">

            <div>
                <h1 class="judul">
                    BUKTI PEMBELIAN SUPPLIER
                </h1>

                <div class="subjudul">
                    INVOICE PEMBELIAN / RESTOCK
                </div>
            </div>

            <div class="tanggal">
                <div class="label">
                    Tanggal Transaksi
                </div>

                <div class="nilai">
                    {{ $pesanan->created_at?->format('d/m/Y') ?? '-' }}
                </div>
            </div>

        </header>

        <hr class="pemisah">

        <!-- INFORMASI INVOICE -->
        <section>

            <div class="nomor-invoice">
                <div class="label">
                    Nomor Invoice
                </div>

                <div class="nilai">
                    {{ $pesanan->number }}
                </div>
            </div>

            <div class="identitas">

                <div>
                    <div class="label">
                        SUPPLIER
                    </div>

                    <div class="nilai">
                        {{ $pesanan->pemasok?->name ?? '-' }}
                    </div>
                </div>

                <div>
                    <div class="label">
                        PEMBELI
                    </div>

                    <div class="nilai">
                        Angkringan Teras Malam
                    </div>
                </div>

            </div>

        </section>

        <!-- TABEL BARANG -->
        <table class="tabel-barang">

            <thead>
                <tr>
                    <th>Nama Barang</th>
                    <th>Qty</th>
                    <th>Harga Satuan</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($pesanan->rincian as $item)

                    <tr>
                        <td>
                            {{ $item->product_name }}
                        </td>

                        <td>
                            {{ number_format((int) $item->quantity, 0, ',', '.') }}
                        </td>

                        <td>
                            Rp{{ number_format((int) $item->unit_price, 0, ',', '.') }}
                        </td>

                        <td>
                            Rp{{ number_format((int) $item->line_total, 0, ',', '.') }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="4">
                            Tidak ada rincian barang.
                        </td>
                    </tr>

                @endforelse

            </tbody>

            <!-- RINGKASAN SEJAJAR DENGAN BARANG -->
            <tfoot>

                <tr>
                    <td class="total-label">
                        Total Pembelian
                    </td>

                    <td colspan="2"></td>

                    <td class="total-nilai">
                        Rp{{ number_format((int) $pesanan->total_amount, 0, ',', '.') }}
                    </td>
                </tr>

                <tr>
                    <td class="status-label">
                        Status Restok
                    </td>

                    <td colspan="2"></td>

                    <td class="status-nilai">
                        {{ \App\Models\PesananRestok::labelStatus($pesanan->status) }}
                    </td>
                </tr>

            </tfoot>

        </table>

        <!-- FOOTER -->
        <footer class="footer">

            <hr>

            <div class="footer-judul">
                Terima kasih
            </div>

            <p>
                Bukti pembelian ini dibuat sebagai
                arsip transaksi supplier.
            </p>

            <p>
                Invoice dicetak otomatis oleh sistem.
            </p>

        </footer>

    </main>

    <!-- TOMBOL CETAK -->
    <div class="aksi">

        <button
            type="button"
            class="tombol-cetak"
            onclick="window.print()"
        >
            Cetak / Simpan PDF
        </button>

    </div>

</body>
</html>
