<?php

namespace App\Filament\Supplier\Resources;

use App\Filament\Supplier\Resources\BarangPemasokResource\Pages;
use App\Models\BarangPemasok;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BarangPemasokResource extends Resource
{
    protected static ?string $model = BarangPemasok::class;

    protected static ?string $navigationIcon =
        'heroicon-o-archive-box';

    protected static ?string $navigationLabel =
        'Katalog Barang';

    protected static ?string $modelLabel =
        'Barang Supplier';

    protected static ?string $pluralModelLabel =
        'Katalog Barang Supplier';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    protected static function bolehMengakses(): bool
    {
        return auth()->user()?->hasRole('supplier') ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::bolehMengakses();
    }

    public static function canView($record): bool
    {
        return static::bolehMengakses();
    }

    public static function canCreate(): bool
    {
        return false;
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
            ->whereHas(
                'pemasok',
                fn (Builder $query) =>
                    $query->where('singleton_key', 1)
            )
            ->whereNotNull('name');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('supplier_sku', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('supplier_sku')
                    ->label('Kode Barang')
                    ->searchable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('unit')
                    ->label('Satuan Beli')
                    ->sortable(),

                Tables\Columns\TextColumn::make('pack_quantity')
                    ->label('Isi Kemasan')
                    ->formatStateUsing(
                        fn (
                            $state,
                            BarangPemasok $record
                        ): string =>
                            number_format(
                                (int) $state,
                                0,
                                ',',
                                '.'
                            ) . ' ' . $record->base_unit
                    ),

                Tables\Columns\TextColumn::make('stock_quantity')
                    ->label('Persediaan')
                    ->formatStateUsing(
                        fn (
                            $state,
                            BarangPemasok $record
                        ): string =>
                            number_format(
                                (int) $state,
                                0,
                                ',',
                                '.'
                            ) . ' ' . $record->unit
                    )
                    ->sortable()
                    ->weight('bold'),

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
                    ->label('Tersedia')
                    ->boolean(),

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
                    ->label('Ketersediaan')
                    ->placeholder('Semua Barang')
                    ->trueLabel('Tersedia')
                    ->falseLabel('Tidak Tersedia'),
            ])
            ->actions([
                Tables\Actions\Action::make('ubahKatalog')
                    ->label('Ubah Barang')
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->visible(
                        fn (): bool =>
                            static::bolehMengakses()
                    )
                    ->modalHeading('Ubah Informasi Barang')
                    ->modalWidth('lg')
                    ->fillForm(
                        fn (BarangPemasok $record): array => [
                            'purchase_price' =>
                                $record->purchase_price,

                            'is_active' =>
                                (bool) $record->is_active,

                            'notes' => $record->notes,
                        ]
                    )
                    ->form([
                        Forms\Components\TextInput::make(
                            'purchase_price'
                        )
                            ->label('Harga Beli per Kemasan')
                            ->prefix('Rp')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(4294967295)
                            ->required(),

                        Forms\Components\Toggle::make(
                            'is_active'
                        )
                            ->label('Barang Tersedia')
                            ->helperText(
                                'Nonaktifkan jika barang sedang ' .
                                'tidak tersedia untuk restock.'
                            ),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Supplier')
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->action(
                        function (
                            BarangPemasok $record,
                            array $data
                        ): void {
                            abort_unless(
                                static::bolehMengakses(),
                                403
                            );

                            $record->update([
                                'purchase_price' =>
                                    (int) $data['purchase_price'],

                                'is_active' =>
                                    (bool) $data['is_active'],

                                'notes' =>
                                    $data['notes'] ?? null,
                            ]);

                            Notification::make()
                                ->title(
                                    'Informasi barang berhasil diperbarui.'
                                )
                                ->success()
                                ->send();
                        }
                    ),

                Tables\Actions\Action::make('aturPersediaan')
                    ->label('Atur Persediaan')
                    ->icon('heroicon-o-cube')
                    ->color('info')
                    ->visible(
                        fn (): bool =>
                            static::bolehMengakses()
                    )
                    ->modalHeading('Atur Persediaan Barang')
                    ->modalWidth('lg')
                    ->fillForm(
                        fn (BarangPemasok $record): array => [
                            'stock_quantity' =>
                                (int) $record->stock_quantity,
                        ]
                    )
                    ->form([
                        Forms\Components\TextInput::make(
                            'stock_quantity'
                        )
                            ->label('Jumlah Persediaan')
                            ->helperText(
                                'Masukkan jumlah stok fisik dalam ' .
                                'satuan pembelian barang.'
                            )
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(4294967295)
                            ->required(),

                        Forms\Components\Textarea::make(
                            'reason'
                        )
                            ->label('Alasan Perubahan Stok')
                            ->placeholder(
                                'Contoh: Penambahan stok dari gudang supplier'
                            )
                            ->required()
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->action(
                        function (
                            BarangPemasok $record,
                            array $data
                        ): void {
                            $pengguna = auth()->user();

                            abort_unless(
                                $pengguna instanceof User
                                && static::bolehMengakses(),
                                403
                            );

                            DB::transaction(
                                function () use (
                                    $record,
                                    $data,
                                    $pengguna
                                ): void {
                                    $barang = static::getEloquentQuery()
                                        ->whereKey($record->getKey())
                                        ->lockForUpdate()
                                        ->firstOrFail();

                                    $stokSebelum = (int)
                                        $barang->stock_quantity;

                                    $stokSesudah = (int)
                                        $data['stock_quantity'];

                                    $alasan = trim(
                                        (string) $data['reason']
                                    );

                                    if (
                                        $stokSesudah === $stokSebelum
                                    ) {
                                        throw ValidationException::
                                            withMessages([
                                                'stock_quantity' =>
                                                    'Jumlah persediaan ' .
                                                    'belum berubah.',
                                            ]);
                                    }

                                    if ($alasan === '') {
                                        throw ValidationException::
                                            withMessages([
                                                'reason' =>
                                                    'Alasan perubahan ' .
                                                    'stok wajib diisi.',
                                            ]);
                                    }

                                    $barang->update([
                                        'stock_quantity' =>
                                            $stokSesudah,
                                    ]);

                                    RiwayatAktivitas::create([
                                        'user_id' =>
                                            $pengguna->id,

                                        'action' => 'update',

                                        'entity_type' =>
                                            'supplier_item',

                                        'entity_id' =>
                                            $barang->id,

                                        'before' => [
                                            'stock_quantity' =>
                                                $stokSebelum,
                                        ],

                                        'after' => [
                                            'stock_quantity' =>
                                                $stokSesudah,

                                            'reason' => $alasan,
                                        ],

                                        'ip_address' =>
                                            request()->ip(),
                                    ]);
                                },
                                3
                            );

                            Notification::make()
                                ->title(
                                    'Persediaan barang berhasil diperbarui.'
                                )
                                ->success()
                                ->send();
                        }
                    ),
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
            'index' =>
                Pages\ListBarangPemasoks::route('/'),
        ];
    }
}
