<?php

namespace App\Filament\Admin\Resources\PeringatanStokResource\Pages;

use App\Filament\Admin\Resources\PeringatanStokResource;
use Filament\Resources\Pages\ListRecords;

class ListPeringatanStoks extends ListRecords
{
    protected static string $resource =
        PeringatanStokResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
