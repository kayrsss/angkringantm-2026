<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\BarangPemasokResource\Pages;
use App\Models\BarangPemasok;
use App\Models\Pemasok;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BarangPemasokResource extends Resource
{
    protected static ?string $model = BarangPemasok::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'Manajemen Pemasok';

    protected static ?string $navigationLabel = 'Katalog Barang';

    protected static ?string $modelLabel = 'Barang Pemasok';

    protected static ?string $pluralModelLabel = 'Katalog Barang Pemasok';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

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
        if (! static::bolehMengakses()) {
            return false;
        }

        $pemasok = Pemasok::utama();

        // Tidak memakai batas 17 barang.
        // Katalog awal berisi 20 barang dari Seeder.
        return $pemasok !== null && $pemasok->is_active;
    }

    public static function canEdit($record): bool
    {
        return static::bolehMengakses();
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'pemasok',
                'produk.category',
            ])
            ->whereHas('pemasok', function (Builder $query) {
                $query->where('singleton_key', 1);
            })
            // Entri lama yang belum memiliki nama barang
            // Supplier tidak ditampilkan dalam katalog baru.
            ->whereNotNull('name');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(
                    'Informasi Barang Supplier'
                )
                    ->description(
                        'Kelola barang yang dipasok ke Angkringan Teras Malam. ' .
                        'Barang Supplier tidak harus menjadi menu Customer.'
                    )
                    ->schema([

                        Forms\Components\Hidden::make('supplier_id')
                            ->default(
                                fn () => Pemasok::utama()?->id
                            )
                            ->required()
                            ->dehydrated(
                                fn (string $operation): bool =>
                                    $operation === 'create'
                            ),

                        Forms\Components\TextInput::make('name')
                            ->label('Nama Barang Supplier')
                            ->placeholder(
                                'Contoh: Good Day, Gula Pasir, Sedotan'
                            )
                            ->required()
                            ->maxLength(120),

                        Forms\Components\TextInput::make('supplier_sku')
                            ->label('Kode Barang Supplier')
                            ->placeholder('Contoh: ATM-SUP-001')
                            ->maxLength(60)
                            ->helperText(
                                'Kode unik untuk identifikasi barang Supplier.'
                            ),

                        Forms\Components\TextInput::make('unit')
                            ->label('Satuan Pembelian')
                            ->placeholder(
                                'Contoh: Renceng, Pak, Dus, Kg'
                            )
                            ->required()
                            ->maxLength(80)
                            ->disabled(
                                fn (?BarangPemasok $record): bool =>
                                    $record !== null
                                    && ! $record->bolehUbahSatuanKemasan()
                            )
                            ->dehydrated(
                                fn (?BarangPemasok $record): bool =>
                                    $record === null
                                    || $record->bolehUbahSatuanKemasan()
                            )
                            ->helperText(
                                fn (?BarangPemasok $record): string =>
                                    $record?->alasanSatuanKemasanTerkunci()
                                        ?? 'Satuan yang digunakan saat ' .
                                            'memesan barang.'
                            ),

                        Forms\Components\TextInput::make('pack_quantity')
                            ->label('Isi per Kemasan')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(4294967295)
                            ->required()
                            ->default(1)
                            ->disabled(
                                fn (?BarangPemasok $record): bool =>
                                    $record !== null
                                    && ! $record->bolehUbahSatuanKemasan()
                            )
                            ->dehydrated(
                                fn (?BarangPemasok $record): bool =>
                                    $record === null
                                    || $record->bolehUbahSatuanKemasan()
                            )
                            ->helperText(
                                fn (?BarangPemasok $record): string =>
                                    $record?->alasanSatuanKemasanTerkunci()
                                        ?? 'Contoh: 10 untuk renceng isi ' .
                                            '10 saset.'
                            ),

                        Forms\Components\TextInput::make('base_unit')
                            ->label('Satuan Isi')
                            ->placeholder(
                                'Contoh: Saset, Pcs, Botol, Kg'
                            )
                            ->required()
                            ->maxLength(40)
                            ->disabled(
                                fn (?BarangPemasok $record): bool =>
                                    $record !== null
                                    && ! $record->bolehUbahSatuanKemasan()
                            )
                            ->dehydrated(
                                fn (?BarangPemasok $record): bool =>
                                    $record === null
                                    || $record->bolehUbahSatuanKemasan()
                            )
                            ->helperText(
                                fn (?BarangPemasok $record): ?string =>
                                    $record?->alasanSatuanKemasanTerkunci()
                            ),

                        Forms\Components\TextInput::make('purchase_price')
                            ->label('Harga Beli per Kemasan')
                            ->prefix('Rp')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(4294967295)
                            ->required()
                            ->helperText(
                                'Harga satu renceng, satu pak, satu dus, ' .
                                'atau satu satuan pembelian.'
                            ),

                        Forms\Components\Select::make('product_id')
                            ->label('Menu Customer Terkait (Opsional)')
                            ->relationship(
                                'produk',
                                'name',
                                modifyQueryUsing: fn (Builder $query) =>
                                    $query
                                        ->where('is_active', true)
                                        ->whereNull('deleted_at')
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->disabled(
                                fn (?BarangPemasok $record): bool =>
                                    $record !== null
                                    && $record->sudahDigunakanDalamRestok()
                            )
                            ->dehydrated(
                                fn (?BarangPemasok $record): bool =>
                                    $record === null
                                    || ! $record->sudahDigunakanDalamRestok()
                            )
                            ->placeholder(
                                'Tidak dihubungkan ke menu Customer'
                            )
                            ->helperText(
                                fn (?BarangPemasok $record): string =>
                                    $record !== null
                                    && $record->sudahDigunakanDalamRestok()
                                        ? 'Menu Customer terkait tidak dapat ' .
                                            'diubah karena barang sudah pernah ' .
                                            'digunakan dalam pesanan restock.'
                                        : 'Kosongkan untuk bahan dan ' .
                                            'perlengkapan operasional. ' .
                                            'Hubungan ini belum otomatis ' .
                                            'mengonversi stok kemasan ' .
                                            'menjadi stok menu.'
                            )
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Barang Aktif')
                            ->default(true)
                            ->helperText(
                                'Barang nonaktif tidak dapat dipilih ' .
                                'untuk pesanan restock baru.'
                            ),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Barang')
                            ->placeholder(
                                'Informasi tambahan dari Supplier'
                            )
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('supplier_sku', 'asc')
            ->columns([

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Barang Supplier')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('supplier_sku')
                    ->label('Kode Barang')
                    ->placeholder('-')
                    ->searchable(),

                Tables\Columns\TextColumn::make('unit')
                    ->label('Satuan Beli')
                    ->sortable(),

                Tables\Columns\TextColumn::make('pack_quantity')
                    ->label('Isi Kemasan')
                    ->formatStateUsing(
                        fn ($state, BarangPemasok $record): string =>
                            number_format(
                                (int) $state,
                                0,
                                ',',
                                '.'
                            ) . ' ' . $record->base_unit
                    ),

                Tables\Columns\TextColumn::make('purchase_price')
                    ->label('Harga Beli')
                    ->formatStateUsing(
                        fn ($state): string =>
                            'Rp ' . number_format(
                                (int) $state,
                                0,
                                ',',
                                '.'
                            )
                    )
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('produk.name')
                    ->label('Menu Terkait')
                    ->placeholder('-')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Barang')
                    ->placeholder('Semua Barang')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Ubah Barang'),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBarangPemasoks::route('/'),
            'create' => Pages\CreateBarangPemasok::route('/create'),
            'edit' => Pages\EditBarangPemasok::route('/{record}/edit'),
        ];
    }
}
