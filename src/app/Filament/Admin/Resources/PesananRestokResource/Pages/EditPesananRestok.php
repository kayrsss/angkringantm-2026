<?php

namespace App\Filament\Admin\Resources\PesananRestokResource\Pages;

use App\Filament\Admin\Resources\PesananRestokResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPesananRestok extends EditRecord
{
    protected static string $resource = PesananRestokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
