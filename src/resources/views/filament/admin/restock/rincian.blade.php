@php
    $pesanan->loadMissing([
        'rincian.barangPemasok',
        'pemasok',
        'pembuat',
    ]);

    /*
    |--------------------------------------------------------------------------
    | RIWAYAT STATUS DAN PENGIRIMAN
    |--------------------------------------------------------------------------
    |
    | Membaca timestamp dalam bentuk Unix timestamp agar
    | konversi waktu tidak bergantung pada cast datetime Laravel.
    |
    | Tidak mengubah data yang tersimpan pada database.
    |
    */

    $riwayatPengiriman = \App\Models\RiwayatPengiriman::query()
        ->select('shipment_statuses.*')
        ->selectRaw(
            'UNIX_TIMESTAMP(shipment_statuses.created_at) AS created_at_epoch'
        )
        ->where('restock_order_id', $pesanan->id)
        ->with('pembuat')
        ->orderBy('created_at', 'asc')
        ->orderBy('id', 'asc')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | FORMAT WAKTU INDONESIA BARAT
    |--------------------------------------------------------------------------
    */

    $formatWaktuWib = static function ($timestamp): string {
        if ($timestamp === null) {
            return '-';
        }

        return \Illuminate\Support\Carbon::createFromTimestamp(
            (int) $timestamp,
            'Asia/Jakarta'
        )->format('d/m/Y H:i');
    };

    /*
    |--------------------------------------------------------------------------
    | WARNA STATUS PESANAN RESTOK
    |--------------------------------------------------------------------------
    */

    $warnaStatus = static function (?string $status): string {
        return match ($status) {
            \App\Models\PesananRestok::DIAJUKAN =>
                'gray',

            \App\Models\PesananRestok::DIKONFIRMASI =>
                'info',

            \App\Models\PesananRestok::DIPROSES,
            \App\Models\PesananRestok::DIKIRIM,
            \App\Models\PesananRestok::DITERIMA_SEBAGIAN =>
                'warning',

            \App\Models\PesananRestok::SELESAI =>
                'success',

            \App\Models\PesananRestok::DITOLAK,
            \App\Models\PesananRestok::DIBATALKAN =>
                'danger',

            default => 'gray',
        };
    };
@endphp

