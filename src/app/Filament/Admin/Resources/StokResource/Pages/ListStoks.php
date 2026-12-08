<?php

namespace App\Filament\Admin\Resources\StokResource\Pages;

use App\Filament\Admin\Resources\StokResource;
use Filament\Resources\Pages\ListRecords;

class ListStoks extends ListRecords
{
    protected static string $resource =
        StokResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
