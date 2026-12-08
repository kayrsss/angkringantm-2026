<?php

namespace App\Filament\Supplier\Resources;

use App\Actions\Restok\UbahStatusRestok;
use App\Filament\Supplier\Resources\PesananRestokResource\Pages;
use App\Models\PesananRestok;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PesananRestokResource extends Resource
{
    protected static ?string $model = PesananRestok::class;

    protected static ?string $navigationIcon =
        'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Pesanan Restok';

    protected static ?string $modelLabel = 'Pesanan Restok';

    protected static ?string $pluralModelLabel = 'Pesanan Restok';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('supplier') ?? false;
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
            ->whereHas('pemasok', function (Builder $query): void {
                $query->where('singleton_key', 1);
            })
            ->with([
                'pemasok',
                'pembuat',
            ])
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
                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor Pesanan')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Pesanan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('pembuat.name')
                    ->label('Diajukan Oleh')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('rincian_count')
                    ->label('Jenis Barang'),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total Pembelian')
                    ->formatStateUsing(
                        fn ($state): string =>
                            'Rp ' . number_format(
                                (int) $state,
                                0,
                                ',',
                                '.'
                            )
                    )
                    ->sortable(),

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
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options([
                        PesananRestok::DIAJUKAN => 'Diajukan',
                        PesananRestok::DIKONFIRMASI => 'Dikonfirmasi',
                        PesananRestok::DIPROSES => 'Diproses',
                        PesananRestok::DIKIRIM => 'Dikirim',
                        PesananRestok::DITERIMA_SEBAGIAN => 'Diterima Sebagian',
                        PesananRestok::SELESAI => 'Selesai',
                        PesananRestok::DITOLAK => 'Ditolak',
                        PesananRestok::DIBATALKAN => 'Dibatalkan',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('lihatRincian')
                    ->label('Lihat Rincian')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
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

                Tables\Actions\Action::make('konfirmasi')
                    ->label('Konfirmasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(
                        fn (PesananRestok $record): bool =>
                            $record->status === PesananRestok::DIAJUKAN
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pesanan Restok')
                    ->action(function (PesananRestok $record): void {
                        self::jalankanStatus(
                            $record,
                            PesananRestok::DIKONFIRMASI
                        );
                    }),

                Tables\Actions\Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(
                        fn (PesananRestok $record): bool =>
                            $record->status === PesananRestok::DIAJUKAN
                    )
                    ->modalHeading('Tolak Pesanan Restok')
                    ->form([
                        Forms\Components\Textarea::make('notes')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->maxLength(1000)
                            ->rows(3),
                    ])
                    ->action(function (
                        PesananRestok $record,
                        array $data
                    ): void {
                        self::jalankanStatus(
                            $record,
                            PesananRestok::DITOLAK,
                            $data['notes']
                        );
                    }),

                Tables\Actions\Action::make('proses')
                    ->label('Mulai Proses')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->color('info')
                    ->visible(
                        fn (PesananRestok $record): bool =>
                            $record->status === PesananRestok::DIKONFIRMASI
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Mulai Siapkan Barang')
                    ->action(function (PesananRestok $record): void {
                        self::jalankanStatus(
                            $record,
                            PesananRestok::DIPROSES
                        );
                    }),

                Tables\Actions\Action::make('kirim')
                    ->label('Kirim Barang')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->visible(
                        fn (PesananRestok $record): bool =>
                            $record->status === PesananRestok::DIPROSES
                    )
                    ->modalHeading('Konfirmasi Pengiriman Barang')
                    ->form([
                        Forms\Components\TextInput::make('nama_pengantar')
                            ->label('Nama Pengantar Barang')
                            ->placeholder('Contoh: Budi')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\TextInput::make('no_hp_pengantar')
                            ->label('Nomor HP Pengantar')
                            ->placeholder('Contoh: 081234567890')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->rule(
                                'regex:/^(?:\+62|62|0)8[0-9]{8,11}$/'
                            ),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Pengiriman (Opsional)')
                            ->placeholder(
                                'Contoh: Barang diantar langsung ke angkringan'
                            )
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (
                        PesananRestok $record,
                        array $data,
                        Tables\Actions\Action $action
                    ): void {
                        try {
                            self::jalankanStatus(
                                $record,
                                PesananRestok::DIKIRIM,
                                $data['notes'] ?? null,
                                null,
                                $data['nama_pengantar'],
                                $data['no_hp_pengantar']
                            );
                        } catch (ValidationException $exception) {
                            $pesanKesalahan = collect(
                                $exception->errors()
                            )->flatten()->filter()->implode(' ');

                            Notification::make()
                                ->title('Pengiriman barang gagal.')
                                ->body(
                                    $pesanKesalahan !== ''
                                        ? $pesanKesalahan
                                        : 'Periksa kembali data pengiriman.'
                                )
                                ->danger()
                                ->persistent()
                                ->send();

                            // Pertahankan modal jika validasi bisnis gagal.
                            $action->halt();
                        }
                    }),
            ])
            ->bulkActions([]);
    }

    private static function jalankanStatus(
        PesananRestok $pesanan,
        string $status,
        ?string $catatan = null,
        ?string $nomorPengiriman = null,
        ?string $namaPengantar = null,
        ?string $noHpPengantar = null
    ): void {
        $pengguna = auth()->user();

        abort_unless($pengguna instanceof User, 403);

        app(UbahStatusRestok::class)->jalankan(
            $pesanan,
            $status,
            $pengguna,
            $catatan,
            $nomorPengiriman,
            $namaPengantar,
            $noHpPengantar
        );

        Notification::make()
            ->title('Status pesanan restok berhasil diperbarui.')
            ->success()
            ->send();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPesananRestoks::route('/'),
        ];
    }
}