<div class="space-y-6">

    {{-- =========================================================
        INFORMASI PESANAN RESTOK
    ========================================================== --}}

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

        <div>
            <p class="text-sm text-gray-500">
                Nomor Pesanan
            </p>

            <p class="font-semibold">
                {{ $pesanan->number }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Status Pesanan
            </p>

            <div class="mt-1 flex items-center">
                <x-filament::badge
                    :color="$warnaStatus($pesanan->status)"
                >
                    {{ \App\Models\PesananRestok::labelStatus(
                        $pesanan->status
                    ) }}
                </x-filament::badge>
            </div>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Pemasok
            </p>

            <p class="font-semibold">
                {{ $pesanan->pemasok?->name ?? '-' }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Dibuat Oleh
            </p>

            <p class="font-semibold">
                {{ $pesanan->pembuat?->name ?? '-' }}
            </p>
        </div>

    </div>

    {{-- =========================================================
        DAFTAR BARANG YANG DIPESAN
    ========================================================== --}}

    <div class="space-y-3">

        <h3 class="text-base font-bold">
            Daftar Barang Dipesan
        </h3>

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
                            Dipesan
                        </th>

                        <th class="px-3 py-3 text-right">
                            Diterima
                        </th>

                        <th class="px-3 py-3 text-right">
                            Harga per Kemasan
                        </th>

                        <th class="px-3 py-3 text-right">
                            Subtotal
                        </th>

                    </tr>
                </thead>

                <tbody>

                    @forelse ($pesanan->rincian as $barang)

                        @php
                            $katalog = $barang->barangPemasok;

                            $satuan = trim(
                                (string) ($katalog?->unit ?? '')
                            );

                            $isiKemasan = (int) (
                                $katalog?->pack_quantity ?? 0
                            );

                            $satuanIsi = trim(
                                (string) ($katalog?->base_unit ?? '')
                            );

                            $jumlahDipesan = (int) $barang->quantity;

                            $jumlahDiterima = (int) $barang->received_quantity;

                            $sisa = max(
                                0,
                                $jumlahDipesan - $jumlahDiterima
                            );
                        @endphp

                        <tr class="border-b">

                            {{-- Nama barang Supplier --}}

                            <td class="px-3 py-3">

                                <p class="font-medium">
                                    {{ $barang->product_name }}
                                </p>

                                @if ($barang->supplier_sku)

                                    <p class="text-xs text-gray-500">
                                        {{ $barang->supplier_sku }}
                                    </p>

                                @endif

                            </td>

                            {{-- Satuan dan isi kemasan --}}

                            <td class="px-3 py-3">

                                {{ $satuan !== '' ? $satuan : '-' }}

                                @if ($isiKemasan > 1 && $satuanIsi !== '')

                                    <p class="text-xs text-gray-500">
                                        Isi

                                        {{ number_format(
                                            $isiKemasan,
                                            0,
                                            ',',
                                            '.'
                                        ) }}

                                        {{ $satuanIsi }}
                                    </p>

                                @endif

                            </td>

                            {{-- Jumlah barang dipesan --}}

                            <td class="px-3 py-3 text-right">

                                {{ number_format(
                                    $jumlahDipesan,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                                {{ $satuan }}

                            </td>

                            {{-- Jumlah barang diterima --}}

                            <td class="px-3 py-3 text-right">

                                {{ number_format(
                                    $jumlahDiterima,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                                {{ $satuan }}

                                @if ($sisa > 0)

                                    <p class="text-xs text-gray-500">
                                        Sisa {{ $sisa }} {{ $satuan }}
                                    </p>

                                @else

                                    <p class="text-xs text-green-600">
                                        Lengkap
                                    </p>

                                @endif

                            </td>

                            {{-- Harga per kemasan --}}

                            <td class="px-3 py-3 text-right">

                                Rp
                                {{ number_format(
                                    (int) $barang->unit_price,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                            {{-- Subtotal pembelian --}}

                            <td class="px-3 py-3 text-right font-semibold">

                                Rp
                                {{ number_format(
                                    (int) $barang->line_total,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="6"
                                class="px-3 py-6 text-center text-gray-500"
                            >
                                Belum ada barang dalam pesanan.
                            </td>

                        </tr>

                    @endforelse

                </tbody>

                {{-- Total pembelian --}}

                <tfoot>

                    <tr class="border-t">

                        <td
                            colspan="5"
                            class="px-3 py-4 text-right font-bold"
                        >
                            Total Pembelian
                        </td>

                        <td class="px-3 py-4 text-right font-bold">

                            Rp
                            {{ number_format(
                                (int) $pesanan->total_amount,
                                0,
                                ',',
                                '.'
                            ) }}

                        </td>

                    </tr>

                </tfoot>

            </table>

        </div>

    </div>

    {{-- =========================================================
        CATATAN UNTUK PEMASOK
    ========================================================== --}}

    @if ($pesanan->notes)

        <div class="rounded-lg bg-gray-100 p-4">

            <p class="mb-1 font-semibold text-gray-700">
                Catatan untuk Pemasok
            </p>

            <p class="whitespace-pre-line text-sm text-gray-600">
                {{ $pesanan->notes }}
            </p>

        </div>

    @endif

    {{-- =========================================================
        RIWAYAT STATUS DAN PENGIRIMAN
    ========================================================== --}}

    <div class="space-y-3">

        <h3 class="text-base font-bold">
            Riwayat Status dan Pengiriman
        </h3>

        <p class="text-sm text-gray-500">
            Riwayat perubahan status pesanan yang dilakukan
            oleh Supplier maupun Admin.
        </p>

        <div class="overflow-x-auto">

            <table class="w-full text-left text-sm">

                <thead>

                    <tr class="border-b">

                        <th class="px-3 py-3">
                            Tanggal (WIB)
                        </th>

                        <th class="px-3 py-3">
                            Perubahan Status
                        </th>

                        <th class="px-3 py-3">
                            Nama Pengantar
                        </th>

                        <th class="px-3 py-3">
                            Nomor HP Pengantar
                        </th>

                        <th class="px-3 py-3">
                            Catatan
                        </th>

                        <th class="px-3 py-3">
                            Diubah Oleh
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($riwayatPengiriman as $riwayat)

                        <tr class="border-b">

                            {{-- Waktu perubahan status dalam WIB --}}

                            <td class="px-3 py-3 whitespace-nowrap">

                                {{ $formatWaktuWib(
                                    $riwayat->created_at_epoch
                                ) }}

                            </td>

                            {{-- Perubahan status dengan badge --}}

                            <td class="px-3 py-3">

                                <div class="flex flex-wrap items-center gap-2">

                                    @if ($riwayat->from_status)

                                        <x-filament::badge
                                            :color="$warnaStatus(
                                                $riwayat->from_status
                                            )"
                                        >
                                            {{ \App\Models\PesananRestok::labelStatus(
                                                $riwayat->from_status
                                            ) }}
                                        </x-filament::badge>

                                    @else

                                        <span class="text-gray-500">
                                            -
                                        </span>

                                    @endif

                                    <span class="text-gray-500">
                                        →
                                    </span>

                                    @if ($riwayat->to_status)

                                        <x-filament::badge
                                            :color="$warnaStatus(
                                                $riwayat->to_status
                                            )"
                                        >
                                            {{ \App\Models\PesananRestok::labelStatus(
                                                $riwayat->to_status
                                            ) }}
                                        </x-filament::badge>

                                    @else

                                        <span class="text-gray-500">
                                            -
                                        </span>

                                    @endif

                                </div>

                            </td>

                            {{-- Nama pengantar --}}

                            <td class="px-3 py-3">

                                {{ $riwayat->nama_pengantar ?: '-' }}

                            </td>

                            {{-- Nomor HP pengantar --}}

                            <td class="px-3 py-3 whitespace-nowrap">

                                {{ $riwayat->no_hp_pengantar ?: '-' }}

                            </td>

                            {{-- Catatan perubahan status --}}

                            <td class="px-3 py-3">

                                <p class="whitespace-pre-line">
                                    {{ $riwayat->notes ?: '-' }}
                                </p>

                            </td>

                            {{-- Pelaku perubahan status --}}

                            <td class="px-3 py-3">

                                {{ $riwayat->pembuat?->name ?? '-' }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="6"
                                class="px-3 py-6 text-center text-gray-500"
                            >
                                Belum ada riwayat perubahan status.
                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>