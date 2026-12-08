<?php

namespace App\Filament\Supplier\Resources\Pages;

use App\Filament\Supplier\Resources\RestockOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListPesananRestok extends ListRecords
{
    protected static string $resource = RestockOrderResource::class;
}
