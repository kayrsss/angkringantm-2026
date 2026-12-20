@php
    $pengguna = \Filament\Facades\Filament::auth()->user();
@endphp

@if (
    $pengguna instanceof \App\Models\User
    && $pengguna->hasAnyRole([
        'Super Admin',
        'super_admin',
        'admin_kasir',
    ])
)
    <div
        data-angkringan-sound
        data-user-id="{{ $pengguna->getKey() }}"
        data-url="{{ route('admin.notifikasi-suara') }}"
        style="display: inline-flex; align-items: center;"
    >
        <button
            type="button"
            data-angkringan-sound-toggle
            aria-label="Aktifkan suara pesanan"
            aria-pressed="false"
            title="Aktifkan suara pesanan"
            disabled
            style="
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 36px;
                height: 36px;
                border: 0;
                border-radius: 8px;
                background: transparent;
                color: #82776F;
                cursor: pointer;
            "
        >
            <span data-sound-off>
                <x-filament::icon
                    icon="heroicon-o-speaker-x-mark"
                    class="h-5 w-5"
                />
            </span>

            <span data-sound-on hidden>
                <x-filament::icon
                    icon="heroicon-o-speaker-wave"
                    class="h-5 w-5"
                />
            </span>
        </button>
    </div>

    <script
        src="{{ asset('js/angkringan-notifikasi-suara.js') }}?v=4"
        data-navigate-once
    ></script>
@endif
