<?php

namespace App\Filament\Admin\Resources;

use App\Actions\Meja\PutarTokenMeja;
use App\Filament\Admin\Resources\MejaResource\Pages;
use App\Models\Meja;
use App\Models\User;
use App\Services\Meja\QrMeja;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;

class MejaResource extends Resource
{
    protected static ?string $model = Meja::class;

    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationGroup = 'Manajemen Meja';

    protected static ?string $navigationLabel = 'Daftar Meja';

    protected static ?string $modelLabel = 'Meja';

    protected static ?string $pluralModelLabel = 'Daftar Meja';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?int $navigationSort = 1;

    protected static function bolehMengakses(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::bolehMengakses();
    }

    public static function canView($record): bool
    {
        return static::bolehMengakses();
    }

    public static function canCreate(): bool
    {
        return static::bolehMengakses();
    }

    public static function canEdit($record): bool
    {
        return static::bolehMengakses();
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Meja')
                    ->description(
                        'Atur nomor dan status meja angkringan.'
                    )
                    ->schema([
                        Forms\Components\TextInput::make('number')
                            ->label('Nomor Meja')
                            ->placeholder('Contoh: 1')
                            ->numeric()
                            ->rules([
                                'integer',
                                'min:1',
                                'max:65535',
                            ])
                            ->unique(ignoreRecord: true)
                            ->required(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Meja Aktif')
                            ->helperText(
                                'Meja nonaktif tidak dapat digunakan ' .
                                'untuk membuat pesanan baru.'
                            )
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor Meja')
                    ->formatStateUsing(
                        fn ($state): string => 'Meja ' . $state
                    )
                    ->sortable()
                    ->searchable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('alamat_menu')
                    ->label('Tautan Menu')
                    ->getStateUsing(
                        fn (Meja $record): string =>
                            $record->urlMenu()
                    )
                    ->limit(35)
                    ->copyable()
                    ->copyMessage(
                        'Tautan menu berhasil disalin.'
                    ),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Meja')
                    ->placeholder('Semua Meja')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->actions([
                Tables\Actions\Action::make('lihatQr')
                    ->label('Lihat QR')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->modalHeading(
                        fn (Meja $record): string =>
                            'QR Code Meja ' . $record->number
                    )
                    ->modalContent(
                        fn (Meja $record): View =>
                            view('filament.admin.meja.qr', [
                                'meja' => $record,
                                'qrSvg' => app(QrMeja::class)
                                    ->renderSvg($record),
                                'urlMenu' => $record->urlMenu(),
                            ])
                    )
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),

                Tables\Actions\EditAction::make()
                    ->label('Ubah'),

                Tables\Actions\Action::make('gantiQr')
                    ->label('Ganti QR')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(
                        fn (): bool => static::bolehMengakses()
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Ganti Token QR Meja')
                    ->modalDescription(
                        'Token QR lama akan dibatalkan. ' .
                        'QR Code yang sudah dicetak sebelumnya ' .
                        'harus diganti dengan QR Code baru.'
                    )
                    ->modalSubmitActionLabel('Ya, Ganti QR')
                    ->action(function (Meja $record): void {
                        abort_unless(
                            static::bolehMengakses(),
                            403
                        );

                        $pengguna = auth()->user();

                        if (! $pengguna instanceof User) {
                            abort(403);
                        }

                        app(PutarTokenMeja::class)->jalankan(
                            $record,
                            $pengguna
                        );

                        Notification::make()
                            ->title('Token QR berhasil diganti.')
                            ->body(
                                'Cetak ulang QR Code meja ini ' .
                                'karena QR lama sudah tidak berlaku.'
                            )
                            ->success()
                            ->send();
                    }),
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
            'index' => Pages\ListMejas::route('/'),
            'create' => Pages\CreateMeja::route('/create'),
            'edit' => Pages\EditMeja::route('/{record}/edit'),
        ];
    }
}
