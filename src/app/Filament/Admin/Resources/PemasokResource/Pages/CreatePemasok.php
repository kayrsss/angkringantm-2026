<?php

namespace App\Filament\Admin\Resources\PemasokResource\Pages;

use App\Actions\Pemasok\SimpanPemasok;
use App\Filament\Admin\Resources\PemasokResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePemasok extends CreateRecord
{
    protected static string $resource =
        PemasokResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $pengguna = auth()->user();

        abort_unless($pengguna instanceof User, 403);

        return app(SimpanPemasok::class)->buat(
            $data,
            $pengguna
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
