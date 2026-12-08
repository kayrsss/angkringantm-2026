<?php

namespace App\Filament\Admin\Resources\BarangPemasokResource\Pages;

use App\Filament\Admin\Resources\BarangPemasokResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBarangPemasoks extends ListRecords
{
    protected static string $resource =
        BarangPemasokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Barang Katalog')
                ->visible(
                    fn (): bool =>
                        BarangPemasokResource::canCreate()
                ),
        ];
    }
}
