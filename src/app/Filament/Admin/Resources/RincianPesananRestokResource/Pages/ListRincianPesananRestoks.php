<?php

namespace App\Filament\Admin\Resources\RincianPesananRestokResource\Pages;

use App\Filament\Admin\Resources\RincianPesananRestokResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRincianPesananRestoks extends ListRecords
{
    protected static string $resource = RincianPesananRestokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
