<?php

namespace App\Filament\Admin\Pages;

use App\Models\Category;
use App\Models\Produk;
use App\Services\Laporan\LaporanPenjualan as LayananLaporanPenjualan;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Illuminate\Validation\Rule;

class LaporanPenjualan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Laporan Penjualan';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Laporan Penjualan';

    protected static string $view =
        'filament.admin.pages.laporan-penjualan';

    public string $tanggalMulai = '';

    public string $tanggalSelesai = '';

    public ?string $kategoriId = null;

    public ?string $produkId = null;

    public array $pilihanKategori = [];

    public array $pilihanProduk = [];

    public array $laporan = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    public function mount(): void
    {
        $sekarang = CarbonImmutable::now('Asia/Jakarta');

        $this->tanggalMulai = $sekarang
            ->startOfMonth()
            ->format('Y-m-d');

        $this->tanggalSelesai = $sekarang
            ->format('Y-m-d');

        $this->muatPilihanKategori();

        $this->muatPilihanProduk();

        $this->tampilkan();
    }

    private function muatPilihanKategori(): void
    {
        $this->pilihanKategori = Category::withTrashed()
            ->orderBy('name')
            ->get(['id', 'name', 'deleted_at'])
            ->mapWithKeys(function (Category $kategori): array {
                $nama = $kategori->name;

                if ($kategori->trashed()) {
                    $nama .= ' (Diarsipkan)';
                }

                return [
                    (string) $kategori->id => $nama,
                ];
            })
            ->all();
    }

    private function muatPilihanProduk(): void
    {
        $query = Produk::withTrashed();

        if (filled($this->kategoriId)) {
            $query->where(
                'category_id',
                (int) $this->kategoriId
            );
        }

        $this->pilihanProduk = $query
            ->orderBy('name')
            ->get(['id', 'name', 'deleted_at'])
            ->mapWithKeys(function (Produk $produk): array {
                $nama = $produk->name;

                if ($produk->trashed()) {
                    $nama .= ' (Diarsipkan)';
                }

                return [
                    (string) $produk->id => $nama,
                ];
            })
            ->all();
    }

    public function updatedKategoriId(): void
    {
        // Saat kategori berubah, pilihan produk
        // sebelumnya dikosongkan agar tidak bertabrakan.
        $this->produkId = null;

        $this->muatPilihanProduk();
    }

    public function tampilkan(): void
    {
        // Normalisasi pilihan "Semua".
        if ($this->kategoriId === '') {
            $this->kategoriId = null;
        }

        if ($this->produkId === '') {
            $this->produkId = null;
        }

        $aturanProduk = Rule::exists(
            'products',
            'id'
        );

        if (filled($this->kategoriId)) {
            $aturanProduk->where(
                'category_id',
                (int) $this->kategoriId
            );
        }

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
            'kategoriId' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id'),
            ],
            'produkId' => [
                'nullable',
                'integer',
                $aturanProduk,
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
            'kategoriId.exists' =>
                'Kategori tidak ditemukan.',
            'produkId.exists' =>
                'Produk tidak ditemukan pada kategori yang dipilih.',
        ]);

        $mulai = CarbonImmutable::parse(
            $this->tanggalMulai,
            'Asia/Jakarta'
        )->startOfDay();

        $selesai = CarbonImmutable::parse(
            $this->tanggalSelesai,
            'Asia/Jakarta'
        )->endOfDay();

        $kategoriId = filled($this->kategoriId)
            ? (int) $this->kategoriId
            : null;

        $produkId = filled($this->produkId)
            ? (int) $this->produkId
            : null;

        $this->laporan = app(
            LayananLaporanPenjualan::class
        )->hitung(
            $mulai,
            $selesai,
            $kategoriId,
            $produkId
        );
    }
}
