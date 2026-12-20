(function () {
    'use strict';

    /* Cegah inisialisasi ganda saat navigasi SPA Filament. */
    if (window.angkringanSoundInitialized) {
        return;
    }

    window.angkringanSoundInitialized = true;

    /*
     * Polling 8 detik untuk mengurangi risiko 429.
     * Antrean audio tetap FIFO.
     */
    const INTERVAL_POLLING = 3000;
    const JEDA_AUDIO = 200;
    const BATAS_ANTREAN_INDIVIDU = 5;
    const BATAS_WAKTU_AUDIO = 15000;
    const BATAS_WAKTU_REQUEST = 10000;
    const JEDA_429_DEFAULT = 30000;

    const DUKUNG_TTS =
        'speechSynthesis' in window &&
        'SpeechSynthesisUtterance' in window;

    let sesi = null;
    let pemutarAktif = null;
    const cadanganRiwayat = new Map();

    /* Kontrol speaker pada navbar. */
    function elemenSpeaker() {
        return document.querySelector('[data-angkringan-sound]');
    }

    function sesiValid(aktif) {
        const elemen = elemenSpeaker();

        return Boolean(
            aktif &&
            sesi === aktif &&
            elemen &&
            elemen.dataset.userId === aktif.userId
        );
    }

    function perbaruiTombol() {
        const elemen = elemenSpeaker();

        if (!elemen) {
            return;
        }

        const tombol = elemen.querySelector(
            '[data-angkringan-sound-toggle]'
        );

        const ikonOn = elemen.querySelector('[data-sound-on]');
        const ikonOff = elemen.querySelector('[data-sound-off]');

        if (!tombol || !ikonOn || !ikonOff) {
            return;
        }

        const aktif = sesiValid(sesi);

        tombol.disabled =
            !elemen.dataset.url || !elemen.dataset.userId;

        tombol.setAttribute('aria-pressed', String(aktif));

        tombol.setAttribute(
            'aria-label',
            aktif
                ? 'Nonaktifkan suara pesanan'
                : 'Aktifkan suara pesanan'
        );

        tombol.title = tombol.getAttribute('aria-label');
        tombol.style.color = aktif ? '#C66A3D' : '#82776F';

        ikonOn.hidden = !aktif;
        ikonOff.hidden = aktif;
    }

    /* Riwayat pesanan yang sudah diumumkan. */
    function kunciRiwayat(aktif) {
        return 'angkringan:suara:riwayat:' + aktif.userId;
    }

    function bacaRiwayat(aktif) {
        let tersimpan = {};

        try {
            const nilai = JSON.parse(
                localStorage.getItem(kunciRiwayat(aktif)) || '{}'
            );

            if (
                nilai &&
                typeof nilai === 'object' &&
                !Array.isArray(nilai)
            ) {
                tersimpan = nilai;
            }
        } catch (error) {
            // Gunakan cadangan memori.
        }

        return {
            ...(cadanganRiwayat.get(aktif.userId) || {}),
            ...tersimpan
        };
    }

    function catatSudahDiputar(aktif, daftar) {
        const riwayat = bacaRiwayat(aktif);
        const sekarang = Date.now();
        const batas = sekarang - 86400000;

        for (const item of daftar) {
            riwayat[String(item.order_id)] = sekarang;
        }

        for (const id of Object.keys(riwayat)) {
            if (Number(riwayat[id]) < batas) {
                delete riwayat[id];
            }
        }

        cadanganRiwayat.set(aktif.userId, riwayat);

        try {
            localStorage.setItem(
                kunciRiwayat(aktif),
                JSON.stringify(riwayat)
            );
        } catch (error) {
            // Audio tetap berjalan.
        }
    }

    /* Hentikan audio yang sedang diputar. */
    function hentikanAudio() {
        if (pemutarAktif) {
            pemutarAktif.hentikan();
            pemutarAktif = null;
        }

        if (DUKUNG_TTS) {
            window.speechSynthesis.cancel();
        }
    }

    /* Pemutar MP3. */
    function putarMP3(alamat) {
        return new Promise((resolve) => {
            const audio = new Audio(alamat);
            audio.preload = 'auto';

            let selesai = false;

            const timeout = setTimeout(
                () => akhir(false),
                BATAS_WAKTU_AUDIO
            );

            function akhir(berhasil) {
                if (selesai) {
                    return;
                }

                selesai = true;

                clearTimeout(timeout);

                audio.onended = null;
                audio.onerror = null;

                audio.pause();
                audio.removeAttribute('src');

                if (pemutarAktif?.hentikan === hentikan) {
                    pemutarAktif = null;
                }

                resolve(berhasil);
            }

            function hentikan() {
                akhir(false);
            }

            audio.onended = () => akhir(true);
            audio.onerror = () => akhir(false);

            pemutarAktif = { hentikan };

            try {
                const hasil = audio.play();

                if (
                    hasil &&
                    typeof hasil.catch === 'function'
                ) {
                    hasil.catch(() => akhir(false));
                }
            } catch (error) {
                akhir(false);
            }
        });
    }

    /* TTS cadangan untuk meja tanpa MP3 atau pengumuman gabungan. */
    function ucapkan(teks) {
        if (!DUKUNG_TTS) {
            return Promise.resolve(false);
        }

        return new Promise((resolve) => {
            const suara = new SpeechSynthesisUtterance(teks);

            suara.lang = 'id-ID';
            suara.rate = 1.05;
            suara.pitch = 1;

            const tersedia = window.speechSynthesis.getVoices();

            const pilihan = tersedia.find(
                item => item.lang.toLowerCase() === 'id-id'
            ) || tersedia.find(
                item => item.lang.toLowerCase().startsWith('id')
            );

            if (pilihan) {
                suara.voice = pilihan;
            }

            let selesai = false;

            const timeout = setTimeout(
                () => akhir(false),
                BATAS_WAKTU_AUDIO
            );

            function akhir(berhasil) {
                if (selesai) {
                    return;
                }

                selesai = true;
                clearTimeout(timeout);

                suara.onend = null;
                suara.onerror = null;

                if (!berhasil) {
                    window.speechSynthesis.cancel();
                }

                if (pemutarAktif?.hentikan === hentikan) {
                    pemutarAktif = null;
                }

                resolve(berhasil);
            }

            function hentikan() {
                akhir(false);
            }

            suara.onend = () => akhir(true);
            suara.onerror = () => akhir(false);

            pemutarAktif = { hentikan };

            try {
                window.speechSynthesis.speak(suara);
            } catch (error) {
                akhir(false);
            }
        });
    }

    /* Bunyi cengkring. */
    async function putarCengkring(aktif) {
        if (!sesiValid(aktif)) {
            return;
        }

        await putarMP3(
            '/audio/cengkring-preview-angkringan.mp3'
        );

        // Jika cengkring tidak tersedia,
        // suara pesanan tetap dilanjutkan.
    }

    /* Pilih suara Mizani berdasarkan nomor meja. */
    async function umumkanMeja(aktif, item) {
        if (!sesiValid(aktif)) {
            return false;
        }

        await putarCengkring(aktif);

        if (!sesiValid(aktif)) {
            return false;
        }

        const meja = String(
            item.table_number ?? ''
        ).trim();

        const angka = Number(meja);

        const adaMP3 =
            /^\d+$/.test(meja) &&
            angka >= 1 &&
            angka <= 10;

        if (adaMP3) {
            const berhasil = await putarMP3(
                '/audio/pesanan/pesanan-meja-' +
                angka +
                '.mp3'
            );

            if (berhasil) {
                return true;
            }
        }

        // Nomor meja di luar 1–10 menggunakan TTS cadangan.
        if (!sesiValid(aktif)) {
            return false;
        }

        return ucapkan(
            meja
                ? 'Pesanan meja ' + meja + ' masuk.'
                : 'Ada pesanan baru masuk.'
        );
    }

    /* Urutkan berdasarkan waktu asli pesanan dibuat. */
    function daftarBaru(aktif, antrean) {
        const sudah = bacaRiwayat(aktif);
        const unik = new Map();

        for (const item of antrean) {
            const id = String(item.order_id ?? '');

            if (!id || id === '0') {
                continue;
            }

            if (
                sudah[id] ||
                aktif.notifikasiAwal.has(id)
            ) {
                continue;
            }

            if (
                Number(item.created_timestamp) <
                aktif.mulai
            ) {
                continue;
            }

            unik.set(id, item);
        }

        return [...unik.values()].sort(
            (a, b) =>
                Number(
                    a.order_created_timestamp ?? a.paid_timestamp
                ) -
                Number(
                    b.order_created_timestamp ?? b.paid_timestamp
                ) ||
                Number(a.paid_timestamp) -
                Number(b.paid_timestamp) ||
                Number(a.order_id) -
                Number(b.order_id)
        );
    }

    function jeda(ms) {
        return new Promise(
            resolve => setTimeout(resolve, ms)
        );
    }

    /* Audio Queue FIFO. */
    async function jalankanAntrean(aktif, antrean) {
        const daftar = daftarBaru(aktif, antrean);

        if (!daftar.length || !sesiValid(aktif)) {
            return;
        }

        // Lebih dari 5 pesanan baru: pengumuman gabungan.
        if (daftar.length > BATAS_ANTREAN_INDIVIDU) {
            await putarCengkring(aktif);

            if (!sesiValid(aktif)) {
                return;
            }

            const berhasil = await ucapkan(
                'Ada ' +
                daftar.length +
                ' pesanan baru masuk.'
            );

            if (berhasil && sesiValid(aktif)) {
                catatSudahDiputar(aktif, daftar);
            } else if (sesiValid(aktif)) {
                nonaktifkan();
            }

            return;
        }

        // 1–5 pesanan: cengkring + Mizani satu per satu.
        for (const item of daftar) {
            if (!sesiValid(aktif)) {
                return;
            }

            // Cegah pengumuman ulang dari tab lain.
            if (
                bacaRiwayat(aktif)[
                    String(item.order_id)
                ]
            ) {
                continue;
            }

            const berhasil = await umumkanMeja(
                aktif,
                item
            );

            if (!berhasil) {
                if (sesiValid(aktif)) {
                    nonaktifkan();
                }

                return;
            }

            if (!sesiValid(aktif)) {
                return;
            }

            catatSudahDiputar(aktif, [item]);

            await jeda(JEDA_AUDIO);
        }
    }

    /*
     * Hormati Retry-After dari server ketika terjadi 429.
     * Jika server tidak memberikan Retry-After,
     * gunakan jeda cadangan.
     */
    function jedaSetelah429(response) {
        const retryAfter = response.headers.get(
            'Retry-After'
        );

        let jedaMs = JEDA_429_DEFAULT;

        if (retryAfter) {
            const detik = Number(retryAfter);

            if (
                Number.isFinite(detik) &&
                detik >= 0
            ) {
                jedaMs = detik * 1000;
            } else {
                const batas = Date.parse(retryAfter);

                if (Number.isFinite(batas)) {
                    jedaMs = Math.max(
                        0,
                        batas - Date.now()
                    );
                }
            }
        }

        return Math.max(
            INTERVAL_POLLING,
            jedaMs
        );
    }

    /* Ambil notifikasi pembayaran dari Laravel. */
    async function ambilNotifikasi(aktif) {
        const controller = new AbortController();

        const timeout = setTimeout(
            () => controller.abort(),
            BATAS_WAKTU_REQUEST
        );

        let data;

        try {
            const response = await fetch(
                aktif.url,
                {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: controller.signal,
                    headers: {
                        Accept: 'application/json'
                    }
                }
            );

            if (
                response.status === 401 ||
                response.status === 403
            ) {
                if (sesiValid(aktif)) {
                    nonaktifkan();
                }

                return;
            }

            if (response.status === 429) {
                aktif.tundaSampai =
                    Date.now() +
                    jedaSetelah429(response);

                return;
            }

            if (!response.ok) {
                return;
            }

            data = await response.json();

        } finally {
            /*
             * Timeout hanya berlaku untuk request.
             * Tidak berjalan selama antrean audio
             * diputar.
             */
            clearTimeout(timeout);
        }

        if (!sesiValid(aktif)) {
            return;
        }

        const antrean = Array.isArray(data.antrean)
            ? data.antrean
            : [];

        /*
         * Abaikan notifikasi yang sudah ada
         * sebelum speaker diaktifkan.
         */
        if (!aktif.siap) {
            aktif.notifikasiAwal = new Set(
                antrean.map(
                    item => String(item.order_id)
                )
            );

            aktif.mulai =
                Number(data.server_timestamp) ||
                Math.floor(Date.now() / 1000);

            aktif.siap = true;

            return;
        }

        await jalankanAntrean(
            aktif,
            antrean
        );
    }

    /* Polling dan pencegahan tab ganda. */
    async function polling() {
        const aktif = sesi;

        if (
            !sesiValid(aktif) ||
            aktif.busy ||
            Date.now() < aktif.tundaSampai
        ) {
            return;
        }

        aktif.busy = true;

        try {
            if (navigator.locks?.request) {
                await navigator.locks.request(
                    'angkringan-audio:' + aktif.userId,
                    {
                        ifAvailable: true
                    },
                    async lock => {
                        if (
                            lock &&
                            sesiValid(aktif)
                        ) {
                            await ambilNotifikasi(
                                aktif
                            );
                        }
                    }
                );
            } else if (!document.hidden) {
                // Fallback untuk browser tanpa Web Locks.
                await ambilNotifikasi(aktif);
            }

        } catch (error) {
            if (error?.name === 'AbortError') {
                console.warn(
                    'Request notifikasi melewati 10 detik.'
                );
            } else {
                console.warn(
                    'Gagal memperbarui suara pesanan:',
                    error
                );
            }

        } finally {
            aktif.busy = false;
        }
    }

    /* Aktifkan dan nonaktifkan speaker. */
    function nonaktifkan() {
        sesi = null;

        hentikanAudio();
        perbaruiTombol();
    }

    async function aktifkan(elemen) {
        if (
            !elemen?.dataset.url ||
            !elemen.dataset.userId
        ) {
            return;
        }

        const aktif = {
            userId: elemen.dataset.userId,
            url: elemen.dataset.url,
            siap: false,
            busy: true,
            mulai: 0,
            tundaSampai: 0,
            notifikasiAwal: new Set()
        };

        sesi = aktif;

        perbaruiTombol();

        // Konfirmasi saat speaker diaktifkan.
        await ucapkan(
            'Suara pesanan aktif.'
        );

        if (!sesiValid(aktif)) {
            return;
        }

        aktif.busy = false;

        await polling();
    }

    /* Event navbar. */
    document.addEventListener(
        'click',
        event => {
            const tombol = event.target.closest?.(
                '[data-angkringan-sound-toggle]'
            );

            if (
                !tombol ||
                tombol.disabled
            ) {
                return;
            }

            if (sesiValid(sesi)) {
                nonaktifkan();
            } else {
                aktifkan(
                    elemenSpeaker()
                );
            }
        }
    );

    /* Navigasi SPA Filament. */
    function inisialisasi() {
        if (
            sesi &&
            !sesiValid(sesi)
        ) {
            nonaktifkan();
        }

        perbaruiTombol();
    }

    document.addEventListener(
        'livewire:navigated',
        inisialisasi
    );

    document.addEventListener(
        'DOMContentLoaded',
        inisialisasi
    );

    setInterval(
        polling,
        INTERVAL_POLLING
    );

    inisialisasi();
})();
