<?php

namespace App\Filament\Admin\Resources\BarangPemasokResource\Pages;

use App\Actions\Pemasok\SimpanBarangPemasok;
use App\Filament\Admin\Resources\BarangPemasokResource;
use App\Models\BarangPemasok;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditBarangPemasok extends EditRecord
{
    protected static string $resource =
        BarangPemasokResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        $pengguna = auth()->user();

        abort_unless($pengguna instanceof User, 403);
        abort_unless($record instanceof BarangPemasok, 404);

        return app(SimpanBarangPemasok::class)->ubah(
            $record,
            $data,
            $pengguna
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Data barang pemasok berhasil diperbarui.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
