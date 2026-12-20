<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PesananResource\Pages;
use App\Models\MutasiStok;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatAktivitas;
use App\Models\Stok;
use App\Models\User;
use App\Services\Inventory\SinkronkanPeringatanStok;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananResource extends Resource
{
    protected static ?string $model = Pesanan::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $navigationLabel = 'Pesanan';

    protected static ?string $modelLabel = 'Pesanan';

    protected static ?string $pluralModelLabel = 'Daftar Pesanan';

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
            ->with(['meja', 'riwayatPembayaran'])
            ->withCount('rincian');
    }

    protected static function formatRupiah($nominal): string
    {
        return 'Rp ' . number_format((int) $nominal, 0, ',', '.');
    }

    protected static function pembayaranLunas(Pesanan $pesanan): bool
    {
        return $pesanan->riwayatPembayaran()
            ->where('method', Pembayaran::METODE_QRIS)
            ->where('status', Pembayaran::BERHASIL)
            ->where('amount', (int) $pesanan->total_amount)
            ->exists();
    }

    protected static function statusPembayaran(Pesanan $pesanan): string
    {
        $riwayat = $pesanan->riwayatPembayaran;

        $berhasil = $riwayat->first(
            fn (Pembayaran $pembayaran): bool =>
                $pembayaran->status === Pembayaran::BERHASIL
                && (int) $pembayaran->amount === (int) $pesanan->total_amount
        );

        if ($berhasil !== null) {
            return Pembayaran::BERHASIL;
        }

        return (string) (
            $riwayat->sortByDesc('id')->first()?->status
            ?? 'belum_ada'
        );
    }

    protected static function ubahStatus(
        Pesanan $record,
        string $statusTujuan
    ): void {
        $pengguna = auth()->user();

        abort_unless(
            $pengguna instanceof User && static::bolehMengakses(),
            403
        );

        // Status Dibuat hanya berasal dari verifikasi Midtrans.
        abort_unless(in_array($statusTujuan, [
            Pesanan::DITERIMA,
            Pesanan::DIPROSES,
            Pesanan::SELESAI,
        ], true), 422);

        DB::transaction(function () use (
            $record,
            $statusTujuan,
            $pengguna
        ): void {
            $pesanan = Pesanan::query()
                ->whereKey($record->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $pesanan->bolehUbahStatusKe($statusTujuan)) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Urutan status tidak sesuai atau pesanan sudah berubah. Muat ulang halaman.',
                ]);
            }

            if (! static::pembayaranLunas($pesanan)) {
                throw ValidationException::withMessages([
                    'status' =>
                        'QRIS belum terverifikasi berhasil dengan nominal yang sesuai.',
                ]);
            }

            $statusLama = (string) $pesanan->status;
            $perubahanStok = [];

            // BR-05: stok fisik berkurang hanya pada status Selesai.
            if ($statusTujuan === Pesanan::SELESAI) {
                $rincian = $pesanan->rincian()
                    ->get(['product_id', 'quantity']);

                if ($rincian->isEmpty()) {
                    throw ValidationException::withMessages([
                        'status' => 'Rincian pesanan tidak ditemukan.',
                    ]);
                }

                $jumlahPerProduk = $rincian
                    ->groupBy('product_id')
                    ->map(
                        fn ($baris): int =>
                            (int) $baris->sum('quantity')
                    );

                $productIds = $jumlahPerProduk
                    ->keys()
                    ->map(fn ($id): int => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                if (in_array(0, $productIds, true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Ada produk pesanan yang tidak valid.',
                    ]);
                }

                $produk = Produk::withTrashed()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($produk->count() !== count($productIds)) {
                    throw ValidationException::withMessages([
                        'status' =>
                            'Ada produk pesanan yang tidak ditemukan.',
                    ]);
                }

                $stokPerProduk = Stok::query()
                    ->whereIn('product_id', $productIds)
                    ->orderBy('product_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                foreach ($jumlahPerProduk as $productId => $jumlah) {
                    $stok = $stokPerProduk->get((int) $productId);

                    if (
                        $jumlah < 1
                        || $stok === null
                        || (int) $stok->quantity < $jumlah
                    ) {
                        throw ValidationException::withMessages([
                            'status' =>
                                'Stok produk #' . $productId .
                                ' tidak cukup untuk menyelesaikan pesanan.',
                        ]);
                    }
                }

                foreach ($jumlahPerProduk as $productId => $jumlah) {
                    $stok = $stokPerProduk->get((int) $productId);
                    $stokSebelum = (int) $stok->quantity;
                    $stokSesudah = $stokSebelum - $jumlah;

                    $stok->update([
                        'quantity' => $stokSesudah,
                    ]);

                    MutasiStok::create([
                        'product_id' => (int) $productId,
                        'type' => 'sale',
                        'quantity_change' => -$jumlah,
                        'quantity_before' => $stokSebelum,
                        'quantity_after' => $stokSesudah,
                        'reference_type' => Pesanan::class,
                        'reference_id' => $pesanan->id,
                        'reason' =>
                            'Penjualan pesanan ' . $pesanan->number,
                        'created_by' => $pengguna->id,
                    ]);

                    $perubahanStok[] = [
                        'product_id' => (int) $productId,
                        'quantity_change' => -$jumlah,
                        'quantity_before' => $stokSebelum,
                        'quantity_after' => $stokSesudah,
                    ];
                }
            }

            $perubahanPesanan = [
                'status' => $statusTujuan,
            ];

            if ($statusTujuan === Pesanan::SELESAI) {
                $perubahanPesanan['completed_at'] = now();
            }

            $pesanan->update($perubahanPesanan);

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,
                'action' => 'status_change',
                'entity_type' => 'order',
                'entity_id' => $pesanan->id,
                'before' => [
                    'status' => $statusLama,
                ],
                'after' => [
                    'status' => $statusTujuan,
                    'stock_changes' => $perubahanStok,
                ],
                'ip_address' => request()->ip(),
            ]);

            foreach ($perubahanStok as $item) {
                app(SinkronkanPeringatanStok::class)
                    ->jalankan($item['product_id']);
            }
        }, 3);

        Notification::make()
            ->title(
                'Status pesanan diubah menjadi ' .
                Pesanan::labelStatus($statusTujuan) . '.'
            )
            ->success()
            ->send();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('5s')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor Pesanan')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Nama Customer')
                    ->searchable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('meja.number')
                    ->label('Meja')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('rincian_count')
                    ->label('Jenis Menu'),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total Pesanan')
                    ->formatStateUsing(
                        fn ($state): string =>
                            static::formatRupiah($state)
                    )
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status Pesanan')
                    ->badge()
                    ->formatStateUsing(
                        fn ($state): string =>
                            Pesanan::labelStatus((string) $state)
                    )
                    ->color(
                        fn ($state): string => match ($state) {
                            Pesanan::SELESAI => 'success',
                            Pesanan::DIBATALKAN,
                            Pesanan::KEDALUWARSA => 'danger',
                            Pesanan::MENUNGGU_PEMBAYARAN => 'warning',
                            Pesanan::DIPROSES => 'warning',
                            default => 'info',
                        }
                    ),

                Tables\Columns\TextColumn::make('status_pembayaran')
                    ->label('Pembayaran')
                    ->getStateUsing(
                        fn (Pesanan $record): string =>
                            static::statusPembayaran($record)
                    )
                    ->badge()
                    ->formatStateUsing(
                        fn ($state): string =>
                            $state === 'belum_ada'
                                ? 'Belum Ada'
                                : Pembayaran::labelStatus((string) $state)
                    )
                    ->color(
                        fn ($state): string => match ($state) {
                            Pembayaran::BERHASIL => 'success',
                            Pembayaran::GAGAL,
                            Pembayaran::KEDALUWARSA => 'danger',
                            default => 'warning',
                        }
                    ),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Pesanan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options([
                        Pesanan::MENUNGGU_PEMBAYARAN =>
                            'Menunggu Pembayaran',
                        Pesanan::DIBUAT => 'Dibuat',
                        Pesanan::DITERIMA => 'Diterima',
                        Pesanan::DIPROSES => 'Diproses',
                        Pesanan::SELESAI => 'Selesai',
                        Pesanan::DIBATALKAN => 'Dibatalkan',
                        Pesanan::KEDALUWARSA => 'Kedaluwarsa',
                        Pesanan::DIBAYAR => 'Dibayar (Status Lama)',
                        Pesanan::SIAP_DIANTAR =>
                            'Siap Diantar (Status Lama)',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make('lihatRincian')
                    ->label('Lihat Detail')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(
                        fn (Pesanan $record): string =>
                            'Detail Pesanan ' . $record->number
                    )
                    ->modalWidth('5xl')
                    ->infolist([
                        Infolists\Components\Section::make(
                            'Informasi Pesanan'
                        )
                            ->schema([
                                Infolists\Components\TextEntry::make('number')
                                    ->label('Nomor Pesanan')
                                    ->copyable(),

                                Infolists\Components\TextEntry::make('customer_name')
                                    ->label('Nama Customer')
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make('meja.number')
                                    ->label('Meja')
                                    ->placeholder('-'),

                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status Pesanan')
                                    ->badge()
                                    ->formatStateUsing(
                                        fn ($state): string =>
                                            Pesanan::labelStatus((string) $state)
                                    ),

                                Infolists\Components\TextEntry::make('created_at')
                                    ->label('Waktu Pesanan')
                                    ->dateTime('d/m/Y H:i'),

                                Infolists\Components\TextEntry::make('total_amount')
                                    ->label('Total Pembayaran')
                                    ->formatStateUsing(
                                        fn ($state): string =>
                                            static::formatRupiah($state)
                                    ),

                                Infolists\Components\TextEntry::make('notes')
                                    ->label('Catatan Customer')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Infolists\Components\Section::make(
                            'Daftar Menu yang Dipesan'
                        )
                            ->schema([
                                Infolists\Components\RepeatableEntry::make('rincian')
                                    ->label('Item Pesanan')
                                    ->schema([
                                        Infolists\Components\TextEntry::make('product_name')
                                            ->label('Nama Menu'),

                                        Infolists\Components\TextEntry::make('quantity')
                                            ->label('Jumlah'),

                                        Infolists\Components\TextEntry::make('unit_price')
                                            ->label('Harga Satuan')
                                            ->formatStateUsing(
                                                fn ($state): string =>
                                                    static::formatRupiah($state)
                                            ),

                                        Infolists\Components\TextEntry::make('line_total')
                                            ->label('Subtotal')
                                            ->formatStateUsing(
                                                fn ($state): string =>
                                                    static::formatRupiah($state)
                                            ),

                                        Infolists\Components\TextEntry::make('notes')
                                            ->label('Catatan Item')
                                            ->placeholder('-')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(4)
                                    ->columnSpanFull(),
                            ]),

                        Infolists\Components\Section::make(
                            'Informasi Pembayaran'
                        )
                            ->schema([
                                Infolists\Components\RepeatableEntry::make('riwayatPembayaran')
                                    ->label('Riwayat Pembayaran')
                                    ->schema([
                                        Infolists\Components\TextEntry::make('reference')
                                            ->label('Referensi Midtrans'),

                                        Infolists\Components\TextEntry::make('provider_transaction_id')
                                            ->label('ID Transaksi PG')
                                            ->placeholder('-'),

                                        Infolists\Components\TextEntry::make('method')
                                            ->label('Metode'),

                                        Infolists\Components\TextEntry::make('status')
                                            ->label('Status')
                                            ->badge()
                                            ->formatStateUsing(
                                                fn ($state): string =>
                                                    Pembayaran::labelStatus((string) $state)
                                            ),

                                        Infolists\Components\TextEntry::make('amount')
                                            ->label('Nominal')
                                            ->formatStateUsing(
                                                fn ($state): string =>
                                                    static::formatRupiah($state)
                                            ),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),
                    ]),

                /*
                 |--------------------------------------------------------------------------
                 | REV-STRUK-01
                 | Tombol Cetak Struk Pembayaran
                 |--------------------------------------------------------------------------
                 |
                 | Hanya tampil untuk QRIS yang sudah berhasil
                 | dan nominalnya sesuai total pesanan.
                 |
                 | Struk dibuka melalui route khusus Admin/Kasir
                 | dalam tab browser baru.
                 |
                 */

                Tables\Actions\Action::make('cetakStruk')
                    ->label('Cetak Struk')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->visible(
                        fn (Pesanan $record): bool =>
                            static::bolehMengakses()
                            && static::pembayaranLunas($record)
                    )
                    ->url(
                        fn (Pesanan $record): string =>
                            route(
                                'admin.struk.pesanan',
                                ['nomor' => $record->number]
                            )
                    )
                    ->openUrlInNewTab(),

                /*
                 |--------------------------------------------------------------------------
                 | Status Berikutnya
                 |--------------------------------------------------------------------------
                 */

                // Sesuai BR-04: Dibuat -> Diterima -> Diproses.
                Tables\Actions\Action::make('statusBerikutnya')
                    ->label(
                        fn (Pesanan $record): string =>
                            match ($record->status) {
                                Pesanan::DIBUAT => 'Terima Pesanan',
                                Pesanan::DITERIMA => 'Mulai Proses',
                                default => 'Lanjutkan',
                            }
                    )
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('primary')
                    ->visible(
                        fn (Pesanan $record): bool =>
                            static::bolehMengakses()
                            && in_array(
                                $record->status,
                                [
                                    Pesanan::DIBUAT,
                                    Pesanan::DITERIMA,
                                ],
                                true
                            )
                    )
                    ->action(
                        fn (Pesanan $record) =>
                            static::ubahStatus(
                                $record,
                                $record->status === Pesanan::DIBUAT
                                    ? Pesanan::DITERIMA
                                    : Pesanan::DIPROSES
                            )
                    ),

                /*
                 |--------------------------------------------------------------------------
                 | Selesaikan Pesanan
                 |--------------------------------------------------------------------------
                 */

                // Sesuai BR-05: stok dikurangi saat Diproses -> Selesai.
                Tables\Actions\Action::make('selesaikan')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(
                        fn (Pesanan $record): bool =>
                            static::bolehMengakses()
                            && $record->status === Pesanan::DIPROSES
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Selesaikan Pesanan?')
                    ->modalDescription(
                        'Stok produk akan dikurangi sesuai pesanan, dan mutasi penjualan dicatat.'
                    )
                    ->modalSubmitActionLabel('Ya, Selesaikan')
                    ->action(
                        fn (Pesanan $record) =>
                            static::ubahStatus(
                                $record,
                                Pesanan::SELESAI
                            )
                    ),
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
            'index' => Pages\ListPesanans::route('/'),
        ];
    }
}
