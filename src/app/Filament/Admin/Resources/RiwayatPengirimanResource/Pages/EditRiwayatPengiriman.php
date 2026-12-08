<?php

namespace App\Filament\Admin\Resources\RiwayatPengirimanResource\Pages;

use App\Filament\Admin\Resources\RiwayatPengirimanResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRiwayatPengiriman extends EditRecord
{
    protected static string $resource = RiwayatPengirimanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
