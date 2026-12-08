<?php

namespace App\Filament\Supplier\Resources\BarangPemasokResource\Pages;

use App\Filament\Supplier\Resources\BarangPemasokResource;
use Filament\Resources\Pages\ListRecords;

class ListBarangPemasoks extends ListRecords
{
    protected static string $resource = BarangPemasokResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
