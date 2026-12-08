<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PenerimaanBarangResource\Pages;
use App\Models\PenerimaanBarang;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class PenerimaanBarangResource extends Resource
{
    protected static ?string $model = PenerimaanBarang::class;

    protected static ?string $navigationIcon =
        'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationGroup =
        'Manajemen Pemasok';

    protected static ?string $navigationLabel =
        'Penerimaan Barang';

    protected static ?string $modelLabel =
        'Penerimaan Barang';

    protected static ?string $pluralModelLabel =
        'Penerimaan Barang';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    public static function canView($record): bool
    {
        return static::canViewAny();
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
            ->with([
                'pesananRestok',
                'penerima',
            ])
            ->withSum('rincian', 'quantity');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor Penerimaan')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make(
                    'pesananRestok.number'
                )
                    ->label('Pesanan Restok')
                    ->searchable(),

                Tables\Columns\TextColumn::make(
                    'rincian_sum_quantity'
                )
                    ->label('Jumlah Barang Diterima')
                    ->default(0),

                Tables\Columns\TextColumn::make('penerima.name')
                    ->label('Diterima Oleh')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('received_at')
                    ->label('Tanggal Penerimaan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\Action::make('lihatRincian')
                    ->label('Lihat Rincian')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(
                        fn (PenerimaanBarang $record): string =>
                            'Penerimaan ' . $record->number
                    )
                    ->modalWidth('4xl')
                    ->modalContent(
                        fn (PenerimaanBarang $record): View =>
                            view(
                                'filament.admin.restock.penerimaan',
                                [
                                    'penerimaan' =>
                                        $record->loadMissing([
                                            'rincian.rincianPesananRestok',
                                            'pesananRestok',
                                        ]),
                                ]
                            )
                    )
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' =>
                Pages\ListPenerimaanBarangs::route('/'),
        ];
    }
}
