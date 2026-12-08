<?php

namespace App\Filament\Admin\Resources\PesananRestokResource\Pages;

use App\Filament\Admin\Resources\PesananRestokResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPesananRestoks extends ListRecords
{
    protected static string $resource =
        PesananRestokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Buat Pesanan Restok')
                ->visible(
                    fn (): bool =>
                        PesananRestokResource::canCreate()
                ),
        ];
    }
}
