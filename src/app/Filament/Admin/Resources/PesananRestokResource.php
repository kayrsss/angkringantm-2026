<?php

namespace App\Filament\Admin\Resources;

use App\Actions\Restok\TerimaBarangRestok;
use App\Actions\Restok\UbahStatusRestok;
use App\Filament\Admin\Resources\PesananRestokResource\Pages;
use App\Models\BarangPemasok;
use App\Models\Pemasok;
use App\Models\PesananRestok;
use App\Models\Produk;
use App\Models\RincianPesananRestok;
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

    protected static ?string $navigationGroup =
        'Manajemen Pemasok';

    protected static ?string $navigationLabel =
        'Pesanan Restok';

    protected static ?string $modelLabel =
        'Pesanan Restok';

    protected static ?string $pluralModelLabel =
        'Daftar Pesanan Restok';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?int $navigationSort = 3;

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES ADMIN / KASIR
    |--------------------------------------------------------------------------
    */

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
        if (! static::bolehMengakses()) {
            return false;
        }

        $pemasok = Pemasok::utama();

        return $pemasok !== null
            && $pemasok->is_active
            && BarangPemasok::dapatDirestok()->exists();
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
    | QUERY DATA PESANAN RESTOK
    |--------------------------------------------------------------------------
    */

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'pemasok',
                'pembuat',
            ])
            ->withCount([
                'rincian',

                'rincian as rincian_terhubung_count' =>
                    fn (Builder $query): Builder =>
                        $query->whereNotNull('product_id'),
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FORM PEMBUATAN PESANAN RESTOK
    |--------------------------------------------------------------------------
    */

    public static function form(Form $form): Form
    {
        return $form->schema([

            /*
            |--------------------------------------------------------------------------
            | INFORMASI PESANAN
            |--------------------------------------------------------------------------
            */

            Forms\Components\Section::make('Informasi Pesanan')
                ->schema([

                    Forms\Components\Placeholder::make('supplier')
                        ->label('Pemasok')
                        ->content(
                            fn (): string =>
                                Pemasok::utama()?->name
                                ?? 'Belum terdaftar'
                        ),

                    Forms\Components\Textarea::make('notes')
                        ->label('Catatan untuk Pemasok')
                        ->rows(3)
                        ->maxLength(1000)
                        ->placeholder(
                            'Contoh: Mohon kirim barang dalam kondisi baik.'
                        ),

                ]),

            /*
            |--------------------------------------------------------------------------
            | DAFTAR BARANG YANG DIPESAN
            |--------------------------------------------------------------------------
            */

            Forms\Components\Section::make(
                'Daftar Barang yang Dipesan'
            )
                ->description(
                    'Jumlah dihitung dalam satuan pembelian ' .
                    'seperti renceng, pak, dus, atau kilogram. ' .
                    'Penambahan stok menu hanya berlaku untuk ' .
                    'barang yang sudah terhubung ke produk.'
                )
                ->schema([

                    Forms\Components\Repeater::make('items')
                        ->label('Barang Restok')
                        ->schema([

                            Forms\Components\Select::make(
                                'supplier_item_id'
                            )
                                ->label('Nama Barang Supplier')
                                ->options(
                                    fn (): array =>
                                        BarangPemasok::dapatDirestok()
                                            ->with('produk')
                                            ->orderBy('name')
                                            ->get()
                                            ->mapWithKeys(
                                                function (
                                                    BarangPemasok $barang
                                                ): array {
                                                    $kemasan =
                                                        $barang->unit .
                                                        ' isi ' .
                                                        number_format(
                                                            (int) $barang->pack_quantity,
                                                            0,
                                                            ',',
                                                            '.'
                                                        ) .
                                                        ' ' .
                                                        $barang->base_unit;

                                                    $keterangan =
                                                        $barang->product_id === null
                                                            ? 'Belum terhubung ke stok menu'
                                                            : 'Stok: ' .
                                                                (
                                                                    $barang->produk?->name
                                                                    ?? 'Produk tidak ditemukan'
                                                                );

                                                    return [
                                                        $barang->id =>
                                                            $barang->name .
                                                            ' — ' .
                                                            $kemasan .
                                                            ' — Rp ' .
                                                            number_format(
                                                                (int) $barang->purchase_price,
                                                                0,
                                                                ',',
                                                                '.'
                                                            ) .
                                                            ' — ' .
                                                            $keterangan,
                                                    ];
                                                }
                                            )
                                            ->all()
                                )
                                ->searchable()
                                ->required()
                                ->distinct(),

                            Forms\Components\TextInput::make('quantity')
                                ->label('Jumlah Kemasan Dipesan')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(10000)
                                ->default(1)
                                ->required(),

                        ])
                        ->columns(2)
                        ->minItems(1)
                        ->maxItems(20)
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->addActionLabel('Tambah Barang')
                        ->required(),

                ]),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL PESANAN RESTOK
    |--------------------------------------------------------------------------
    */

    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')

            /*
            |--------------------------------------------------------------------------
            | KOLOM TABEL
            |--------------------------------------------------------------------------
            */

            ->columns([

                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor Pesanan')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('pemasok.name')
                    ->label('Pemasok'),

                Tables\Columns\TextColumn::make('rincian_count')
                    ->label('Jenis Barang'),

                Tables\Columns\TextColumn::make(
                    'rincian_terhubung_count'
                )
                    ->label('Terkait Stok')
                    ->formatStateUsing(
                        fn ($state, PesananRestok $record): string =>
                            (int) $state . ' dari ' .
                            (int) $record->rincian_count
                    ),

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

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Pesanan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])

            /*
            |--------------------------------------------------------------------------
            | FILTER STATUS PESANAN
            |--------------------------------------------------------------------------
            */

            ->filters([

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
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

            /*
            |--------------------------------------------------------------------------
            | AKSI PESANAN RESTOK
            |--------------------------------------------------------------------------
            */

            ->actions([

                /*
                |--------------------------------------------------------------------------
                | LIHAT RINCIAN PESANAN
                |--------------------------------------------------------------------------
                */

                Tables\Actions\Action::make('lihatRincian')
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

                /*
                |--------------------------------------------------------------------------
                | CETAK STRUK PEMBELIAN SUPPLIER
                |--------------------------------------------------------------------------
                */

                Tables\Actions\Action::make('cetakStruk')
                    ->label('Cetak Struk')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(
                        fn (PesananRestok $record): string =>
                            route('admin.struk.restock', [
                                'pesanan' => $record->getKey(),
                            ])
                    )
                    ->openUrlInNewTab(),


                /*
                |--------------------------------------------------------------------------
                | PEMBATALAN PESANAN RESTOK
                |--------------------------------------------------------------------------
                |
                | Admin hanya dapat membatalkan pesanan
                | selama barang belum dikirim oleh Supplier.
                |
                | Seluruh proses perubahan status dikelola
                | melalui Action UbahStatusRestok.
                |
                */

                Tables\Actions\Action::make('batalkanPesanan')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')

                    ->visible(
                        fn (PesananRestok $record): bool =>
                            static::bolehMengakses()
                            && UbahStatusRestok::bolehDibatalkan(
                                $record->status
                            )
                    )

                    ->modalHeading(
                        fn (PesananRestok $record): string =>
                            'Batalkan Pesanan ' . $record->number
                    )

                    ->modalDescription(
                        'Pesanan yang dibatalkan tidak dapat ' .
                        'diproses atau dikirim lagi. ' .
                        'Alasan pembatalan wajib diisi.'
                    )

                    ->modalSubmitActionLabel(
                        'Ya, Batalkan Pesanan'
                    )

                    ->form([

                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Pembatalan')
                            ->placeholder(
                                'Contoh: Jumlah pembelian perlu direvisi.'
                            )
                            ->rows(3)
                            ->required()
                            ->maxLength(1000),

                    ])

                    ->action(
                        function (
                            PesananRestok $record,
                            array $data,
                            Tables\Actions\Action $action
                        ): void {
                            $pengguna = auth()->user();

                            abort_unless(
                                $pengguna instanceof User
                                && static::bolehMengakses(),
                                403
                            );

                            $alasan = trim(
                                (string) ($data['reason'] ?? '')
                            );

                            try {
                                app(UbahStatusRestok::class)
                                    ->jalankan(
                                        pesanan: $record,
                                        statusBaru: PesananRestok::DIBATALKAN,
                                        pengguna: $pengguna,
                                        catatan: $alasan
                                    );

                            } catch (
                                ValidationException $exception
                            ) {
                                Notification::make()
                                    ->title(
                                        'Pembatalan Pesanan Gagal'
                                    )
                                    ->body(
                                        $exception->validator
                                            ->errors()
                                            ->first()
                                    )
                                    ->danger()
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->title(
                                    'Pesanan restok berhasil dibatalkan.'
                                )
                                ->success()
                                ->send();
                        }
                    ),

                /*
                |--------------------------------------------------------------------------
                | PENERIMAAN BARANG RESTOK
                |--------------------------------------------------------------------------
                |
                | Admin mencatat barang yang diterima
                | setelah pesanan dikirim Supplier.
                |
                | Penerimaan dapat dilakukan sebagian
                | atau seluruhnya sesuai kondisi barang.
                |
                */

                Tables\Actions\Action::make('terimaBarang')
                    ->label('Terima Barang')
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->color('success')

                    ->visible(
                        fn (PesananRestok $record): bool =>
                            static::bolehMengakses()
                            && in_array(
                                $record->status,
                                [
                                    PesananRestok::DIKIRIM,
                                    PesananRestok::DITERIMA_SEBAGIAN,
                                ],
                                true
                            )
                    )

                    ->modalHeading(
                        fn (PesananRestok $record): string =>
                            'Terima Barang - ' . $record->number
                    )

                    ->modalDescription(
                        'Isi jumlah kemasan yang benar-benar diterima. ' .
                        'Gunakan 0 untuk barang yang belum tiba. ' .
                        'Stok menu hanya bertambah untuk barang ' .
                        'yang sudah terhubung.'
                    )

                    ->modalWidth('5xl')

                    ->modalSubmitActionLabel(
                        'Catat Penerimaan'
                    )

                    /*
                    |--------------------------------------------------------------------------
                    | MENGISI DATA BARANG YANG BELUM DITERIMA
                    |--------------------------------------------------------------------------
                    */

                    ->fillForm(
                        function (PesananRestok $record): array {
                            $rincian = $record->rincian()
                                ->with('barangPemasok')
                                ->whereColumn(
                                    'received_quantity',
                                    '<',
                                    'quantity'
                                )
                                ->orderBy('id')
                                ->get();

                            $namaProduk = Produk::withTrashed()
                                ->whereIn(
                                    'id',
                                    $rincian->pluck('product_id')
                                        ->filter()
                                        ->unique()
                                        ->all()
                                )
                                ->pluck('name', 'id');

                            return [
                                'items' => $rincian
                                    ->map(
                                        function (
                                            RincianPesananRestok $baris
                                        ) use ($namaProduk): array {
                                            $satuan =
                                                $baris->barangPemasok?->unit
                                                ?? 'kemasan';

                                            $keteranganStok =
                                                $baris->product_id === null
                                                    ? 'Tidak terhubung: stok menu tidak berubah.'
                                                    : 'Terhubung ke ' .
                                                        (
                                                            $namaProduk->get(
                                                                (int) $baris->product_id
                                                            )
                                                            ?? 'produk #' .
                                                            $baris->product_id
                                                        ) .
                                                        ' — 1 ' . $satuan .
                                                        ' berisi ' .
                                                        (int) (
                                                            $baris->barangPemasok?->pack_quantity
                                                            ?? 0
                                                        ) .
                                                        ' unit stok.';

                                            return [
                                                'restock_order_item_id' =>
                                                    $baris->id,

                                                'nama_barang' =>
                                                    $baris->product_name .
                                                    ' (' . $satuan . ')',

                                                'sisa_quantity' =>
                                                    (int) $baris->quantity
                                                    - (int) $baris->received_quantity,

                                                'quantity' => 0,

                                                'info_stok' =>
                                                    $keteranganStok,
                                            ];
                                        }
                                    )
                                    ->all(),

                                'notes' => null,
                            ];
                        }
                    )

                    /*
                    |--------------------------------------------------------------------------
                    | FORM PENERIMAAN BARANG
                    |--------------------------------------------------------------------------
                    */

                    ->form([

                        Forms\Components\Repeater::make('items')
                            ->label('Barang dalam Pesanan')
                            ->schema([

                                Forms\Components\Hidden::make(
                                    'restock_order_item_id'
                                ),

                                Forms\Components\Hidden::make(
                                    'sisa_quantity'
                                ),

                                Forms\Components\TextInput::make(
                                    'nama_barang'
                                )
                                    ->label('Nama Barang')
                                    ->disabled()
                                    ->dehydrated(false),

                                Forms\Components\TextInput::make(
                                    'info_stok'
                                )
                                    ->label('Pemetaan ke Stok Menu')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->columnSpanFull(),

                                Forms\Components\Placeholder::make('sisa')
                                    ->label('Sisa Pesanan')
                                    ->content(
                                        fn (Forms\Get $get): string =>
                                            number_format(
                                                (int) $get('sisa_quantity'),
                                                0,
                                                ',',
                                                '.'
                                            ) . ' kemasan'
                                    ),

                                Forms\Components\TextInput::make('quantity')
                                    ->label('Jumlah Kemasan Diterima')
                                    ->integer()
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(
                                        fn (Forms\Get $get): int =>
                                            (int) $get('sisa_quantity')
                                    )
                                    ->required()
                                    ->helperText(
                                        'Isi 0 jika barang belum diterima.'
                                    ),

                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->required(),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Penerimaan (Opsional)')
                            ->rows(3)
                            ->maxLength(1000),

                    ])

                    /*
                    |--------------------------------------------------------------------------
                    | PROSES PENERIMAAN BARANG
                    |--------------------------------------------------------------------------
                    */

                    ->action(
                        function (
                            PesananRestok $record,
                            array $data
                        ): void {
                            $pengguna = auth()->user();

                            abort_unless(
                                $pengguna instanceof User
                                && static::bolehMengakses(),
                                403
                            );

                            $barangDiterima = collect(
                                $data['items'] ?? []
                            )
                                ->map(
                                    fn (array $item): array => [
                                        'restock_order_item_id' =>
                                            (int) $item['restock_order_item_id'],

                                        'quantity' =>
                                            (int) $item['quantity'],
                                    ]
                                )
                                ->filter(
                                    fn (array $item): bool =>
                                        $item['quantity'] > 0
                                )
                                ->values()
                                ->all();

                            if ($barangDiterima === []) {
                                throw ValidationException::withMessages([
                                    'items' =>
                                        'Isi jumlah penerimaan minimal ' .
                                        '1 kemasan pada salah satu barang.',
                                ]);
                            }

                            app(TerimaBarangRestok::class)->jalankan(
                                $record,
                                $barangDiterima,
                                $pengguna,
                                $data['notes'] ?? null
                            );

                            Notification::make()
                                ->title(
                                    'Penerimaan barang berhasil dicatat.'
                                )
                                ->body(
                                    'Stok menu diperbarui hanya untuk ' .
                                    'barang yang sudah terhubung ke produk.'
                                )
                                ->success()
                                ->send();
                        }
                    ),

            ])

            /*
            |--------------------------------------------------------------------------
            | BULK ACTION
            |--------------------------------------------------------------------------
            */

            ->bulkActions([]);
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI RESOURCE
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
                Pages\ListPesananRestoks::route('/'),

            'create' =>
                Pages\CreatePesananRestok::route('/create'),
        ];
    }
}