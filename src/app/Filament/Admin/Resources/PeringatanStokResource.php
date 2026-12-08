<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PeringatanStokResource\Pages;
use App\Models\BarangPemasok;
use App\Models\PeringatanStok;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PeringatanStokResource extends Resource
{
    protected static ?string $model = PeringatanStok::class;

    protected static ?string $navigationIcon =
        'heroicon-o-exclamation-triangle';

    protected static ?string $navigationGroup =
        'Manajemen Stok';

    protected static ?string $navigationLabel =
        'Peringatan Stok';

    protected static ?string $modelLabel =
        'Peringatan Stok';

    protected static ?string $pluralModelLabel =
        'Peringatan Stok';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('produk');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('detected_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('produk.name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock_quantity')
                    ->label('Stok Fisik Tercatat')
                    ->sortable(),

                Tables\Columns\TextColumn::make('minimum_quantity')
                    ->label('Batas Minimum')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => match ($state) {
                            'active' => 'Perlu Ditangani',
                            'resolved' => 'Selesai',
                            default => $state,
                        }
                    )
                    ->color(
                        fn (string $state): string => match ($state) {
                            'active' => 'danger',
                            'resolved' => 'success',
                            default => 'gray',
                        }
                    ),

                Tables\Columns\TextColumn::make('detected_at')
                    ->label('Terdeteksi Pada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('resolved_at')
                    ->label('Selesai Pada')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Peringatan')
                    ->options([
                        'active' => 'Perlu Ditangani',
                        'resolved' => 'Selesai',
                    ])
                    ->default('active'),
            ])
            ->actions([
                Tables\Actions\Action::make('buatRestock')
                    ->label('Buat Restock')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->tooltip(
                        'Buat pesanan restock untuk produk ini.'
                    )
                    ->visible(
                        function (PeringatanStok $record): bool {
                            // Hanya untuk peringatan yang aktif.
                            if ($record->status !== 'active') {
                                return false;
                            }

                            // Produk harus tersedia.
                            if ($record->product_id === null) {
                                return false;
                            }

                            // Admin harus memiliki akses
                            // membuat pesanan restock.
                            if (! PesananRestokResource::canCreate()) {
                                return false;
                            }

                            // Pastikan produk sudah terhubung
                            // dengan katalog barang Supplier.
                            return BarangPemasok::query()
                                ->dapatDirestok()
                                ->where(
                                    'product_id',
                                    (int) $record->product_id
                                )
                                ->exists();
                        }
                    )
                    ->url(
                        fn (PeringatanStok $record): string =>
                            PesananRestokResource::getUrl(
                                'create',
                                [
                                    'product_id' =>
                                        (int) $record->product_id,
                                ]
                            )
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
                Pages\ListPeringatanStoks::route('/'),
        ];
    }
}
