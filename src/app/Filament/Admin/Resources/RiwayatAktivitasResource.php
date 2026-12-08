<?php

namespace App\Filament\Admin\Resources;

use App\Models\RiwayatAktivitas;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;

class RiwayatAktivitasResource extends Resource
{
    protected static ?string $model = RiwayatAktivitas::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function canViewAny(): bool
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
            ->columns([])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [];
    }
}
