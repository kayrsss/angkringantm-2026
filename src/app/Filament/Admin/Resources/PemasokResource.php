<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PemasokResource\Pages;
use App\Models\Pemasok;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PemasokResource extends Resource
{
    protected static ?string $model = Pemasok::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Manajemen Pemasok';

    protected static ?string $navigationLabel = 'Profil Pemasok';

    protected static ?string $modelLabel = 'Pemasok';

    protected static ?string $pluralModelLabel = 'Profil Pemasok';

    protected static ?string $recordTitleAttribute = 'name';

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
        return static::bolehMengakses()
            && (int) $record->singleton_key === 1;
    }

    public static function canCreate(): bool
    {
        return static::bolehMengakses()
            && ! Pemasok::query()->exists();
    }

    public static function canEdit($record): bool
    {
        return static::bolehMengakses()
            && (int) $record->singleton_key === 1;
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
                Forms\Components\Section::make('Identitas Pemasok')
                    ->description(
                        'Masukkan profil pemasok utama angkringan.'
                    )
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Pemasok')
                            ->placeholder(
                                'Nama toko atau perusahaan'
                            )
                            ->required()
                            ->maxLength(150),

                        Forms\Components\TextInput::make('contact_name')
                            ->label('Nama Kontak')
                            ->placeholder(
                                'Nama orang yang bisa dihubungi'
                            )
                            ->maxLength(150),

                        Forms\Components\TextInput::make('phone')
                            ->label('Nomor Telepon / WhatsApp')
                            ->placeholder('Contoh: 08xxxxxxxxxx')
                            ->tel()
                            ->maxLength(30),

                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(150),

                        Forms\Components\Textarea::make('address')
                            ->label('Alamat Pemasok')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Status Pemasok')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Pemasok Aktif')
                            ->helperText(
                                'Jika dinonaktifkan, pemasok tidak ' .
                                'dapat dipilih untuk pesanan restok baru.'
                            )
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Pemasok')
                    ->searchable(),

                Tables\Columns\TextColumn::make('contact_name')
                    ->label('Nama Kontak')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Telepon')
                    ->placeholder('-'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Ubah Profil'),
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
            'index' => Pages\ListPemasoks::route('/'),
            'create' => Pages\CreatePemasok::route('/create'),
            'edit' => Pages\EditPemasok::route('/{record}/edit'),
        ];
    }
}
