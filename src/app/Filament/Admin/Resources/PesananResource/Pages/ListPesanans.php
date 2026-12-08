<?php

namespace App\Filament\Admin\Resources\PesananResource\Pages;

use App\Filament\Admin\Resources\PesananResource;
use App\Models\Pesanan;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListPesanans extends ListRecords
{
    /*
    |--------------------------------------------------------------------------
    | RESOURCE
    |--------------------------------------------------------------------------
    */

    protected static string $resource = PesananResource::class;

    /*
    |--------------------------------------------------------------------------
    | JUDUL HALAMAN
    |--------------------------------------------------------------------------
    */

    public function getTitle(): string
    {
        return 'Manajemen Pesanan';
    }

    /*
    |--------------------------------------------------------------------------
    | DESKRIPSI HALAMAN
    |--------------------------------------------------------------------------
    */

    public function getSubheading(): ?string
    {
        return 'Pantau pembayaran, kelola antrean, dan proses pesanan pelanggan Angkringan Teras Malam.';
    }

    /*
    |--------------------------------------------------------------------------
    | TAB STATUS PESANAN
    |--------------------------------------------------------------------------
    |
    | Tab hanya memfilter tampilan tabel.
    |
    | Tidak mengubah:
    | - Data pesanan
    | - Status pembayaran
    | - Alur perubahan status
    | - Stok produk
    | - Audit trail
    |
    */

    public function getTabs(): array
    {
        return [

            /*
             * Semua pesanan tanpa pembatasan status.
             */
            'semua' => Tab::make('Semua Pesanan'),

            /*
             * Pesanan yang masih menunggu QRIS.
             */
            'menunggu_pembayaran' => Tab::make(
                'Menunggu Pembayaran'
            )
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where(
                            'status',
                            Pesanan::MENUNGGU_PEMBAYARAN
                        )
                ),

            /*
             * Pesanan yang sudah dibayar
             * dan sedang ditangani kasir.
             */
            'aktif' => Tab::make('Pesanan Aktif')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->whereIn(
                            'status',
                            [
                                Pesanan::DIBUAT,
                                Pesanan::DITERIMA,
                                Pesanan::DIPROSES,
                            ]
                        )
                ),

            /*
             * Pesanan yang sudah selesai.
             */
            'selesai' => Tab::make('Selesai')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where(
                            'status',
                            Pesanan::SELESAI
                        )
                ),

            /*
             * Pesanan yang dibatalkan
             * atau kedaluwarsa.
             */
            'berakhir' => Tab::make(
                'Dibatalkan / Kedaluwarsa'
            )
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->whereIn(
                            'status',
                            [
                                Pesanan::DIBATALKAN,
                                Pesanan::KEDALUWARSA,
                            ]
                        )
                ),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PENGATURAN TAMPILAN TABEL
    |--------------------------------------------------------------------------
    |
    | Tabel, kolom, aksi, dan filter dari
    | PesananResource tetap digunakan.
    |
    */

    public function table(Table $table): Table
    {
        return parent::table($table)

            /*
             * Tampilan saat tidak ada pesanan
             * yang sesuai dengan tab/filter.
             */
            ->emptyStateHeading(
                'Tidak Ada Pesanan'
            )

            ->emptyStateDescription(
                'Belum ada pesanan yang sesuai dengan tab, pencarian, atau filter yang dipilih.'
            )

            ->emptyStateIcon(
                'heroicon-o-shopping-cart'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HEADER ACTIONS
    |--------------------------------------------------------------------------
    |
    | Tidak menyediakan tambah pesanan manual.
    | Pesanan tetap berasal dari QR Menu Customer.
    |
    */

    protected function getHeaderActions(): array
    {
        return [];
    }
}
