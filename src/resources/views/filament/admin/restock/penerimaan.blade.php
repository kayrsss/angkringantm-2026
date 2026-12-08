
<div class="space-y-5">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <p class="text-sm text-gray-500">
                Nomor Penerimaan
            </p>
            <p class="font-semibold">
                {{ $penerimaan->number }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Nomor Pesanan Restok
            </p>
            <p class="font-semibold">
                {{ $penerimaan->pesananRestok?->number ?? '-' }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Tanggal Penerimaan
            </p>
            <p class="font-semibold">
                {{ $penerimaan->received_at->format('d/m/Y H:i') }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Jumlah Jenis Barang
            </p>
            <p class="font-semibold">
                {{ $penerimaan->rincian->count() }}
            </p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b">
                    <th class="px-3 py-3">
                        Nama Barang Supplier
                    </th>

                    <th class="px-3 py-3">
                        Satuan Pembelian
                    </th>

                    <th class="px-3 py-3 text-right">
                        Jumlah Diterima
                    </th>
                </tr>
            </thead>

            <tbody>
                @forelse ($penerimaan->rincian as $barang)
                    @php
                        $rincianPesanan =
                            $barang->rincianPesananRestok;

                        $katalog =
                            $rincianPesanan?->barangPemasok;

                        $satuan =
                            trim((string) ($katalog?->unit ?? ''));

                        if ($satuan === '') {
                            $satuan = 'Kemasan';
                        }

                        $isiKemasan =
                            (int) ($katalog?->pack_quantity ?? 0);

                        $satuanIsi =
                            trim((string) ($katalog?->base_unit ?? ''));
                    @endphp

                    <tr class="border-b">
                        <td class="px-3 py-3">
                            <p class="font-medium">
                                {{ $rincianPesanan?->product_name ?? '-' }}
                            </p>

                            @if ($rincianPesanan?->supplier_sku)
                                <p class="text-xs text-gray-500">
                                    {{ $rincianPesanan->supplier_sku }}
                                </p>
                            @endif
                        </td>

                        <td class="px-3 py-3">
                            <p>
                                {{ $satuan }}
                            </p>

                            @if (
                                $isiKemasan > 1 &&
                                $satuanIsi !== ''
                            )
                                <p class="text-xs text-gray-500">
                                    Isi {{ number_format($isiKemasan, 0, ',', '.') }}
                                    {{ $satuanIsi }}
                                    per {{ $satuan }}
                                </p>
                            @endif
                        </td>

                        <td class="px-3 py-3 text-right font-semibold">
                            {{ number_format(
                                (int) $barang->quantity,
                                0,
                                ',',
                                '.'
                            ) }}
                            {{ $satuan }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td
                            colspan="3"
                            class="px-3 py-6 text-center text-gray-500"
                        >
                            Belum ada rincian penerimaan barang.
                        </td>
                    </tr>
                @endforelse
            </tbody>

            <tfoot>
                <tr>
                    <td
                        colspan="2"
                        class="px-3 py-4 font-bold"
                    >
                        Total Jenis Barang Diterima
                    </td>

                    <td class="px-3 py-4 text-right font-bold">
                        {{ $penerimaan->rincian->count() }}
                        Jenis
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($penerimaan->notes)
        <div class="rounded-lg bg-gray-100 p-4">
            <p class="mb-2 font-semibold text-gray-700">
                Catatan Penerimaan
            </p>

            <p class="whitespace-pre-line text-sm text-gray-600">
                {{ $penerimaan->notes }}
            </p>
        </div>
    @endif
</div>
