<?php

namespace App\Filament\Admin\Resources\KendalaPembayaranResource\Pages;

use App\Filament\Admin\Resources\KendalaPembayaranResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditKendalaPembayaran extends EditRecord
{
    protected static string $resource = KendalaPembayaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
