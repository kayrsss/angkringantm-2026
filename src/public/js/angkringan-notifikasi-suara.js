(function () {
    'use strict';

    if (window.angkringanSoundInitialized) return;
    window.angkringanSoundInitialized = true;

    const INTERVAL_POLLING = 3000;
    const JEDA_AUDIO = 200;
    const BATAS_ANTREAN_INDIVIDU = 5;
    const BATAS_WAKTU_AUDIO = 15000;
    const BATAS_WAKTU_REQUEST = 10000;
    const JEDA_429_DEFAULT = 30000;
    const JEDA_GAGAL_AUDIO = 15000;
    const KUNCI_SESI_SPEAKER = 'angkringan:suara:sesi';

    const DUKUNG_TTS =
        'speechSynthesis' in window &&
        'SpeechSynthesisUtterance' in window;

    const KelasAudioContext =
        window.AudioContext || window.webkitAudioContext;

    let sesi = null;
    let pemutarAktif = null;
    let konteksAudio = null;

    const bufferAudio = new Map();
    const cadanganRiwayat = new Map();

    function elemenSpeaker() {
        return document.querySelector(
            '[data-angkringan-sound]'
        );
    }

    function sesiValid(aktif) {
        if (!aktif || sesi !== aktif) {
            return false;
        }

        const elemen = elemenSpeaker();

        return !elemen ||
            elemen.dataset.userId === aktif.userId;
    }

    // PENYIMPANAN SESI SPEAKER
    function simpanSesiSpeaker(aktif) {
        try {
            sessionStorage.setItem(
                KUNCI_SESI_SPEAKER,
                JSON.stringify({
                    userId: aktif.userId,
                    mulai: aktif.mulai,
                    siap: aktif.siap,
                    notifikasiAwal: [
                        ...aktif.notifikasiAwal
                    ],
                })
            );
        } catch (error) {
            console.warn(
                'Gagal menyimpan sesi speaker:',
                error
            );
        }
    }

    function bacaSesiSpeaker() {
        try {
            const raw = sessionStorage.getItem(
                KUNCI_SESI_SPEAKER
            );

            if (!raw) {
                return null;
            }

            const data = JSON.parse(raw);

            if (
                !data ||
                typeof data !== 'object' ||
                !data.userId
            ) {
                return null;
            }

            return {
                userId: String(data.userId),
                mulai: Number.isFinite(
                    Number(data.mulai)
                )
                    ? Number(data.mulai)
                    : 0,
                siap: data.siap === true,
                notifikasiAwal: Array.isArray(
                    data.notifikasiAwal
                )
                    ? data.notifikasiAwal.map(String)
                    : [],
            };
        } catch (error) {
            return null;
        }
    }

    function hapusSesiSpeaker() {
        try {
            sessionStorage.removeItem(
                KUNCI_SESI_SPEAKER
            );
        } catch (error) {
            console.warn(
                'Gagal menghapus sesi speaker:',
                error
            );
        }
    }

    // TAMPILAN TOMBOL SPEAKER
    function perbaruiTombol() {
        const elemen = elemenSpeaker();

        if (!elemen) {
            return;
        }

        const tombol = elemen.querySelector(
            '[data-angkringan-sound-toggle]'
        );

        const ikonOn = elemen.querySelector(
            '[data-sound-on]'
        );

        const ikonOff = elemen.querySelector(
            '[data-sound-off]'
        );

        if (!tombol || !ikonOn || !ikonOff) {
            return;
        }

        const aktif =
            sesiValid(sesi) &&
            sesi.audioSiap;

        const perluKetuk =
            sesiValid(sesi) &&
            !sesi.audioSiap;

        const label = aktif
            ? 'Nonaktifkan suara pesanan'
            : perluKetuk
                ? 'Ketuk untuk mengizinkan suara pesanan'
                : 'Aktifkan suara pesanan';

        tombol.disabled =
            !elemen.dataset.url ||
            !elemen.dataset.userId;

        tombol.setAttribute(
            'aria-pressed',
            String(Boolean(aktif))
        );

        tombol.setAttribute(
            'aria-label',
            label
        );

        tombol.title = label;

        tombol.style.color = aktif
            ? '#C66A3D'
            : '#82776F';

        ikonOn.hidden = !aktif;
        ikonOff.hidden = Boolean(aktif);
    }

    // RIWAYAT PESANAN
    function kunciRiwayat(aktif) {
        return (
            'angkringan:suara:riwayat:' +
            aktif.userId
        );
    }

    function bacaRiwayat(aktif) {
        let tersimpan = {};

        try {
            const nilai = JSON.parse(
                localStorage.getItem(
                    kunciRiwayat(aktif)
                ) || '{}'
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
            ...(cadanganRiwayat.get(
                aktif.userId
            ) || {}),
            ...tersimpan,
        };
    }

    function catatSudahDiputar(
        aktif,
        daftar
    ) {
        const riwayat = bacaRiwayat(aktif);
        const sekarang = Date.now();
        const batas = sekarang - 86400000;

        for (const item of daftar) {
            riwayat[
                String(item.order_id)
            ] = sekarang;
        }

        for (const id of Object.keys(
            riwayat
        )) {
            if (
                Number(riwayat[id]) < batas
            ) {
                delete riwayat[id];
            }
        }

        cadanganRiwayat.set(
            aktif.userId,
            riwayat
        );

        try {
            localStorage.setItem(
                kunciRiwayat(aktif),
                JSON.stringify(riwayat)
            );
        } catch (error) {
            // Audio tetap berjalan.
        }
    }

    // HENTIKAN AUDIO
    function hentikanAudio() {
        if (pemutarAktif) {
            pemutarAktif.hentikan();
            pemutarAktif = null;
        }

        if (DUKUNG_TTS) {
            window.speechSynthesis.cancel();
        }
    }

    // WEB AUDIO API
    // Dipanggil langsung saat tombol speaker diklik.
    function izinkanMesinAudio() {
        if (!KelasAudioContext) {
            return Promise.resolve(true);
        }

        try {
            if (
                !konteksAudio ||
                konteksAudio.state === 'closed'
            ) {
                konteksAudio =
                    new KelasAudioContext();

                bufferAudio.clear();
            }

            if (
                konteksAudio.state === 'running'
            ) {
                return Promise.resolve(true);
            }

            const proses =
                konteksAudio.resume();

            return Promise.resolve(proses)
                .then(
                    () =>
                        konteksAudio.state ===
                        'running'
                )
                .catch((error) => {
                    console.warn(
                        'Izin audio browser belum tersedia:',
                        error
                    );

                    return false;
                });
        } catch (error) {
            console.warn(
                'Gagal mengaktifkan mesin audio:',
                error
            );

            return Promise.resolve(false);
        }
    }

    // CACHE MP3 DALAM MEMORI
    function dapatkanBuffer(alamat) {
        if (!bufferAudio.has(alamat)) {
            const proses = fetch(
                alamat,
                {
                    credentials: 'same-origin',
                }
            )
                .then((response) => {
                    if (!response.ok) {
                        throw new Error(
                            'HTTP ' +
                            response.status +
                            ': ' +
                            alamat
                        );
                    }

                    return response.arrayBuffer();
                })
                .then((arrayBuffer) =>
                    konteksAudio.decodeAudioData(
                        arrayBuffer
                    )
                );

            bufferAudio.set(
                alamat,
                proses
            );

            proses.catch(() => {
                bufferAudio.delete(alamat);
            });
        }

        return bufferAudio.get(alamat);
    }

    // PUTAR MP3 DENGAN AUDIOCONTEXT
    async function putarMP3(alamat) {
        if (
            !konteksAudio ||
            konteksAudio.state !== 'running'
        ) {
            console.warn(
                'Mesin audio belum aktif:',
                alamat
            );

            return false;
        }

        let buffer;

        try {
            buffer = await dapatkanBuffer(
                alamat
            );
        } catch (error) {
            console.warn(
                'Gagal memuat MP3:',
                alamat,
                error
            );

            return false;
        }

        if (
            konteksAudio.state !== 'running'
        ) {
            return false;
        }

        return new Promise((resolve) => {
            const sumber =
                konteksAudio.createBufferSource();

            sumber.buffer = buffer;

            sumber.connect(
                konteksAudio.destination
            );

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

                sumber.onended = null;

                try {
                    sumber.stop();
                } catch (error) {
                    // Sumber sudah selesai.
                }

                sumber.disconnect();

                if (
                    pemutarAktif?.hentikan ===
                    hentikan
                ) {
                    pemutarAktif = null;
                }

                resolve(berhasil);
            }

            function hentikan() {
                akhir(false);
            }

            sumber.onended = () => {
                akhir(true);
            };

            pemutarAktif = {
                hentikan,
            };

            try {
                sumber.start(0);
            } catch (error) {
                console.warn(
                    'Gagal memulai MP3:',
                    error
                );

                akhir(false);
            }
        });
    }

    // TEXT TO SPEECH CADANGAN
    function ucapkan(teks) {
        if (!DUKUNG_TTS) {
            return Promise.resolve(false);
        }

        return new Promise((resolve) => {
            const suara =
                new SpeechSynthesisUtterance(
                    teks
                );

            suara.lang = 'id-ID';
            suara.rate = 1.05;
            suara.pitch = 1;

            const suaraTersedia =
                window.speechSynthesis.getVoices();

            const pilihan =
                suaraTersedia.find(
                    (item) =>
                        item.lang.toLowerCase() ===
                        'id-id'
                ) ||
                suaraTersedia.find(
                    (item) =>
                        item.lang
                            .toLowerCase()
                            .startsWith('id')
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

                if (
                    pemutarAktif?.hentikan ===
                    hentikan
                ) {
                    pemutarAktif = null;
                }

                resolve(berhasil);
            }

            function hentikan() {
                akhir(false);
            }

            suara.onend = () => {
                akhir(true);
            };

            suara.onerror = () => {
                akhir(false);
            };

            pemutarAktif = {
                hentikan,
            };

            try {
                window.speechSynthesis.speak(
                    suara
                );
            } catch (error) {
                akhir(false);
            }
        });
    }

    // SUARA CENGKRING
    async function putarCengkring(aktif) {
        if (!sesiValid(aktif)) {
            return false;
        }

        return putarMP3(
            '/audio/cengkring-preview-angkringan.mp3'
        );
    }

    // SUARA MIZANI BERDASARKAN NOMOR MEJA
    async function umumkanMeja(
        aktif,
        item
    ) {
        if (!sesiValid(aktif)) {
            return false;
        }

        const cengkringBerhasil =
            await putarCengkring(aktif);

        if (!sesiValid(aktif)) {
            return false;
        }

        if (!cengkringBerhasil) {
            console.warn(
                'Cengkring tidak berhasil diputar.'
            );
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

        if (!sesiValid(aktif)) {
            return false;
        }

        return ucapkan(
            meja
                ? 'Pesanan meja ' +
                    meja +
                    ' masuk.'
                : 'Ada pesanan baru masuk.'
        );
    }

    // FILTER DAN URUTKAN PESANAN BARU
    function daftarBaru(
        aktif,
        antrean
    ) {
        const sudah = bacaRiwayat(aktif);
        const unik = new Map();

        for (const item of antrean) {
            const id = String(
                item.order_id ?? ''
            );

            if (
                !id ||
                id === '0' ||
                sudah[id] ||
                aktif.notifikasiAwal.has(id)
            ) {
                continue;
            }

            if (
                Number(
                    item.created_timestamp
                ) < aktif.mulai
            ) {
                continue;
            }

            unik.set(id, item);
        }

        return [...unik.values()].sort(
            (a, b) =>
                Number(
                    a.order_created_timestamp ??
                    a.paid_timestamp
                ) -
                Number(
                    b.order_created_timestamp ??
                    b.paid_timestamp
                ) ||
                Number(a.paid_timestamp) -
                Number(b.paid_timestamp) ||
                Number(a.order_id) -
                Number(b.order_id)
        );
    }

    function jeda(ms) {
        return new Promise(
            (resolve) =>
                setTimeout(resolve, ms)
        );
    }

    // ANTREAN AUDIO FIFO
    async function jalankanAntrean(
        aktif,
        antrean
    ) {
        const daftar = daftarBaru(
            aktif,
            antrean
        );

        if (
            !daftar.length ||
            !sesiValid(aktif)
        ) {
            return;
        }

        // Lebih dari 5 pesanan:
        // pengumuman gabungan.
        if (
            daftar.length >
            BATAS_ANTREAN_INDIVIDU
        ) {
            await putarCengkring(aktif);

            if (!sesiValid(aktif)) {
                return;
            }

            const berhasil =
                await ucapkan(
                    'Ada ' +
                    daftar.length +
                    ' pesanan baru masuk.'
                );

            if (
                berhasil &&
                sesiValid(aktif)
            ) {
                catatSudahDiputar(
                    aktif,
                    daftar
                );
            } else if (
                sesiValid(aktif)
            ) {
                aktif.tundaSampai =
                    Date.now() +
                    JEDA_GAGAL_AUDIO;

                console.warn(
                    'Pengumuman gabungan gagal. ' +
                    'Speaker tetap aktif.'
                );
            }

            return;
        }

        // 1 sampai 5 pesanan:
        // dimainkan satu per satu.
        for (const item of daftar) {
            if (!sesiValid(aktif)) {
                return;
            }

            if (
                bacaRiwayat(aktif)[
                    String(item.order_id)
                ]
            ) {
                continue;
            }

            const berhasil =
                await umumkanMeja(
                    aktif,
                    item
                );

            if (!berhasil) {
                aktif.tundaSampai =
                    Date.now() +
                    JEDA_GAGAL_AUDIO;

                console.warn(
                    'Audio pesanan gagal. ' +
                    'Speaker tetap aktif.'
                );

                return;
            }

            if (!sesiValid(aktif)) {
                return;
            }

            catatSudahDiputar(
                aktif,
                [item]
            );

            await jeda(JEDA_AUDIO);
        }
    }

    // PENANGANAN HTTP 429
    function jedaSetelah429(response) {
        const retryAfter =
            response.headers.get(
                'Retry-After'
            );

        let jedaMs = JEDA_429_DEFAULT;

        if (retryAfter) {
            const detik = Number(
                retryAfter
            );

            if (
                Number.isFinite(detik) &&
                detik >= 0
            ) {
                jedaMs = detik * 1000;
            } else {
                const batas =
                    Date.parse(retryAfter);

                if (
                    Number.isFinite(batas)
                ) {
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

    // AMBIL NOTIFIKASI SERVER
    async function ambilNotifikasi(aktif) {
        const controller =
            new AbortController();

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
                    signal:
                        controller.signal,
                    headers: {
                        Accept:
                            'application/json',
                    },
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

            if (
                response.status === 429
            ) {
                aktif.tundaSampai =
                    Date.now() +
                    jedaSetelah429(
                        response
                    );

                return;
            }

            if (!response.ok) {
                console.warn(
                    'Notifikasi HTTP',
                    response.status
                );

                return;
            }

            data = await response.json();
        } finally {
            clearTimeout(timeout);
        }

        if (!sesiValid(aktif)) {
            return;
        }

        const antrean = Array.isArray(
            data.antrean
        )
            ? data.antrean
            : [];

        // Polling awal:
        // abaikan pesanan lama.
        if (!aktif.siap) {
            aktif.notifikasiAwal = new Set(
                antrean.map(
                    (item) =>
                        String(item.order_id)
                )
            );

            aktif.mulai =
                Number(
                    data.server_timestamp
                ) ||
                Math.floor(
                    Date.now() / 1000
                );

            aktif.siap = true;

            simpanSesiSpeaker(aktif);

            return;
        }

        await jalankanAntrean(
            aktif,
            antrean
        );
    }

    // POLLING SETIAP 3 DETIK
    async function polling() {
        const aktif = sesi;

        if (
            !sesiValid(aktif) ||
            !aktif.audioSiap ||
            aktif.busy ||
            Date.now() <
                aktif.tundaSampai
        ) {
            return;
        }

        if (
            konteksAudio &&
            konteksAudio.state !== 'running'
        ) {
            aktif.audioSiap = false;

            perbaruiTombol();

            return;
        }

        aktif.busy = true;

        try {
            // Cegah audio bertabrakan
            // antar-tab pada browser
            // yang mendukung Web Locks.
            if (
                navigator.locks?.request
            ) {
                await navigator.locks.request(
                    'angkringan-audio:' +
                    aktif.userId,
                    {
                        ifAvailable: true,
                    },
                    async (lock) => {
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
            } else if (
                !document.hidden
            ) {
                await ambilNotifikasi(
                    aktif
                );
            }
        } catch (error) {
            if (
                error?.name ===
                'AbortError'
            ) {
                console.warn(
                    'Request notifikasi ' +
                    'melewati 10 detik.'
                );
            } else {
                console.warn(
                    'Gagal memperbarui ' +
                    'suara pesanan:',
                    error
                );
            }
        } finally {
            aktif.busy = false;
        }
    }

    // NONAKTIFKAN SPEAKER
    function nonaktifkan() {
        sesi = null;

        hapusSesiSpeaker();
        hentikanAudio();
        perbaruiTombol();
    }

    // MEMBUAT SESI SPEAKER
    function buatSesi(elemen) {
        return {
            userId:
                elemen.dataset.userId,
            url:
                elemen.dataset.url,
            audioSiap: false,
            siap: false,
            busy: false,
            mulai: 0,
            tundaSampai: 0,
            notifikasiAwal: new Set(),
        };
    }

    // AKTIFKAN SPEAKER
    function aktifkan(
        elemen,
        pulihkan = false
    ) {
        if (
            !elemen?.dataset.url ||
            !elemen.dataset.userId
        ) {
            return;
        }

        const aktif =
            pulihkan && sesiValid(sesi)
                ? sesi
                : buatSesi(elemen);

        if (
            !pulihkan ||
            !sesiValid(sesi)
        ) {
            aktif.mulai =
                Math.floor(
                    Date.now() / 1000
                );

            sesi = aktif;
        }

        aktif.busy = true;

        simpanSesiSpeaker(aktif);
        perbaruiTombol();

        // Kedua fungsi dipanggil
        // dalam interaksi klik pengguna.
        const izinPromise =
            izinkanMesinAudio();

        const suaraPromise =
            ucapkan(
                'Suara pesanan aktif.'
            );

        void Promise.all([
            izinPromise,
            suaraPromise
        ]).then(([izin]) => {
            if (!sesiValid(aktif)) {
                return;
            }

            aktif.audioSiap =
                Boolean(izin);

            aktif.busy = false;

            perbaruiTombol();

            if (aktif.audioSiap) {
                void polling();
            }
        });
    }

    // NAVIGASI DAN PEMULIHAN SESI
    function inisialisasi() {
        const elemen = elemenSpeaker();

        if (!elemen) {
            return;
        }

        if (
            sesi &&
            sesi.userId !==
                elemen.dataset.userId
        ) {
            nonaktifkan();

            return;
        }

        // Navigasi SPA:
        // pertahankan sesi lama.
        if (sesi) {
            sesi.url =
                elemen.dataset.url;

            perbaruiTombol();

            return;
        }

        // Reload:
        // baca status dari sessionStorage.
        const tersimpan =
            bacaSesiSpeaker();

        if (tersimpan) {
            if (
                tersimpan.userId !==
                elemen.dataset.userId
            ) {
                hapusSesiSpeaker();
            } else {
                const aktif =
                    buatSesi(elemen);

                aktif.mulai =
                    tersimpan.mulai;

                aktif.siap =
                    tersimpan.siap;

                aktif.notifikasiAwal =
                    new Set(
                        tersimpan.notifikasiAwal
                    );

                sesi = aktif;

                // Safari dapat meminta
                // ketukan ulang setelah reload.
                // Jangan tampilkan oranye
                // sebelum mesin audio siap.
                void izinkanMesinAudio()
                    .then((izin) => {
                        if (!sesiValid(aktif)) {
                            return;
                        }

                        aktif.audioSiap =
                            Boolean(izin);

                        perbaruiTombol();

                        if (aktif.audioSiap) {
                            void polling();
                        }
                    });
            }
        }

        perbaruiTombol();
    }

    // EVENT KLIK SPEAKER
    document.addEventListener(
        'click',
        (event) => {
            const tombol =
                event.target.closest?.(
                    '[data-angkringan-sound-toggle]'
                );

            if (
                !tombol ||
                tombol.disabled
            ) {
                return;
            }

            if (
                sesiValid(sesi) &&
                sesi.audioSiap
            ) {
                nonaktifkan();
            } else {
                aktifkan(
                    elemenSpeaker(),
                    Boolean(
                        sesiValid(sesi)
                    )
                );
            }
        }
    );

    // NAVIGASI SPA FILAMENT
    document.addEventListener(
        'livewire:navigated',
        inisialisasi
    );

    // HALAMAN PERTAMA
    document.addEventListener(
        'DOMContentLoaded',
        inisialisasi
    );

    // BROWSER HP KEMBALI AKTIF
    document.addEventListener(
        'visibilitychange',
        () => {
            if (!document.hidden) {
                inisialisasi();

                if (
                    sesiValid(sesi) &&
                    !sesi.audioSiap
                ) {
                    const aktif = sesi;

                    void izinkanMesinAudio()
                        .then((izin) => {
                            if (
                                !sesiValid(aktif)
                            ) {
                                return;
                            }

                            aktif.audioSiap =
                                Boolean(izin);

                            perbaruiTombol();

                            if (izin) {
                                void polling();
                            }
                        });
                } else {
                    void polling();
                }
            }
        }
    );

    // RESTORE BACK/FORWARD CACHE
    window.addEventListener(
        'pageshow',
        () => {
            inisialisasi();
            void polling();
        }
    );

    // POLLING 3 DETIK
    setInterval(
        polling,
        INTERVAL_POLLING
    );

    // INISIALISASI AWAL
    inisialisasi();
})();
