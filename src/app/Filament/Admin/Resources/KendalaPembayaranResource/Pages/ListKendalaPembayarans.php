<?php

namespace App\Filament\Admin\Resources\KendalaPembayaranResource\Pages;

use App\Filament\Admin\Resources\KendalaPembayaranResource;
use Filament\Resources\Pages\ListRecords;

class ListKendalaPembayarans extends ListRecords
{
    protected static string $resource =
        KendalaPembayaranResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
