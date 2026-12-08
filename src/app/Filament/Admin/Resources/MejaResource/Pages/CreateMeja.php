<?php

namespace App\Filament\Admin\Resources\MejaResource\Pages;

use App\Filament\Admin\Resources\MejaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMeja extends CreateRecord
{
    protected static string $resource =
        MejaResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
