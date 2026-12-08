<?php

namespace App\Filament\Admin\Pages;

use App\Models\Pemasok;
use App\Services\Laporan\LaporanPembelian as LayananLaporanPembelian;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Validation\Rule;

class LaporanPembelian extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon =
        'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup =
        'Laporan';

    protected static ?string $navigationLabel =
        'Laporan Pembelian';

    protected static ?int $navigationSort = 2;

    protected static ?string $title =
        'Laporan Pembelian';

    protected static string $view =
        'filament.admin.pages.laporan-pembelian';

    public ?string $tanggalMulai = null;

    public ?string $tanggalSelesai = null;

    public ?string $pemasokId = null;

    public array $pilihanPemasok = [];

    public array $laporan = [];

    /*
     * Hak akses laporan pembelian.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    /*
     * DatePicker Filament V3.
     *
     * Format tampilan: DD/MM/YYYY.
     *
     * Data tanggal dinormalisasi sebelum
     * digunakan oleh Service laporan.
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('tanggalMulai')
                    ->label('Tanggal Mulai')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->format('Y-m-d')
                    ->weekStartsOnMonday()
                    ->closeOnDateSelection(),

                DatePicker::make('tanggalSelesai')
                    ->label('Tanggal Selesai')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->format('Y-m-d')
                    ->weekStartsOnMonday()
                    ->closeOnDateSelection(),
            ])
            ->columns(2);
    }

    /*
     * Pengaturan awal halaman.
     */
    public function mount(): void
    {
        $sekarang = CarbonImmutable::now(
            'Asia/Jakarta'
        );

        $this->tanggalMulai = $sekarang
            ->startOfMonth()
            ->format('Y-m-d');

        $this->tanggalSelesai = $sekarang
            ->format('Y-m-d');

        /*
         * Mengisi DatePicker dengan periode
         * awal laporan pembelian.
         */
        $this->form->fill([
            'tanggalMulai' => $this->tanggalMulai,
            'tanggalSelesai' => $this->tanggalSelesai,
        ]);

        $this->muatPilihanPemasok();

        $this->tampilkan();
    }

    /*
     * Mengambil pilihan Supplier.
     */
    private function muatPilihanPemasok(): void
    {
        $this->pilihanPemasok = Pemasok::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(
                function (Pemasok $pemasok): array {
                    return [
                        (string) $pemasok->id =>
                            (string) $pemasok->name,
                    ];
                }
            )
            ->all();
    }

    /*
     * Normalisasi tanggal.
     *
     * Mendukung:
     *
     * 01/11/2026
     * 2026-11-01
     * 2026-11-01 15:37:21
     *
     * Hasil akhirnya menggunakan Y-m-d.
     *
     * Tanggal yang tidak valid tetap
     * diserahkan kepada validator Laravel.
     */
    private function normalisasiTanggal(
        ?string $tanggal
    ): ?string {
        if ($tanggal === null) {
            return null;
        }

        $tanggal = trim($tanggal);

        if ($tanggal === '') {
            return '';
        }

        /*
         * Format ISO dari DatePicker Filament.
         *
         * Boleh berisi jam, menit, dan detik.
         */
        if (
            preg_match(
                '/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}):(\d{2}))?$/',
                $tanggal,
                $bagian
            ) === 1
        ) {
            $tahun = (int) $bagian[1];
            $bulan = (int) $bagian[2];
            $hari = (int) $bagian[3];

            $waktuValid = true;

            if (isset($bagian[4])) {
                $jam = (int) $bagian[4];
                $menit = (int) $bagian[5];
                $detik = (int) $bagian[6];

                $waktuValid =
                    $jam >= 0 &&
                    $jam <= 23 &&
                    $menit >= 0 &&
                    $menit <= 59 &&
                    $detik >= 0 &&
                    $detik <= 59;
            }

            if (
                checkdate($bulan, $hari, $tahun)
                && $waktuValid
            ) {
                return sprintf(
                    '%04d-%02d-%02d',
                    $tahun,
                    $bulan,
                    $hari
                );
            }

            return $tanggal;
        }

        /*
         * Format tanggal Indonesia.
         *
         * DD/MM/YYYY menjadi YYYY-MM-DD.
         */
        if (
            preg_match(
                '/^(\d{2})\/(\d{2})\/(\d{4})$/',
                $tanggal,
                $bagian
            ) === 1
        ) {
            $hari = (int) $bagian[1];
            $bulan = (int) $bagian[2];
            $tahun = (int) $bagian[3];

            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf(
                    '%04d-%02d-%02d',
                    $tahun,
                    $bulan,
                    $hari
                );
            }
        }

        /*
         * Format tidak dikenali atau
         * tanggal tidak valid.
         *
         * Biarkan validator menolaknya.
         */
        return $tanggal;
    }

    /*
     * Menghitung laporan berdasarkan filter.
     */
    public function tampilkan(): void
    {
        /*
         * Normalisasi tanggal harus dilakukan
         * sebelum validasi Laravel.
         *
         * Tidak memanggil form->getState()
         * karena dapat menjalankan validasi
         * Form sebelum normalisasi.
         */
        $this->tanggalMulai =
            $this->normalisasiTanggal(
                $this->tanggalMulai
            );

        $this->tanggalSelesai =
            $this->normalisasiTanggal(
                $this->tanggalSelesai
            );

        if ($this->pemasokId === '') {
            $this->pemasokId = null;
        }

        /*
         * Validasi filter laporan.
         */
        $this->validate([
            'tanggalMulai' => [
                'required',
                'date_format:Y-m-d',
            ],

            'tanggalSelesai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggalMulai',
            ],

            'pemasokId' => [
                'nullable',
                'integer',
                Rule::exists(
                    (new Pemasok())->getTable(),
                    'id'
                ),
            ],
        ], [
            'tanggalMulai.required' =>
                'Tanggal mulai wajib diisi.',

            'tanggalMulai.date_format' =>
                'Format tanggal mulai tidak valid.',

            'tanggalSelesai.required' =>
                'Tanggal selesai wajib diisi.',

            'tanggalSelesai.date_format' =>
                'Format tanggal selesai tidak valid.',

            'tanggalSelesai.after_or_equal' =>
                'Tanggal selesai tidak boleh sebelum tanggal mulai.',

            'pemasokId.integer' =>
                'Pilihan Supplier tidak valid.',

            'pemasokId.exists' =>
                'Supplier tidak ditemukan.',
        ]);

        /*
         * Bersihkan pesan validasi lama
         * setelah filter berhasil divalidasi.
         */
        $this->resetValidation([
            'tanggalMulai',
            'tanggalSelesai',
            'pemasokId',
        ]);

        /*
         * Zona waktu operasional Angkringan.
         */
        $mulai = CarbonImmutable::parse(
            $this->tanggalMulai,
            'Asia/Jakarta'
        )->startOfDay();

        $selesai = CarbonImmutable::parse(
            $this->tanggalSelesai,
            'Asia/Jakarta'
        )->endOfDay();

        $supplierId = filled($this->pemasokId)
            ? (int) $this->pemasokId
            : null;

        /*
         * Semua perhitungan laporan tetap
         * menggunakan Service yang sudah ada.
         */
        $this->laporan = app(
            LayananLaporanPembelian::class
        )->hitung(
            $mulai,
            $selesai,
            $supplierId
        );
    }
}
