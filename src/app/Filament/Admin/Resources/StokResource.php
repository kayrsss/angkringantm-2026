<?php

namespace App\Filament\Admin\Resources;

use App\Actions\Inventory\SesuaikanStok;
use App\Filament\Admin\Resources\StokResource\Pages;
use App\Models\Produk;
use App\Models\User;
use App\Services\Inventory\KetersediaanStok;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StokResource extends Resource
{
    protected static ?string $model = Produk::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Manajemen Stok';

    protected static ?string $navigationLabel = 'Persediaan Produk';

    protected static ?string $modelLabel = 'Stok Produk';

    protected static ?string $pluralModelLabel = 'Persediaan Produk';

    protected static ?int $navigationSort = 1;

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES
    |--------------------------------------------------------------------------
    */

    protected static function bolehMengakses(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::bolehMengakses();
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
    | QUERY PRODUK
    |--------------------------------------------------------------------------
    |
    | Tetap menggunakan relasi stok
    | dan kategori yang sudah tersedia.
    |
    */

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'stok',
                'category',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | KONDISI STOK UNTUK TAMPILAN
    |--------------------------------------------------------------------------
    |
    | Habis:
    | stok fisik <= 0
    |
    | Menipis:
    | stok fisik > 0
    | dan <= batas minimum
    |
    | Aman:
    | stok fisik > batas minimum
    |
    | Perhitungan stok tersedia dan
    | reservasi tidak diubah.
    |
    */

    protected static function kondisiStok(Produk $produk): string
    {
        $fisik = (int) (
            $produk->stok?->quantity ?? 0
        );

        $minimum = (int) $produk->min_stock;

        if ($fisik <= 0) {
            return 'Habis';
        }

        if ($fisik <= $minimum) {
            return 'Menipis';
        }

        return 'Aman';
    }

    /*
    |--------------------------------------------------------------------------
    | WARNA KONDISI STOK
    |--------------------------------------------------------------------------
    */

    protected static function warnaKondisi(string $kondisi): string
    {
        return match ($kondisi) {
            'Aman' => 'success',
            'Menipis' => 'warning',
            'Habis' => 'danger',
            default => 'gray',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | FORM
    |--------------------------------------------------------------------------
    |
    | Produk tidak dibuat atau diedit
    | melalui halaman Persediaan Produk.
    |
    */

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL PERSEDIAAN PRODUK
    |--------------------------------------------------------------------------
    */

    public static function table(Table $table): Table
    {
        return $table

            /*
             * Urutkan berdasarkan nama produk.
             */
            ->defaultSort('name', 'asc')

            /*
             * Tampilan apabila belum ada data.
             */
            ->emptyStateHeading(
                'Belum Ada Data Persediaan'
            )
            ->emptyStateDescription(
                'Produk yang terdaftar akan ditampilkan ' .
                'di halaman persediaan ini.'
            )
            ->emptyStateIcon(
                'heroicon-o-cube'
            )

            /*
            |--------------------------------------------------------------------------
            | KOLOM TABEL
            |--------------------------------------------------------------------------
            */

            ->columns([

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->wrap(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->sortable()
                    ->placeholder('-'),

                /*
                 * Stok fisik dari tabel stocks.
                 */
                Tables\Columns\TextColumn::make('stok.quantity')
                    ->label('Stok Fisik')
                    ->default(0)
                    ->alignCenter(),

                /*
                 * Jumlah stok yang sedang
                 * direservasi oleh pesanan Customer.
                 *
                 * Service lama tetap digunakan.
                 */
                Tables\Columns\TextColumn::make('reservasi')
                    ->label('Pesanan Customer Aktif')
                    ->getStateUsing(
                        fn (Produk $record): int =>
                            app(KetersediaanStok::class)
                                ->jumlahReservasi($record->id)
                    )
                    ->alignCenter(),

                /*
                 * Stok yang dapat dipesan
                 * pelanggan dari QR Menu.
                 *
                 * Tidak mengubah rumus.
                 */
                Tables\Columns\TextColumn::make('tersedia')
                    ->label('Tersedia')
                    ->getStateUsing(
                        fn (Produk $record): int =>
                            app(KetersediaanStok::class)
                                ->stokTersedia($record)
                    )
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('min_stock')
                    ->label('Batas Minimum')
                    ->alignCenter(),

                /*
                 * Indikator visual stok:
                 * Aman / Menipis / Habis.
                 */
                Tables\Columns\TextColumn::make('kondisi')
                    ->label('Kondisi Stok')
                    ->badge()
                    ->getStateUsing(
                        fn (Produk $record): string =>
                            static::kondisiStok($record)
                    )
                    ->color(
                        fn (string $state): string =>
                            static::warnaKondisi($state)
                    )
                    ->alignCenter(),
            ])

            /*
            |--------------------------------------------------------------------------
            | FILTER PERSEDIAAN
            |--------------------------------------------------------------------------
            */

            ->filters([

                /*
                 * Filter kategori produk.
                 */
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship(
                        'category',
                        'name'
                    )
                    ->preload(),

                /*
                 * Filter kondisi stok fisik.
                 *
                 * Filter hanya membaca data.
                 * Tidak melakukan sinkronisasi
                 * atau penyesuaian stok.
                 */
                Tables\Filters\Filter::make('kondisi_stok')
                    ->label('Kondisi Stok')
                    ->form([

                        Forms\Components\Select::make('kondisi')
                            ->label('Pilih Kondisi Stok')
                            ->options([
                                'aman' => 'Aman',
                                'menipis' => 'Menipis',
                                'habis' => 'Habis',
                            ])
                            ->placeholder('Semua Kondisi')
                            ->native(false),

                    ])
                    ->query(
                        function (
                            Builder $query,
                            array $data
                        ): Builder {

                            $kondisi = $data['kondisi'] ?? null;

                            return match ($kondisi) {

                                /*
                                 * Tidak ada stok fisik
                                 * atau stok bernilai nol.
                                 */
                                'habis' => $query->where(
                                    function (Builder $builder): void {
                                        $builder
                                            ->whereDoesntHave('stok')
                                            ->orWhereHas(
                                                'stok',
                                                fn (Builder $stok): Builder =>
                                                    $stok->where(
                                                        'quantity',
                                                        '<=',
                                                        0
                                                    )
                                            );
                                    }
                                ),

                                /*
                                 * Stok fisik masih ada,
                                 * tetapi tidak melebihi
                                 * batas minimum produk.
                                 */
                                'menipis' => $query->whereHas(
                                    'stok',
                                    fn (Builder $stok): Builder =>
                                        $stok
                                            ->where(
                                                'quantity',
                                                '>',
                                                0
                                            )
                                            ->whereColumn(
                                                'stocks.quantity',
                                                '<=',
                                                'products.min_stock'
                                            )
                                ),

                                /*
                                 * Stok fisik berada
                                 * di atas batas minimum.
                                 */
                                'aman' => $query->whereHas(
                                    'stok',
                                    fn (Builder $stok): Builder =>
                                        $stok
                                            ->where(
                                                'quantity',
                                                '>',
                                                0
                                            )
                                            ->whereColumn(
                                                'stocks.quantity',
                                                '>',
                                                'products.min_stock'
                                            )
                                ),

                                default => $query,
                            };
                        }
                    ),
            ])

            /*
            |--------------------------------------------------------------------------
            | AKSI SESUAIKAN STOK
            |--------------------------------------------------------------------------
            |
            | Logika dan service penyesuaian
            | stok lama tetap dipertahankan.
            |
            | Tidak mengubah:
            | - Validasi stok
            | - Reservasi pesanan
            | - Pencatatan mutasi
            | - Audit
            | - Sinkronisasi peringatan
            |
            */

            ->actions([

                Tables\Actions\Action::make('sesuaikanStok')
                    ->label('Sesuaikan Stok')
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')

                    ->visible(
                        fn (): bool => static::bolehMengakses()
                    )

                    ->modalHeading(
                        fn (Produk $record): string =>
                            'Sesuaikan Stok: ' . $record->name
                    )

                    ->fillForm(
                        fn (Produk $record): array => [
                            'quantity' => (int) (
                                $record->stok?->quantity ?? 0
                            ),
                            'reason' => '',
                        ]
                    )

                    ->form([

                        Forms\Components\TextInput::make('quantity')
                            ->label('Jumlah Stok Baru')
                            ->numeric()
                            ->required()
                            ->rules([
                                'integer',
                                'min:0',
                                'max:4294967295',
                            ]),

                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Penyesuaian')
                            ->placeholder(
                                'Contoh: Hasil pemeriksaan stok fisik'
                            )
                            ->required()
                            ->maxLength(255)
                            ->rows(3),
                    ])

                    ->action(
                        function (
                            Produk $record,
                            array $data
                        ): void {

                            abort_unless(
                                static::bolehMengakses(),
                                403
                            );

                            $pengguna = auth()->user();

                            if (! $pengguna instanceof User) {
                                abort(403);
                            }

                            app(SesuaikanStok::class)->jalankan(
                                $record,
                                (int) $data['quantity'],
                                (string) $data['reason'],
                                $pengguna
                            );

                            Notification::make()
                                ->title(
                                    'Stok berhasil diperbarui.'
                                )
                                ->success()
                                ->send();
                        }
                    ),
            ])

            /*
             * Tidak ada aksi massal
             * untuk mengubah stok.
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
            'index' => Pages\ListStoks::route('/'),
        ];
    }
}
