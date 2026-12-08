<?php

namespace App\Filament\Admin\Resources\StokResource\Pages;

use App\Filament\Admin\Resources\StokResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStok extends EditRecord
{
    protected static string $resource = StokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
