<?php

namespace App\Filament\Admin\Resources\PeringatanStokResource\Pages;

use App\Filament\Admin\Resources\PeringatanStokResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPeringatanStok extends EditRecord
{
    protected static string $resource = PeringatanStokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
