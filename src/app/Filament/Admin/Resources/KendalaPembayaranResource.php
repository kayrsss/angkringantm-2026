<?php

namespace App\Filament\Admin\Resources;

use App\Actions\Pembayaran\TanganiKendalaPembayaran;
use App\Filament\Admin\Resources\KendalaPembayaranResource\Pages;
use App\Models\KendalaPembayaran;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class KendalaPembayaranResource extends Resource
{
    protected static ?string $model =
        KendalaPembayaran::class;

    protected static ?string $navigationIcon =
        'heroicon-o-exclamation-circle';

    protected static ?string $navigationGroup =
        'Transaksi';

    protected static ?string $navigationLabel =
        'Kendala Pembayaran';

    protected static ?string $modelLabel =
        'Kendala Pembayaran';

    protected static ?string $pluralModelLabel =
        'Kendala Pembayaran';

    protected static ?int $navigationSort = 3;

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES ADMIN / KASIR
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | LABEL DAN WARNA STATUS
    |--------------------------------------------------------------------------
    */

    protected static function labelStatus(
        ?string $status
    ): string {
        return filled($status)
            ? KendalaPembayaran::labelStatus($status)
            : '-';
    }

    protected static function warnaStatus(
        ?string $status
    ): string {
        return match ($status) {
            KendalaPembayaran::TERBUKA => 'danger',
            KendalaPembayaran::DITANGANI => 'warning',
            KendalaPembayaran::SELESAI => 'success',
            default => 'gray',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | LABEL JENIS KENDALA
    |--------------------------------------------------------------------------
    */

    protected static function labelJenis(
        ?string $jenis
    ): string {
        return filled($jenis)
            ? KendalaPembayaran::labelJenis($jenis)
            : '-';
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT NOMINAL RUPIAH
    |--------------------------------------------------------------------------
    */

    protected static function formatRupiah(
        mixed $nominal
    ): string {
        if ($nominal === null) {
            return '-';
        }

        return 'Rp ' . number_format(
            (int) $nominal,
            0,
            ',',
            '.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PENGGUNA YANG SEDANG LOGIN
    |--------------------------------------------------------------------------
    */

    protected static function penggunaAktif(): User
    {
        $pengguna = auth()->user();

        abort_unless(
            $pengguna instanceof User
                && static::canViewAny(),
            403,
            'Anda tidak memiliki akses untuk menangani kendala pembayaran.'
        );

        return $pengguna;
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI VALIDASI
    |--------------------------------------------------------------------------
    */

    protected static function tampilkanKesalahan(
        ValidationException $exception
    ): void {
        Notification::make()
            ->title('Penanganan Kendala Gagal')
            ->body(
                $exception->validator->errors()->first()
            )
            ->danger()
            ->send();
    }

    /*
    |--------------------------------------------------------------------------
    | FORM
    |--------------------------------------------------------------------------
    */

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL KENDALA PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    protected static function detailKendala(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | INFORMASI KENDALA
            |--------------------------------------------------------------------------
            */

            Infolists\Components\Section::make(
                'Informasi Kendala'
            )
                ->schema([

                    Infolists\Components\TextEntry::make('id')
                        ->label('ID Kendala'),

                    Infolists\Components\TextEntry::make('issue_type')
                        ->label('Jenis Kendala')
                        ->formatStateUsing(
                            fn (?string $state): string =>
                                static::labelJenis($state)
                        )
                        ->placeholder('-'),

                    Infolists\Components\TextEntry::make('status')
                        ->label('Status Kendala')
                        ->badge()
                        ->formatStateUsing(
                            fn (?string $state): string =>
                                static::labelStatus($state)
                        )
                        ->color(
                            fn (?string $state): string =>
                                static::warnaStatus($state)
                        ),

                    Infolists\Components\TextEntry::make('detected_at')
                        ->label('Waktu Terdeteksi')
                        ->dateTime(
                            'd/m/Y H:i',
                            'Asia/Jakarta'
                        )
                        ->placeholder('-'),

                    Infolists\Components\TextEntry::make('description')
                        ->label('Deskripsi Kendala')
                        ->placeholder('Tidak ada deskripsi.')
                        ->columnSpanFull(),

                ])
                ->columns(2),

            /*
            |--------------------------------------------------------------------------
            | INFORMASI PESANAN DAN PEMBAYARAN
            |--------------------------------------------------------------------------
            */

            Infolists\Components\Section::make(
                'Informasi Pesanan dan Pembayaran'
            )
                ->schema([

                    Infolists\Components\TextEntry::make('order_id')
                        ->label('ID Pesanan')
                        ->placeholder('-'),

                    Infolists\Components\TextEntry::make('pesanan.number')
                        ->label('Nomor Pesanan')
                        ->placeholder('-'),

                    Infolists\Components\TextEntry::make('payment_id')
                        ->label('ID Pembayaran')
                        ->placeholder('-'),

                    Infolists\Components\TextEntry::make('pembayaran.reference')
                        ->label('Referensi Pembayaran')
                        ->placeholder('-')
                        ->copyable(),

                    Infolists\Components\TextEntry::make('provider')
                        ->label('Payment Gateway')
                        ->formatStateUsing(
                            fn (?string $state): string =>
                                filled($state)
                                    ? ucfirst($state)
                                    : '-'
                        )
                        ->placeholder('-'),

                    Infolists\Components\TextEntry::make(
                        'provider_transaction_id'
                    )
                        ->label('Transaction ID')
                        ->placeholder('-')
                        ->copyable()
                        ->columnSpanFull(),

                    Infolists\Components\TextEntry::make('webhook_event_id')
                        ->label('ID Riwayat Webhook')
                        ->placeholder('-'),

                ])
                ->columns(2),

            /*
            |--------------------------------------------------------------------------
            | INFORMASI NOMINAL
            |--------------------------------------------------------------------------
            */

            Infolists\Components\Section::make(
                'Informasi Nominal Pembayaran'
            )
                ->schema([

                    Infolists\Components\TextEntry::make('expected_amount')
                        ->label('Nominal Seharusnya')
                        ->formatStateUsing(
                            fn ($state): string =>
                                static::formatRupiah($state)
                        )
                        ->placeholder('-')
                        ->weight('bold'),

                    Infolists\Components\TextEntry::make('reported_amount')
                        ->label('Nominal Dilaporkan')
                        ->formatStateUsing(
                            fn ($state): string =>
                                static::formatRupiah($state)
                        )
                        ->placeholder('-')
                        ->weight('bold'),

                ])
                ->columns(2),

            /*
            |--------------------------------------------------------------------------
            | INFORMASI PENYELESAIAN
            |--------------------------------------------------------------------------
            */

            Infolists\Components\Section::make(
                'Informasi Penyelesaian Kendala'
            )
                ->schema([

                    Infolists\Components\TextEntry::make('resolved_by')
                        ->label('ID Admin Penyelesai')
                        ->placeholder('Belum diselesaikan'),

                    Infolists\Components\TextEntry::make('penyelesai.name')
                        ->label('Nama Admin Penyelesai')
                        ->placeholder('-'),

                    Infolists\Components\TextEntry::make('resolved_at')
                        ->label('Waktu Penyelesaian')
                        ->dateTime(
                            'd/m/Y H:i',
                            'Asia/Jakarta'
                        )
                        ->placeholder('Belum diselesaikan'),

                    Infolists\Components\TextEntry::make('resolution_notes')
                        ->label('Catatan Penyelesaian')
                        ->placeholder(
                            'Belum ada catatan penyelesaian.'
                        )
                        ->columnSpanFull(),

                ])
                ->columns(2),

            /*
            |--------------------------------------------------------------------------
            | RIWAYAT PENCATATAN
            |--------------------------------------------------------------------------
            */

            Infolists\Components\Section::make(
                'Riwayat Pencatatan'
            )
                ->schema([

                    Infolists\Components\TextEntry::make('created_at')
                        ->label('Waktu Dicatat')
                        ->dateTime(
                            'd/m/Y H:i',
                            'Asia/Jakarta'
                        ),

                    Infolists\Components\TextEntry::make('updated_at')
                        ->label('Terakhir Diperbarui')
                        ->dateTime(
                            'd/m/Y H:i',
                            'Asia/Jakarta'
                        )
                        ->placeholder('-'),

                ])
                ->columns(2),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL KENDALA PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')

            ->poll('30s')

            ->emptyStateHeading(
                'Tidak Ada Kendala Pembayaran'
            )

            ->emptyStateDescription(
                'Kendala pembayaran QRIS yang tercatat ' .
                'di sistem akan ditampilkan di halaman ini.'
            )

            ->emptyStateIcon(
                'heroicon-o-check-circle'
            )

            /*
            |--------------------------------------------------------------------------
            | KOLOM TABEL
            |--------------------------------------------------------------------------
            */

            ->columns([

                Tables\Columns\TextColumn::make('id')
                    ->label('ID Kendala')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('issue_type')
                    ->label('Jenis Kendala')
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            static::labelJenis($state)
                    )
                    ->searchable()
                    ->wrap()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status Kendala')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            static::labelStatus($state)
                    )
                    ->color(
                        fn (?string $state): string =>
                            static::warnaStatus($state)
                    ),

                Tables\Columns\TextColumn::make('detected_at')
                    ->label('Waktu Terdeteksi')
                    ->dateTime(
                        'd/m/Y H:i',
                        'Asia/Jakarta'
                    )
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Dicatat')
                    ->dateTime(
                        'd/m/Y H:i',
                        'Asia/Jakarta'
                    )
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

            ])

            /*
            |--------------------------------------------------------------------------
            | FILTER
            |--------------------------------------------------------------------------
            */

            ->filters([

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Kendala')
                    ->options([
                        KendalaPembayaran::TERBUKA =>
                            'Terbuka',

                        KendalaPembayaran::DITANGANI =>
                            'Sedang Ditangani',

                        KendalaPembayaran::SELESAI =>
                            'Selesai',
                    ]),

                Tables\Filters\Filter::make('periode')
                    ->label('Periode Terdeteksi')
                    ->form([

                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->native(false),

                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->native(false),

                    ])
                    ->query(
                        function (
                            Builder $query,
                            array $data
                        ): Builder {
                            return $query

                                ->when(
                                    $data['tanggal_mulai'] ?? null,
                                    fn (
                                        Builder $query,
                                        $tanggal
                                    ): Builder =>
                                        $query->whereDate(
                                            'detected_at',
                                            '>=',
                                            $tanggal
                                        )
                                )

                                ->when(
                                    $data['tanggal_selesai'] ?? null,
                                    fn (
                                        Builder $query,
                                        $tanggal
                                    ): Builder =>
                                        $query->whereDate(
                                            'detected_at',
                                            '<=',
                                            $tanggal
                                        )
                                );
                        }
                    ),

            ])

            /*
            |--------------------------------------------------------------------------
            | AKSI KENDALA PEMBAYARAN
            |--------------------------------------------------------------------------
            */

            ->actions([

                /*
                |--------------------------------------------------------------------------
                | LIHAT DETAIL
                |--------------------------------------------------------------------------
                */

                Tables\Actions\ViewAction::make('lihatDetail')
                    ->label('Lihat Detail')
                    ->icon('heroicon-o-eye')
                    ->color('info')

                    ->modalHeading(
                        fn (
                            KendalaPembayaran $record
                        ): string =>
                            'Detail Kendala Pembayaran #' .
                            $record->id
                    )

                    ->modalWidth('4xl')

                    ->infolist(
                        static::detailKendala()
                    ),

                /*
                |--------------------------------------------------------------------------
                | MULAI PENANGANAN KENDALA
                |--------------------------------------------------------------------------
                */

                Tables\Actions\Action::make('tangani')
                    ->label('Tangani')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('warning')

                    ->visible(
                        fn (KendalaPembayaran $record): bool =>
                            static::canViewAny()
                            && $record->status ===
                                KendalaPembayaran::TERBUKA
                    )

                    ->requiresConfirmation()

                    ->modalHeading(
                        'Tangani Kendala Pembayaran'
                    )

                    ->modalDescription(
                        'Apakah Anda ingin mulai menangani kendala pembayaran ini?'
                    )

                    ->modalSubmitActionLabel(
                        'Mulai Penanganan'
                    )

                    ->action(
                        function (
                            KendalaPembayaran $record
                        ): void {
                            $pengguna = static::penggunaAktif();

                            try {
                                app(
                                    TanganiKendalaPembayaran::class
                                )->tangani(
                                    $record,
                                    $pengguna
                                );

                                Notification::make()
                                    ->title(
                                        'Kendala Sedang Ditangani'
                                    )
                                    ->body(
                                        'Status kendala berhasil diperbarui.'
                                    )
                                    ->success()
                                    ->send();

                            } catch (
                                ValidationException $exception
                            ) {
                                static::tampilkanKesalahan(
                                    $exception
                                );
                            }
                        }
                    ),

                /*
                |--------------------------------------------------------------------------
                | SELESAIKAN KENDALA
                |--------------------------------------------------------------------------
                */

                Tables\Actions\Action::make('selesaikan')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')

                    ->visible(
                        fn (KendalaPembayaran $record): bool =>
                            static::canViewAny()
                            && $record->status ===
                                KendalaPembayaran::DITANGANI
                    )

                    ->modalHeading(
                        'Selesaikan Kendala Pembayaran'
                    )

                    ->modalDescription(
                        'Pastikan kendala pembayaran telah ditindaklanjuti sebelum menyelesaikannya. Tindakan ini tidak mengubah status pembayaran customer.'
                    )

                    ->modalSubmitActionLabel(
                        'Selesaikan Kendala'
                    )

                    ->modalWidth('lg')

                    ->form([

                        Textarea::make('resolution_notes')
                            ->label('Catatan Penyelesaian')
                            ->placeholder(
                                'Tuliskan hasil pemeriksaan dan tindakan yang telah dilakukan.'
                            )
                            ->helperText(
                                'Jelaskan bagaimana kendala pembayaran ini ditangani. Jangan memasukkan data rahasia pembayaran.'
                            )
                            ->required()
                            ->maxLength(2000)
                            ->rows(5),

                    ])

                    ->action(
                        function (
                            KendalaPembayaran $record,
                            array $data
                        ): void {
                            $pengguna = static::penggunaAktif();

                            try {
                                app(
                                    TanganiKendalaPembayaran::class
                                )->selesaikan(
                                    $record,
                                    $pengguna,
                                    $data['resolution_notes'] ?? ''
                                );

                                Notification::make()
                                    ->title(
                                        'Kendala Berhasil Diselesaikan'
                                    )
                                    ->body(
                                        'Catatan penyelesaian telah disimpan.'
                                    )
                                    ->success()
                                    ->send();

                            } catch (
                                ValidationException $exception
                            ) {
                                static::tampilkanKesalahan(
                                    $exception
                                );
                            }
                        }
                    ),

            ])

            ->bulkActions([]);
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI
    |--------------------------------------------------------------------------
    */

    public static function getRelations(): array
    {
        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN RESOURCE
    |--------------------------------------------------------------------------
    */

    public static function getPages(): array
    {
        return [
            'index' =>
                Pages\ListKendalaPembayarans::route('/'),
        ];
    }
}