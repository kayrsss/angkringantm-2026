<?php

namespace App\Filament\Admin\Resources\PemasokResource\Pages;

use App\Actions\Pemasok\SimpanPemasok;
use App\Filament\Admin\Resources\PemasokResource;
use App\Models\Pemasok;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPemasok extends EditRecord
{
    protected static string $resource =
        PemasokResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        $pengguna = auth()->user();

        abort_unless($pengguna instanceof User, 403);
        abort_unless($record instanceof Pemasok, 404);

        return app(SimpanPemasok::class)->ubah(
            $record,
            $data,
            $pengguna
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        // Tidak ada tombol hapus pemasok.
        return [];
    }
}
