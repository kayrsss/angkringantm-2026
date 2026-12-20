<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ProdukResource\Pages;
use App\Models\Produk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema;

class ProdukResource extends Resource
{
    protected static ?string $model = Produk::class;

    protected static ?string $navigationIcon =
        'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup =
        'Manajemen Menu';

    protected static ?string $navigationLabel =
        'Produk';

    protected static ?string $modelLabel =
        'Produk';

    protected static ?string $pluralModelLabel =
        'Daftar Produk';

    protected static ?string $recordTitleAttribute =
        'name';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(
                    'Informasi Produk'
                )
                    ->description(
                        'Masukkan informasi produk yang dijual.'
                    )
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Produk')
                            ->placeholder('Contoh: Nasi Kucing')
                            ->required()
                            ->maxLength(120),

                        Forms\Components\Select::make('category_id')
                            ->label('Kategori Produk')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        /*
                         * Harga Jual memakai input teks
                         * dengan keyboard numerik.
                         *
                         * Tidak menggunakan numeric()
                         * agar scroll mouse tidak dapat
                         * mengubah nominal tanpa sengaja.
                         *
                         * Validasi integer tetap berlaku.
                         */
                        Forms\Components\TextInput::make('price')
                            ->label('Harga Jual')
                            ->prefix('Rp')
                            ->type('text')
                            ->inputMode('numeric')
                            ->rules([
                                'integer',
                                'min:0',
                                'max:4294967295',
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('min_stock')
                            ->label('Batas Minimum Stok')
                            ->numeric()
                            ->rules(['integer', 'min:0'])
                            ->default(0)
                            ->required(),

                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi Produk')
                            ->placeholder('Deskripsi singkat produk')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                /*
                 * Bagian varian hanya disiapkan jika
                 * tabel product_variants sudah tersedia.
                 *
                 * Ini mencegah form mengakses tabel
                 * yang migration-nya belum dijalankan.
                 */
                ...(
                    Schema::hasTable('product_variants')
                        ? [
                            Forms\Components\Section::make(
                                'Varian Produk'
                            )
                                ->description(
                                    'Tambahkan pilihan varian dalam satu produk. '
                                    . 'Contoh: Nasi Kucing dengan pilihan '
                                    . 'Tempe Orek, Teri Sambal Kemangi, '
                                    . 'Tongkol Suwir, Ayam Suwir, '
                                    . 'dan Cakalang Suwir Kemangi.'
                                )
                                ->schema([
                                    Forms\Components\Repeater::make('varian')
                                        ->label('Daftar Varian')
                                        ->relationship('varian')
                                        ->schema([
                                            Forms\Components\TextInput::make('name')
                                                ->label('Nama Varian')
                                                ->placeholder(
                                                    'Contoh: Tempe Orek'
                                                )
                                                ->required()
                                                ->maxLength(120)
                                                ->columnSpanFull(),

                                            /*
                                             * Harga khusus juga memakai
                                             * input teks numerik agar
                                             * tidak berubah saat scroll.
                                             */
                                            Forms\Components\TextInput::make(
                                                'price_override'
                                            )
                                                ->label(
                                                    'Harga Khusus (Opsional)'
                                                )
                                                ->prefix('Rp')
                                                ->type('text')
                                                ->inputMode('numeric')
                                                ->rules([
                                                    'integer',
                                                    'min:0',
                                                    'max:4294967295',
                                                ])
                                                ->nullable()
                                                ->helperText(
                                                    'Kosongkan jika harga '
                                                    . 'sama dengan produk utama.'
                                                ),

                                            Forms\Components\Toggle::make(
                                                'is_active'
                                            )
                                                ->label('Varian Aktif')
                                                ->default(true)
                                                ->helperText(
                                                    'Varian nonaktif nantinya '
                                                    . 'tidak dapat dipilih pelanggan.'
                                                ),
                                        ])
                                        ->columns(2)
                                        ->defaultItems(0)
                                        ->addActionLabel('Tambah Varian')
                                        ->orderColumn('sort_order')
                                        ->reorderableWithButtons()
                                        ->collapsible()
                                        ->itemLabel(
                                            fn (array $state): ?string =>
                                                $state['name'] ?? 'Varian Baru'
                                        )
                                        ->columnSpanFull(),
                                ]),
                        ]
                        : []
                ),

                Forms\Components\Section::make(
                    'Gambar dan Status'
                )
                    ->schema([
                        Forms\Components\FileUpload::make('image_path')
                            ->label('Foto Produk')
                            ->image()
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ])
                            ->maxSize(2048)
                            ->disk(app()->environment('production') ? 's3' : 'public')
                            ->directory('products')
                            ->visibility('public')
                            ->imagePreviewHeight('200')
                            ->helperText(
                                'Format JPG, PNG, atau WebP. Maksimal 2 MB.'
                            ),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Produk Aktif')
                            ->helperText(
                                'Produk nonaktif tidak ditampilkan di menu pelanggan.'
                            )
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('image_path')
                    ->label('Foto')
                    ->disk(app()->environment('production') ? 's3' : 'public')
                    ->square()
                    ->size(50),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->sortable(),

                Tables\Columns\TextColumn::make('price')
                    ->label('Harga')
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

                Tables\Columns\TextColumn::make('min_stock')
                    ->label('Stok Minimum')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Produk')
                    ->placeholder('Semua Produk')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Ubah'),

                Tables\Actions\DeleteAction::make()
                    ->label('Hapus')
                    ->requiresConfirmation(),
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
            'index' => Pages\ListProduks::route('/'),
            'create' => Pages\CreateProduk::route('/create'),
            'edit' => Pages\EditProduk::route('/{record}/edit'),
        ];
    }
}
