<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Filter laporan --}}
        <x-filament::section>
            <x-slot name="heading">
                Filter Laporan Penjualan
            </x-slot>

            <form
                wire:submit.prevent="tampilkan"
                class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5"
            >
                {{-- Tanggal mulai --}}
                <div>
                    <label
                        for="tanggalMulai"
                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
                    >
                        Tanggal Mulai
                    </label>

                    <input
                        type="date"
                        id="tanggalMulai"
                        wire:model="tanggalMulai"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >

                    @error('tanggalMulai')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Tanggal selesai --}}
                <div>
                    <label
                        for="tanggalSelesai"
                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
                    >
                        Tanggal Selesai
                    </label>

                    <input
                        type="date"
                        id="tanggalSelesai"
                        wire:model="tanggalSelesai"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >

                    @error('tanggalSelesai')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Kategori --}}
                <div>
                    <label
                        for="kategoriId"
                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
                    >
                        Kategori
                    </label>

                    <select
                        id="kategoriId"
                        wire:model.live="kategoriId"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            Semua Kategori
                        </option>

                        @foreach ($pilihanKategori as $id => $nama)
                            <option value="{{ $id }}">
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>

                    @error('kategoriId')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Produk --}}
                <div>
                    <label
                        for="produkId"
                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
                    >
                        Produk
                    </label>

                    <select
                        id="produkId"
                        wire:model="produkId"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            Semua Produk
                        </option>

                        @foreach ($pilihanProduk as $id => $nama)
                            <option value="{{ $id }}">
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>

                    @error('produkId')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Tombol filter --}}
                <div class="flex items-end">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-funnel"
                        wire:loading.attr="disabled"
                        wire:target="tampilkan"
                    >
                        Terapkan Filter
                    </x-filament::button>
                </div>
            </form>

            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                Pilih kategori untuk membatasi daftar produk.
                Biarkan kategori dan produk pada pilihan
                "Semua" untuk melihat keseluruhan penjualan.
            </p>
        </x-filament::section>

        {{-- Ringkasan penjualan --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Total Omzet
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-950 dark:text-white">
                    Rp {{ number_format(
                        $laporan['total_omzet'] ?? 0,
                        0,
                        ',',
                        '.'
                    ) }}
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Jumlah Pesanan
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ number_format(
                        $laporan['jumlah_pesanan'] ?? 0,
                        0,
                        ',',
                        '.'
                    ) }}
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Rata-rata Nilai Pesanan
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-950 dark:text-white">
                    Rp {{ number_format(
                        $laporan['rata_rata_pesanan'] ?? 0,
                        0,
                        ',',
                        '.'
                    ) }}
                </p>
            </x-filament::section>

        </div>

        {{-- Produk terlaris --}}
        <x-filament::section>
            <x-slot name="heading">
                10 Produk Terlaris
            </x-slot>

            <x-slot name="description">
                Berdasarkan jumlah unit produk terjual
                sesuai filter laporan.
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800"
                    >
                        <tr>
                            <th class="px-4 py-3 font-semibold">
                                No.
                            </th>

                            <th class="px-4 py-3 font-semibold">
                                Nama Produk
                            </th>

                            <th class="px-4 py-3 text-right font-semibold">
                                Jumlah Terjual
                            </th>

                            <th class="px-4 py-3 text-right font-semibold">
                                Total Penjualan
                            </th>
                        </tr>
                    </thead>

                    <tbody
                        class="divide-y divide-gray-200 dark:divide-gray-700"
                    >
                        @forelse (
                            $laporan['produk_terlaris'] ?? []
                            as $produk
                        )
                            <tr>
                                <td class="px-4 py-3">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-4 py-3 font-medium">
                                    {{ $produk['nama_produk'] }}
                                </td>

                                <td class="px-4 py-3 text-right">
                                    {{ number_format(
                                        $produk['jumlah_terjual'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </td>

                                <td class="px-4 py-3 text-right">
                                    Rp {{ number_format(
                                        $produk['total_penjualan'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="4"
                                    class="px-4 py-8 text-center text-gray-500 dark:text-gray-400"
                                >
                                    Belum ada penjualan selesai
                                    dan terbayar yang sesuai
                                    dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Laporan menampilkan pesanan Selesai dengan
            pembayaran Berhasil. Periode menggunakan
            waktu pembayaran dalam WIB. Jika filter
            kategori atau produk digunakan, omzet dihitung
            dari item yang sesuai filter.
        </p>

    </div>
</x-filament-panels::page>
