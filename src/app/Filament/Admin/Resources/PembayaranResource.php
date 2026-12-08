<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PembayaranResource\Pages;
use App\Models\Pembayaran;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PembayaranResource extends Resource
{
    protected static ?string $model = Pembayaran::class;

    protected static ?string $navigationIcon =
        'heroicon-o-credit-card';

    protected static ?string $navigationGroup =
        'Transaksi';

    protected static ?string $navigationLabel =
        'Pembayaran';

    protected static ?string $modelLabel =
        'Pembayaran';

    protected static ?string $pluralModelLabel =
        'Pembayaran';

    protected static ?int $navigationSort = 2;

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES
    |--------------------------------------------------------------------------
    */

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    public static function canView($record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | DATA PEMBAYARAN
    |--------------------------------------------------------------------------
    |
    | Memuat relasi pesanan dan meja untuk
    | kebutuhan tampilan tabel.
    |
    | Tidak mengubah isi database.
    |
    */

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'pesanan.meja',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT RUPIAH
    |--------------------------------------------------------------------------
    */

    protected static function formatRupiah($nominal): string
    {
        return 'Rp ' . number_format(
            (int) $nominal,
            0,
            ',',
            '.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | WARNA STATUS
    |--------------------------------------------------------------------------
    */

    protected static function warnaStatus(
        string $status
    ): string {
        return match ($status) {
            Pembayaran::MENUNGGU => 'warning',
            Pembayaran::BERHASIL => 'success',
            Pembayaran::GAGAL => 'danger',
            Pembayaran::KEDALUWARSA => 'gray',
            default => 'gray',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | FORM
    |--------------------------------------------------------------------------
    |
    | Pembayaran tidak dapat dibuat atau
    | diedit secara manual oleh Admin/Kasir.
    |
    */

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')

            /*
             * Informasi halaman saat tabel kosong.
             */
            ->emptyStateHeading(
                'Belum Ada Data Pembayaran'
            )
            ->emptyStateDescription(
                'Transaksi pembayaran QRIS dari pelanggan akan ditampilkan di sini.'
            )
            ->emptyStateIcon(
                'heroicon-o-credit-card'
            )

            /*
             * KOLOM TABEL
             */
            ->columns([

                /*
                 * Nomor pesanan.
                 */
                Tables\Columns\TextColumn::make(
                    'pesanan.number'
                )
                    ->label('Nomor Pesanan')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->placeholder('-'),

                /*
                 * Nama pelanggan.
                 */
                Tables\Columns\TextColumn::make(
                    'pesanan.customer_name'
                )
                    ->label('Pelanggan')
                    ->searchable()
                    ->placeholder('-')
                    ->wrap(),

                /*
                 * Nomor meja.
                 */
                Tables\Columns\TextColumn::make(
                    'pesanan.meja.number'
                )
                    ->label('Meja')
                    ->formatStateUsing(
                        fn ($state): string =>
                            filled($state)
                                ? 'Meja ' . $state
                                : '-'
                    ),

                /*
                 * Nominal transaksi.
                 */
                Tables\Columns\TextColumn::make(
                    'amount'
                )
                    ->label('Nominal')
                    ->formatStateUsing(
                        fn ($state): string =>
                            static::formatRupiah($state)
                    )
                    ->weight('bold')
                    ->sortable(),

                /*
                 * Status pembayaran.
                 */
                Tables\Columns\TextColumn::make(
                    'status'
                )
                    ->label('Status Pembayaran')
                    ->badge()
                    ->formatStateUsing(
                        fn ($state): string =>
                            Pembayaran::labelStatus(
                                (string) $state
                            )
                    )
                    ->color(
                        fn ($state): string =>
                            static::warnaStatus(
                                (string) $state
                            )
                    ),

                /*
                 * Referensi transaksi Midtrans.
                 */
                Tables\Columns\TextColumn::make(
                    'reference'
                )
                    ->label('Referensi Pembayaran')
                    ->searchable()
                    ->copyable()
                    ->placeholder('-')
                    ->limit(22),

                /*
                 * Waktu transaksi dibuat.
                 */
                Tables\Columns\TextColumn::make(
                    'created_at'
                )
                    ->label('Waktu Transaksi')
                    ->dateTime(
                        'd/m/Y H:i',
                        'Asia/Jakarta'
                    )
                    ->sortable(),
            ])

            /*
            |--------------------------------------------------------------------------
            | FILTER PEMBAYARAN
            |--------------------------------------------------------------------------
            */

            ->filters([

                /*
                 * Filter berdasarkan status.
                 */
                Tables\Filters\SelectFilter::make(
                    'status'
                )
                    ->label('Status Pembayaran')
                    ->options([
                        Pembayaran::MENUNGGU =>
                            'Menunggu Pembayaran',

                        Pembayaran::BERHASIL =>
                            'Berhasil',

                        Pembayaran::GAGAL =>
                            'Gagal',

                        Pembayaran::KEDALUWARSA =>
                            'Kedaluwarsa',
                    ]),

                /*
                 * Filter berdasarkan tanggal
                 * pembuatan transaksi.
                 */
                Tables\Filters\Filter::make(
                    'periode'
                )
                    ->label('Periode Transaksi')
                    ->form([

                        DatePicker::make(
                            'tanggal_mulai'
                        )
                            ->label('Tanggal Mulai')
                            ->native(false),

                        DatePicker::make(
                            'tanggal_selesai'
                        )
                            ->label('Tanggal Selesai')
                            ->native(false),

                    ])
                    ->query(
                        function (
                            Builder $query,
                            array $data
                        ): Builder {
                            return $query
                                ->when(
                                    $data['tanggal_mulai'] ?? null,
                                    fn (
                                        Builder $query,
                                        $tanggal
                                    ): Builder =>
                                        $query->whereDate(
                                            'created_at',
                                            '>=',
                                            $tanggal
                                        )
                                )

                                ->when(
                                    $data['tanggal_selesai'] ?? null,
                                    fn (
                                        Builder $query,
                                        $tanggal
                                    ): Builder =>
                                        $query->whereDate(
                                            'created_at',
                                            '<=',
                                            $tanggal
                                        )
                                );
                        }
                    ),
            ])

            /*
            |--------------------------------------------------------------------------
            | AKSI LIHAT DETAIL
            |--------------------------------------------------------------------------
            |
            | Detail pembayaran hanya dapat dilihat.
            |
            | Tidak tersedia aksi:
            | - Mengubah pembayaran
            | - Menandai berhasil secara manual
            | - Menghapus pembayaran
            |
            */

            ->actions([

                Tables\Actions\ViewAction::make(
                    'lihatDetail'
                )
                    ->label('Lihat Detail')
                    ->icon('heroicon-o-eye')
                    ->color('info')

                    ->modalHeading(
                        fn (Pembayaran $record): string =>
                            'Detail Pembayaran #' .
                            $record->id
                    )

                    ->modalWidth('3xl')

                    ->infolist([

                        /*
                         * INFORMASI PESANAN
                         */
                        Infolists\Components\Section::make(
                            'Informasi Pesanan'
                        )
                            ->schema([

                                Infolists\Components\TextEntry::make(
                                    'pesanan.number'
                                )
                                    ->label('Nomor Pesanan')
                                    ->copyable()
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'pesanan.customer_name'
                                )
                                    ->label('Nama Pelanggan')
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'pesanan.meja.number'
                                )
                                    ->label('Nomor Meja')
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'order_id'
                                )
                                    ->label('ID Pesanan'),

                            ])
                            ->columns(2),

                        /*
                         * INFORMASI PEMBAYARAN
                         */
                        Infolists\Components\Section::make(
                            'Informasi Pembayaran QRIS'
                        )
                            ->schema([

                                Infolists\Components\TextEntry::make(
                                    'reference'
                                )
                                    ->label(
                                        'Referensi Pembayaran'
                                    )
                                    ->copyable()
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'provider_transaction_id'
                                )
                                    ->label(
                                        'ID Transaksi Midtrans'
                                    )
                                    ->copyable()
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'provider'
                                )
                                    ->label('Penyedia Pembayaran')
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'method'
                                )
                                    ->label('Metode Pembayaran')
                                    ->formatStateUsing(
                                        fn ($state): string =>
                                            strtoupper(
                                                (string) $state
                                            )
                                    ),

                                Infolists\Components\TextEntry::make(
                                    'amount'
                                )
                                    ->label('Total Pembayaran')
                                    ->formatStateUsing(
                                        fn ($state): string =>
                                            static::formatRupiah(
                                                $state
                                            )
                                    )
                                    ->weight('bold'),

                                Infolists\Components\TextEntry::make(
                                    'status'
                                )
                                    ->label('Status Pembayaran')
                                    ->badge()
                                    ->formatStateUsing(
                                        fn ($state): string =>
                                            Pembayaran::labelStatus(
                                                (string) $state
                                            )
                                    )
                                    ->color(
                                        fn ($state): string =>
                                            static::warnaStatus(
                                                (string) $state
                                            )
                                    ),

                            ])
                            ->columns(2),

                        /*
                         * WAKTU TRANSAKSI
                         */
                        Infolists\Components\Section::make(
                            'Riwayat Waktu'
                        )
                            ->schema([

                                Infolists\Components\TextEntry::make(
                                    'created_at'
                                )
                                    ->label(
                                        'Waktu Transaksi Dibuat'
                                    )
                                    ->dateTime(
                                        'd/m/Y H:i',
                                        'Asia/Jakarta'
                                    ),

                                Infolists\Components\TextEntry::make(
                                    'expires_at'
                                )
                                    ->label(
                                        'Batas Waktu Pembayaran'
                                    )
                                    ->dateTime(
                                        'd/m/Y H:i',
                                        'Asia/Jakarta'
                                    )
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'paid_at'
                                )
                                    ->label(
                                        'Waktu Pembayaran Berhasil'
                                    )
                                    ->dateTime(
                                        'd/m/Y H:i',
                                        'Asia/Jakarta'
                                    )
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make(
                                    'failed_at'
                                )
                                    ->label(
                                        'Waktu Pembayaran Gagal'
                                    )
                                    ->dateTime(
                                        'd/m/Y H:i',
                                        'Asia/Jakarta'
                                    )
                                    ->placeholder('-'),

                            ])
                            ->columns(2),

                        /*
                         * INFORMASI KENDALA
                         */
                        Infolists\Components\Section::make(
                            'Informasi Kendala Pembayaran'
                        )
                            ->schema([

                                Infolists\Components\TextEntry::make(
                                    'failure_reason'
                                )
                                    ->label('Alasan Kegagalan')
                                    ->placeholder(
                                        'Tidak ada informasi kegagalan.'
                                    )
                                    ->columnSpanFull(),

                            ]),

                    ]),
            ])

            /*
             * Tidak ada bulk action untuk
             * mengubah atau menghapus pembayaran.
             */
            ->bulkActions([]);
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI
    |--------------------------------------------------------------------------
    */

    public static function getRelations(): array
    {
        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN RESOURCE
    |--------------------------------------------------------------------------
    */

    public static function getPages(): array
    {
        return [
            'index' =>
                Pages\ListPembayarans::route('/'),
        ];
    }
}
