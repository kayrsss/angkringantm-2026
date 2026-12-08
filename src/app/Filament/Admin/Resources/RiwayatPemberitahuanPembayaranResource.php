<?php

namespace App\Filament\Admin\Resources;

use App\Models\RiwayatPemberitahuanPembayaran;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RiwayatPemberitahuanPembayaranResource extends Resource
{
    protected static ?string $model =
        RiwayatPemberitahuanPembayaran::class;

    protected static ?string $navigationIcon =
        'heroicon-o-bell-alert';

    protected static ?string $navigationGroup =
        'Transaksi';

    protected static ?string $navigationLabel =
        'Riwayat Pemberitahuan Pembayaran';

    protected static ?string $modelLabel =
        'Riwayat Pemberitahuan Pembayaran';

    protected static ?string $pluralModelLabel =
        'Riwayat Pemberitahuan Pembayaran';

    protected static bool $shouldRegisterNavigation = false;

    public static function canViewAny(): bool
    {
        return false;
    }

    public static function canView($record): bool
    {
        return false;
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

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID Pemberitahuan'),
            ])
            ->filters([])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [];
    }
}
