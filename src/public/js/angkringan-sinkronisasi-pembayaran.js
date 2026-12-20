(function () {
    'use strict';

    const JEDA_RETRY = 15000;
    const MAKS_RETRY = 3;

    if (
        mode !== 'pembayaran'
        || sudahBerhasil
        || statusFinal
    ) {
        return;
    }

    const storageKey =
        'angkringan:retry-pembayaran:'
        + checkUrl
        + ':'
        + body.dataset.expiresAt;

    let jadwal = null;

    let state = {
        aktif: false,
        percobaan: 0,
        terakhir: 0,
        berhenti: false
    };

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan status retry
    |--------------------------------------------------------------------------
    */

    try {
        const tersimpan = JSON.parse(
            sessionStorage.getItem(storageKey) || 'null'
        );

        if (tersimpan) {
            state = {
                ...state,
                ...tersimpan
            };
        }
    } catch (error) {
        // Tetap berjalan jika sessionStorage tidak tersedia.
    }

    function simpanState() {
        try {
            sessionStorage.setItem(
                storageKey,
                JSON.stringify(state)
            );
        } catch (error) {
            // Penyimpanan browser bersifat opsional.
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Hentikan retry
    |--------------------------------------------------------------------------
    */

    function hentikanRetry() {
        state.berhenti = true;

        if (jadwal !== null) {
            clearTimeout(jadwal);
            jadwal = null;
        }

        simpanState();
    }

    function bolehRetry() {
        return (
            state.aktif
            && !state.berhenti
            && !sudahBerhasil
            && !statusFinal
            && state.percobaan < MAKS_RETRY
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Sinkronisasi langsung ke Midtrans
    |--------------------------------------------------------------------------
    */

    async function sinkronisasiOtomatis() {
        jadwal = null;

        if (!bolehRetry() || document.hidden) {
            return;
        }

        if (busy) {
            jadwalkanRetry();
            return;
        }

        busy = true;

        checkButton.disabled = true;
        retryButton.disabled = true;

        state.percobaan++;
        state.terakhir = Date.now();

        simpanState();

        let response = null;

        try {
            response = await fetch(checkUrl, {
                method: 'POST',

                credentials: 'same-origin',

                cache: 'no-store',

                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                }
            });

            const data = await bacaJson(response);

            tampilkanStatus(data);

            if (sudahBerhasil || statusFinal) {
                hentikanRetry();
                return;
            }

        } catch (error) {

            if (
                response
                && response.status >= 400
                && response.status < 500
            ) {
                hentikanRetry();

                tampilkanPesan(
                    response.status === 429
                        ? 'Pengecekan terlalu sering. '
                          + 'Silakan coba lagi nanti.'
                        : error.message
                );

                return;
            }

            tampilkanPesan(
                'Menunggu konfirmasi pembayaran Midtrans.'
            );

        } finally {
            busy = false;

            checkButton.disabled = false;
            retryButton.disabled = false;
        }

        if (bolehRetry()) {
            jadwalkanRetry();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Penjadwalan retry
    |--------------------------------------------------------------------------
    */

    function jadwalkanRetry() {
        if (
            !bolehRetry()
            || document.hidden
            || jadwal !== null
        ) {
            return;
        }

        const jeda = Math.max(
            1000,
            JEDA_RETRY - (
                Date.now() - state.terakhir
            )
        );

        jadwal = setTimeout(
            sinkronisasiOtomatis,
            jeda
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Catat pembukaan simulator Midtrans
    |--------------------------------------------------------------------------
    */

    if (sandboxButton) {
        sandboxButton.addEventListener(
            'click',
            function (event) {

                if (
                    event.defaultPrevented
                    || !qrisMasihAktif()
                ) {
                    return;
                }

                state.aktif = true;

                simpanState();
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Customer kembali dari callback Midtrans
    |--------------------------------------------------------------------------
    */

    if (kembaliDariMidtrans) {
        state.aktif = true;
        state.terakhir = Date.now();

        simpanState();
    }

    /*
    |--------------------------------------------------------------------------
    | Customer kembali ke halaman pembayaran
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'visibilitychange',
        function () {
            if (!document.hidden) {
                jadwalkanRetry();
            }
        }
    );

    window.addEventListener(
        'pageshow',
        jadwalkanRetry
    );

    window.addEventListener(
        'focus',
        jadwalkanRetry
    );

    jadwalkanRetry();

})();
