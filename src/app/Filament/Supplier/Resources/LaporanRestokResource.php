<?php

namespace App\Filament\Supplier\Resources;

use App\Filament\Supplier\Resources\LaporanRestokResource\Pages;
use App\Models\PesananRestok;
use App\Models\RiwayatPengiriman;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class LaporanRestokResource extends Resource
{
    protected static ?string $model = PesananRestok::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Laporan Supplier';

    protected static ?string $modelLabel = 'Laporan Transaksi';

    protected static ?string $pluralModelLabel = 'Laporan Pembelian & Pengiriman';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'number';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([
            'supplier',
            'super_admin',
            'Super Admin',
        ]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['pembuat', 'pemasok'])
            ->withCount('rincian');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Pesanan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor Pesanan')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('pembuat.name')
                    ->label('Diajukan Oleh'),

                Tables\Columns\TextColumn::make('rincian_count')
                    ->label('Jenis Barang'),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Nilai Pesanan')
                    ->formatStateUsing(
                        fn ($state): string => 'Rp ' . number_format(
                            (float) $state,
                            0,
                            ',',
                            '.'
                        )
                    )
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->label('Total nilai pesanan')
                            ->money('IDR', locale: 'id')
                    ),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string =>
                            PesananRestok::labelStatus($state)
                    )
                    ->color(
                        fn (string $state): string => match ($state) {
                            PesananRestok::SELESAI => 'success',

                            PesananRestok::DITOLAK,
                            PesananRestok::DIBATALKAN => 'danger',

                            PesananRestok::DIKIRIM,
                            PesananRestok::DITERIMA_SEBAGIAN => 'warning',

                            default => 'info',
                        }
                    ),

                Tables\Columns\TextColumn::make('nomor_pengiriman')
                    ->label('Nomor Pengiriman')
                    ->getStateUsing(
                        fn (PesananRestok $record): string =>
                            (string) (
                                RiwayatPengiriman::query()
                                    ->where(
                                        'restock_order_id',
                                        $record->id
                                    )
                                    ->whereNotNull('tracking_number')
                                    ->orderByDesc('created_at')
                                    ->orderByDesc('id')
                                    ->value('tracking_number') ?: '-'
                            )
                    )
                    ->copyable(),
            ])
            ->filters([
                Filter::make('periode')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('dari')
                            ->label('Dari Tanggal'),

                        DatePicker::make('sampai')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(
                        fn (
                            Builder $query,
                            array $data
                        ): Builder =>
                            $query
                                ->when(
                                    $data['dari'] ?? null,
                                    fn (
                                        Builder $query,
                                        $tanggal
                                    ): Builder =>
                                        $query->whereDate(
                                            'created_at',
                                            '>=',
                                            $tanggal
                                        )
                                )
                                ->when(
                                    $data['sampai'] ?? null,
                                    fn (
                                        Builder $query,
                                        $tanggal
                                    ): Builder =>
                                        $query->whereDate(
                                            'created_at',
                                            '<=',
                                            $tanggal
                                        )
                                )
                    ),

                SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options([
                        PesananRestok::DIAJUKAN =>
                            'Diajukan',

                        PesananRestok::DIKONFIRMASI =>
                            'Dikonfirmasi',

                        PesananRestok::DIPROSES =>
                            'Diproses',

                        PesananRestok::DIKIRIM =>
                            'Dikirim',

                        PesananRestok::DITERIMA_SEBAGIAN =>
                            'Diterima Sebagian',

                        PesananRestok::SELESAI =>
                            'Selesai',

                        PesananRestok::DITOLAK =>
                            'Ditolak',

                        PesananRestok::DIBATALKAN =>
                            'Dibatalkan',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('riwayat')
                    ->label('Lihat Rincian')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(
                        fn (PesananRestok $record): string =>
                            'Rincian ' . $record->number
                    )
                    ->modalWidth('5xl')
                    ->modalContent(
                        fn (PesananRestok $record): View =>
                            view(
                                'filament.admin.restock.rincian',
                                [
                                    'pesanan' => $record->loadMissing([
                                        'rincian.barangPemasok',
                                        'pemasok',
                                        'pembuat',
                                    ]),
                                ]
                            )
                    )
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLaporanRestoks::route('/'),
        ];
    }
}
