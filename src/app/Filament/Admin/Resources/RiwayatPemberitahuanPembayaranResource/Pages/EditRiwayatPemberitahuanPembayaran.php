<?php

namespace App\Filament\Admin\Resources\RiwayatPemberitahuanPembayaranResource\Pages;

use App\Filament\Admin\Resources\RiwayatPemberitahuanPembayaranResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRiwayatPemberitahuanPembayaran extends EditRecord
{
    protected static string $resource = RiwayatPemberitahuanPembayaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
