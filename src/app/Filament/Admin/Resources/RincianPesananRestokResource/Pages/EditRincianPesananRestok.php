<?php

namespace App\Filament\Admin\Resources\RincianPesananRestokResource\Pages;

use App\Filament\Admin\Resources\RincianPesananRestokResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRincianPesananRestok extends EditRecord
{
    protected static string $resource = RincianPesananRestokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
