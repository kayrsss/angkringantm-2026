<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MutasiStokResource\Pages;
use App\Models\MutasiStok;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MutasiStokResource extends Resource
{
    protected static ?string $model = MutasiStok::class;

    protected static ?string $navigationIcon =
        'heroicon-o-arrow-path';

    protected static ?string $navigationGroup =
        'Manajemen Stok';

    protected static ?string $navigationLabel =
        'Riwayat Mutasi Stok';

    protected static ?string $modelLabel =
        'Mutasi Stok';

    protected static ?string $pluralModelLabel =
        'Riwayat Mutasi Stok';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(
            'viewAny',
            MutasiStok::class
        ) ?? false;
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
            ->with(['produk', 'pembuat']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('produk.name')
                    ->label('Nama Produk')
                    ->searchable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Jenis Mutasi')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => match ($state) {
                            'sale' => 'Penjualan',
                            'restock' => 'Restok',
                            'adjustment' => 'Penyesuaian',
                            default => $state,
                        }
                    )
                    ->color(
                        fn (string $state): string => match ($state) {
                            'sale' => 'danger',
                            'restock' => 'success',
                            'adjustment' => 'warning',
                            default => 'gray',
                        }
                    ),

                Tables\Columns\TextColumn::make('quantity_before')
                    ->label('Stok Awal'),

                Tables\Columns\TextColumn::make('quantity_change')
                    ->label('Perubahan')
                    ->formatStateUsing(
                        fn ($state): string =>
                            ((int) $state > 0 ? '+' : '') .
                            (string) $state
                    ),

                Tables\Columns\TextColumn::make('quantity_after')
                    ->label('Stok Akhir'),

                Tables\Columns\TextColumn::make('reason')
                    ->label('Alasan')
                    ->placeholder('-')
                    ->limit(60),

                Tables\Columns\TextColumn::make('pembuat.name')
                    ->label('Dilakukan Oleh')
                    ->default('Sistem'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Jenis Mutasi')
                    ->options([
                        'sale' => 'Penjualan',
                        'restock' => 'Restok',
                        'adjustment' => 'Penyesuaian',
                    ]),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMutasiStoks::route('/'),
        ];
    }
}
