<?php

namespace App\Filament\Admin\Resources\BarangPemasokResource\Pages;

use App\Actions\Pemasok\SimpanBarangPemasok;
use App\Filament\Admin\Resources\BarangPemasokResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBarangPemasok extends CreateRecord
{
    protected static string $resource =
        BarangPemasokResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $pengguna = auth()->user();

        abort_unless($pengguna instanceof User, 403);

        return app(SimpanBarangPemasok::class)->buat(
            $data,
            $pengguna
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Barang berhasil ditambahkan ke katalog.';
    }
}
