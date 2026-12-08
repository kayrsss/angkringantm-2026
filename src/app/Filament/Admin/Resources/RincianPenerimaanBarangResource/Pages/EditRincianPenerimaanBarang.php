<?php

namespace App\Filament\Admin\Resources\RincianPenerimaanBarangResource\Pages;

use App\Filament\Admin\Resources\RincianPenerimaanBarangResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRincianPenerimaanBarang extends EditRecord
{
    protected static string $resource = RincianPenerimaanBarangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
