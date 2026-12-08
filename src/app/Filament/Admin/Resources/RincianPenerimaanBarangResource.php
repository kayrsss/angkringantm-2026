<?php

namespace App\Filament\Admin\Resources;

use App\Models\RincianPenerimaanBarang;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RincianPenerimaanBarangResource extends Resource
{
    protected static ?string $model =
        RincianPenerimaanBarang::class;

    protected static ?string $navigationIcon =
        'heroicon-o-list-bullet';

    protected static ?string $navigationLabel =
        'Rincian Penerimaan Barang';

    protected static ?string $modelLabel =
        'Rincian Penerimaan Barang';

    protected static ?string $pluralModelLabel =
        'Rincian Penerimaan Barang';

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
                    ->label('ID Rincian Penerimaan'),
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
