<?php

namespace App\Filament\Supplier\Widgets;

use App\Filament\Supplier\Resources\PesananRestokResource;
use App\Models\PesananRestok;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PesananRestokTerbaru extends BaseWidget
{
    /*
    |--------------------------------------------------------------------------
    | POSISI WIDGET
    |--------------------------------------------------------------------------
    |
    | Ditampilkan setelah RingkasanSupplier.
    |
    */

    protected static ?int $sort = 10;

    /*
    |--------------------------------------------------------------------------
    | LEBAR WIDGET
    |--------------------------------------------------------------------------
    |
    | Tabel menggunakan seluruh lebar Dashboard.
    |
    */

    protected int|string|array $columnSpan = 'full';

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES
    |--------------------------------------------------------------------------
    |
    | Hanya pengguna dengan role supplier
    | yang dapat melihat widget ini.
    |
    */

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('supplier') ?? false;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL PESANAN RESTOK TERBARU
    |--------------------------------------------------------------------------
    */

    public function table(Table $table): Table
    {
        return $table

            /*
            |--------------------------------------------------------------------------
            | DATA PESANAN
            |--------------------------------------------------------------------------
            |
            | Menggunakan query Resource Supplier
            | supaya cakupan data tetap konsisten.
            |
            | Hanya mengambil 5 pesanan terbaru.
            |
            */

            ->query(
                PesananRestokResource::getEloquentQuery()
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(5)
            )

            /*
            |--------------------------------------------------------------------------
            | JUDUL DAN KETERANGAN
            |--------------------------------------------------------------------------
            */

            ->heading('Pesanan Restok Terbaru')

            ->description(
                'Lima pesanan restok terbaru dari Admin.'
            )

            /*
            |--------------------------------------------------------------------------
            | PEMBARUAN OTOMATIS
            |--------------------------------------------------------------------------
            */

            ->poll('30s')

            /*
            |--------------------------------------------------------------------------
            | KOLOM TABEL
            |--------------------------------------------------------------------------
            */

            ->columns([

                /*
                 * Nomor pesanan restok.
                 */

                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor Pesanan')
                    ->weight('bold')
                    ->copyable(),

                /*
                 * Tanggal pesanan dibuat.
                 */

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Pesanan')
                    ->dateTime('d/m/Y H:i'),

                /*
                 * Jumlah jenis barang.
                 *
                 * Menggunakan rincian_count
                 * dari query Resource Supplier.
                 */

                Tables\Columns\TextColumn::make('rincian_count')
                    ->label('Jenis Barang')
                    ->alignCenter(),

                /*
                 * Nilai total pesanan.
                 */

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total Pembelian')
                    ->formatStateUsing(
                        fn ($state): string =>
                            'Rp ' . number_format(
                                (float) $state,
                                0,
                                ',',
                                '.'
                            )
                    ),

                /*
                 * Status pesanan restok.
                 *
                 * Label dan warna mengikuti
                 * PesananRestokResource.
                 */

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            $state
                                ? PesananRestok::labelStatus($state)
                                : '-'
                    )
                    ->color(
                        fn (?string $state): string => match ($state) {
                            PesananRestok::SELESAI => 'success',

                            PesananRestok::DITOLAK,
                            PesananRestok::DIBATALKAN => 'danger',

                            PesananRestok::DIKIRIM,
                            PesananRestok::DITERIMA_SEBAGIAN => 'warning',

                            default => 'info',
                        }
                    ),
            ])

            /*
            |--------------------------------------------------------------------------
            | TOMBOL LIHAT SEMUA PESANAN
            |--------------------------------------------------------------------------
            |
            | Mengarah ke halaman Pesanan Restok
            | yang sudah memiliki aksi operasional.
            |
            */

            ->headerActions([
                Tables\Actions\Action::make('lihatSemua')
                    ->label('Lihat Semua Pesanan')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(
                        PesananRestokResource::getUrl('index')
                    ),
            ])

            /*
            |--------------------------------------------------------------------------
            | KONDISI KETIKA BELUM ADA PESANAN
            |--------------------------------------------------------------------------
            */

            ->emptyStateIcon(
                'heroicon-o-clipboard-document-list'
            )

            ->emptyStateHeading(
                'Belum Ada Pesanan Restok'
            )

            ->emptyStateDescription(
                'Pesanan restok dari Admin akan ditampilkan di sini.'
            )

            /*
            |--------------------------------------------------------------------------
            | TABEL READ-ONLY
            |--------------------------------------------------------------------------
            |
            | Seluruh aksi perubahan status
            | tetap dilakukan di PesananRestokResource.
            |
            */

            ->actions([])

            ->bulkActions([])

            /*
            |--------------------------------------------------------------------------
            | PAGINATION
            |--------------------------------------------------------------------------
            |
            | Tabel Dashboard hanya menampilkan
            | maksimal lima pesanan terbaru.
            |
            */

            ->paginated(false);
    }
}