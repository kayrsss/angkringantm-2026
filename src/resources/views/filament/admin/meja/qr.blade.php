<div class="flex flex-col items-center gap-4 text-center">

    {{-- QR CODE MEJA --}}
    <div class="rounded-lg bg-white p-4 shadow-sm">
        <img
            src="data:image/svg+xml;base64,{{ base64_encode($qrSvg) }}"
            alt="QR Code Meja {{ $meja->number }}"
            width="300"
            height="300"
        >
    </div>

    {{-- INFORMASI MEJA --}}
    <div class="space-y-2">
        <h3 class="text-lg font-semibold">
            Angkringan Teras Malam
        </h3>

        <p class="text-sm">
            Meja {{ $meja->number }}
        </p>

        <p class="text-sm text-gray-500">
            Scan QR Code untuk membuka menu.
        </p>
    </div>

    {{-- TAUTAN MENU DAN TOMBOL SALIN --}}
    <div
        class="w-full"
        x-data="{
            url: @js($urlMenu),
            pesan: '',
            berhasil: false,

            async salinTautan() {
                this.pesan = '';
                this.berhasil = false;

                try {
                    if (
                        navigator.clipboard &&
                        window.isSecureContext
                    ) {
                        await navigator.clipboard.writeText(
                            this.url
                        );
                    } else {
                        const textarea =
                            document.createElement('textarea');

                        textarea.value = this.url;
                        textarea.style.position = 'fixed';
                        textarea.style.left = '-9999px';
                        textarea.style.top = '0';

                        document.body.appendChild(textarea);

                        textarea.focus();
                        textarea.select();

                        let tersalin = false;

                        try {
                            tersalin = document.execCommand(
                                'copy'
                            );
                        } finally {
                            textarea.remove();
                        }

                        if (!tersalin) {
                            throw new Error(
                                'Gagal menyalin tautan.'
                            );
                        }
                    }

                    this.berhasil = true;
                    this.pesan = 'Tautan berhasil disalin.';
                } catch (error) {
                    this.berhasil = false;
                    this.pesan =
                        'Tautan gagal disalin. Periksa izin clipboard browser.';
                }
            }
        }"
    >
        <div
            class="flex w-full items-center gap-2 rounded-lg bg-gray-100 p-2 dark:bg-gray-800"
        >

            {{-- URL MENU RATA TENGAH --}}
            <div
                class="min-w-0 flex-1 overflow-hidden px-2 text-center"
            >
                <p
                    class="truncate text-center text-xs text-gray-700 dark:text-gray-200"
                    title="{{ $urlMenu }}"
                >
                    {{ $urlMenu }}
                </p>
            </div>

            {{-- TOMBOL SALIN TAUTAN --}}
            <button
                type="button"
                x-on:click="salinTautan()"
                title="Salin tautan menu"
                aria-label="Salin tautan menu Meja {{ $meja->number }}"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-600"
            >
                {{-- IKON SALIN --}}
                <svg
                    x-show="!berhasil"
                    xmlns="http://www.w3.org/2000/svg"
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <rect
                        x="8"
                        y="8"
                        width="13"
                        height="13"
                        rx="2"
                    />
                    <path
                        d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"
                    />
                </svg>

                {{-- IKON BERHASIL --}}
                <svg
                    x-show="berhasil"
                    x-cloak
                    xmlns="http://www.w3.org/2000/svg"
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="text-green-600"
                    aria-hidden="true"
                >
                    <path d="M20 6 9 17l-5-5" />
                </svg>
            </button>
        </div>

        {{-- NOTIFIKASI HASIL SALIN --}}
        <div
            x-show="pesan !== ''"
            x-cloak
            role="status"
            aria-live="polite"
            class="mt-3 text-center"
        >
            <p
                x-text="pesan"
                class="text-xs font-medium"
                x-bind:class="
                    berhasil
                        ? 'text-green-600 dark:text-green-400'
                        : 'text-red-600 dark:text-red-400'
                "
            ></p>
        </div>
    </div>

    {{-- STATUS MEJA --}}
    @unless($meja->is_active)
        <p class="text-sm font-semibold text-red-600">
            Meja sedang dinonaktifkan.
        </p>
    @endunless

</div>
