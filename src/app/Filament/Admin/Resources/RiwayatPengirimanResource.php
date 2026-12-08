<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\RiwayatPengirimanResource\Pages;
use App\Models\PesananRestok;
use App\Models\RiwayatPengiriman;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RiwayatPengirimanResource extends Resource
{
    protected static ?string $model = RiwayatPengiriman::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Manajemen Pemasok';

    protected static ?string $navigationLabel = 'Riwayat Pengiriman';

    protected static ?string $modelLabel = 'Riwayat Pengiriman';

    protected static ?string $pluralModelLabel = 'Riwayat Pengiriman';

    protected static ?int $navigationSort = 4;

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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'pesananRestok',
                'pembuat',
            ]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('pesananRestok.number')
                    ->label('Nomor Pesanan')
                    ->searchable(),

                Tables\Columns\TextColumn::make('from_status')
                    ->label('Status Sebelumnya')
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            $state
                                ? PesananRestok::labelStatus($state)
                                : '-'
                    ),

                Tables\Columns\TextColumn::make('to_status')
                    ->label('Status Terbaru')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            $state
                                ? PesananRestok::labelStatus($state)
                                : '-'
                    )
                    ->color(
                        fn (?string $state): string => match ($state) {
                            PesananRestok::DIKONFIRMASI => 'info',
                            PesananRestok::DIPROSES => 'warning',
                            PesananRestok::DIKIRIM => 'success',
                            PesananRestok::DITERIMA_SEBAGIAN => 'warning',
                            PesananRestok::SELESAI => 'success',
                            PesananRestok::DITOLAK,
                            PesananRestok::DIBATALKAN => 'danger',
                            default => 'gray',
                        }
                    ),

                Tables\Columns\TextColumn::make('tracking_number')
                    ->label('Nomor Pengiriman')
                    ->placeholder('-')
                    ->copyable(),

                Tables\Columns\TextColumn::make('notes')
                    ->label('Catatan')
                    ->placeholder('-')
                    ->limit(60)
                    ->tooltip(
                        fn (RiwayatPengiriman $record): ?string =>
                            $record->notes
                    ),

                Tables\Columns\TextColumn::make('pembuat.name')
                    ->label('Dicatat Oleh')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Perubahan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('to_status')
                    ->label('Status')
                    ->options([
                        PesananRestok::DIKONFIRMASI => 'Dikonfirmasi',
                        PesananRestok::DIPROSES => 'Diproses',
                        PesananRestok::DIKIRIM => 'Dikirim',
                        PesananRestok::DITERIMA_SEBAGIAN => 'Diterima Sebagian',
                        PesananRestok::SELESAI => 'Selesai',
                        PesananRestok::DITOLAK => 'Ditolak',
                        PesananRestok::DIBATALKAN => 'Dibatalkan',
                    ]),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRiwayatPengirimen::route('/'),
        ];
    }
}
