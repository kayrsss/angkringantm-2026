<?php

namespace App\Filament\Admin\Resources\RiwayatPengirimanResource\Pages;

use App\Filament\Admin\Resources\RiwayatPengirimanResource;
use Filament\Resources\Pages\ListRecords;

class ListRiwayatPengirimen extends ListRecords
{
    protected static string $resource =
        RiwayatPengirimanResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
