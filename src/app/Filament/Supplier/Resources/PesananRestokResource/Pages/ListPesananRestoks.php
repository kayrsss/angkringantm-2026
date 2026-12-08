<?php

namespace App\Filament\Supplier\Resources\PesananRestokResource\Pages;

use App\Filament\Supplier\Resources\PesananRestokResource;
use App\Models\PesananRestok;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPesananRestoks extends ListRecords
{
    protected static string $resource = PesananRestokResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),

            'baru' => Tab::make('Pesanan Baru')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where(
                            'status',
                            PesananRestok::DIAJUKAN
                        )
                ),

            'diproses' => Tab::make('Diproses')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->whereIn('status', [
                            PesananRestok::DIKONFIRMASI,
                            PesananRestok::DIPROSES,
                        ])
                ),

            'pengiriman' => Tab::make('Pengiriman')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->whereIn('status', [
                            PesananRestok::DIKIRIM,
                            PesananRestok::DITERIMA_SEBAGIAN,
                        ])
                ),

            'riwayat' => Tab::make('Riwayat')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->whereIn('status', [
                            PesananRestok::SELESAI,
                            PesananRestok::DITOLAK,
                            PesananRestok::DIBATALKAN,
                        ])
                ),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
