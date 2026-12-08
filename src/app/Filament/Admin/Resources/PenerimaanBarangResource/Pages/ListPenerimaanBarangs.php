<?php

namespace App\Filament\Admin\Resources\PenerimaanBarangResource\Pages;

use App\Actions\Restok\TerimaBarangRestok;
use App\Filament\Admin\Resources\PenerimaanBarangResource;
use App\Models\PesananRestok;
use App\Models\RincianPesananRestok;
use App\Models\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPenerimaanBarangs extends ListRecords
{
    protected static string $resource =
        PenerimaanBarangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('terimaBarang')
                ->label('Terima Barang')
                ->icon('heroicon-o-inbox-arrow-down')
                ->color('success')
                ->visible(
                    fn (): bool =>
                        (auth()->user()?->hasRole('admin_kasir') ?? false)
                        && PesananRestok::query()
                            ->whereIn('status', [
                                PesananRestok::DIKIRIM,
                                PesananRestok::DITERIMA_SEBAGIAN,
                            ])
                            ->exists()
                )
                ->modalHeading('Catat Penerimaan Barang')
                ->modalDescription(
                    'Masukkan jumlah barang yang benar-benar diterima.'
                )
                ->modalWidth('3xl')
                ->modalSubmitActionLabel('Simpan Penerimaan')
                ->form([
                    Forms\Components\Select::make('restock_order_id')
                        ->label('Pesanan Restok')
                        ->options(
                            fn (): array =>
                                PesananRestok::query()
                                    ->whereIn('status', [
                                        PesananRestok::DIKIRIM,
                                        PesananRestok::DITERIMA_SEBAGIAN,
                                    ])
                                    ->orderByDesc('id')
                                    ->pluck('number', 'id')
                                    ->all()
                        )
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(
                            fn (Forms\Set $set) =>
                                $set('items', [])
                        ),

                    Forms\Components\Repeater::make('items')
                        ->label('Barang yang Diterima')
                        ->schema([
                            Forms\Components\Select::make(
                                'restock_order_item_id'
                            )
                                ->label('Nama Barang')
                                ->options(
                                    function (Forms\Get $get): array {
                                        $orderId = (int) $get(
                                            '../../restock_order_id'
                                        );

                                        if ($orderId <= 0) {
                                            return [];
                                        }

                                        return RincianPesananRestok::query()
                                            ->where(
                                                'restock_order_id',
                                                $orderId
                                            )
                                            ->whereColumn(
                                                'received_quantity',
                                                '<',
                                                'quantity'
                                            )
                                            ->orderBy('id')
                                            ->get()
                                            ->mapWithKeys(
                                                function ($rincian): array {
                                                    $sisa =
                                                        $rincian->quantity
                                                        - $rincian->received_quantity;

                                                    return [
                                                        $rincian->id =>
                                                            $rincian->product_name .
                                                            ' (Sisa: ' .
                                                            $sisa . ')',
                                                    ];
                                                }
                                            )
                                            ->all();
                                    }
                                )
                                ->searchable()
                                ->distinct()
                                ->required(),

                            Forms\Components\TextInput::make('quantity')
                                ->label('Jumlah Diterima')
                                ->numeric()
                                ->rules([
                                    'integer',
                                    'min:1',
                                    'max:10000',
                                ])
                                ->required(),
                        ])
                        ->columns(2)
                        ->minItems(1)
                        ->maxItems(17)
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->addActionLabel('Tambah Barang')
                        ->required(),

                    Forms\Components\Textarea::make('notes')
                        ->label('Catatan Penerimaan')
                        ->placeholder(
                            'Contoh: 8 barang lainnya belum dikirim.'
                        )
                        ->rows(3)
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    $pengguna = auth()->user();

                    abort_unless(
                        $pengguna instanceof User,
                        403
                    );

                    $pesanan = PesananRestok::query()
                        ->findOrFail(
                            (int) $data['restock_order_id']
                        );

                    app(TerimaBarangRestok::class)->jalankan(
                        $pesanan,
                        $data['items'],
                        $pengguna,
                        $data['notes'] ?? null
                    );

                    Notification::make()
                        ->title('Penerimaan barang berhasil dicatat.')
                        ->body(
                            'Stok dan status restok sudah diperbarui.'
                        )
                        ->success()
                        ->send();
                }),
        ];
    }
}
