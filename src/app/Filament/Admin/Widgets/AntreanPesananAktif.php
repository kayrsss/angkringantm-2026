<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\PesananResource;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class AntreanPesananAktif extends BaseWidget
{
    /*
     * Urutan widget setelah Ringkasan Operasional.
     */
    protected static ?int $sort = 0;

    /*
     * Gunakan seluruh lebar Dashboard.
     */
    protected int|string|array $columnSpan = 'full';

    /*
     * Hanya Admin/Kasir dan Super Admin
     * yang boleh melihat antrean.
     */
    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'super_admin',
            'admin_kasir',
        ]) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Antrean Pesanan Aktif')

            ->description(
                'Pesanan yang sudah dibayar dan sedang ditangani. ' .
                'Antrean diprioritaskan berdasarkan waktu pembayaran berhasil.'
            )

            /*
             * Data berasal dari tabel orders.
             *
             * Hanya tampilkan:
             * - Dibuat
             * - Diterima
             * - Diproses
             *
             * Pembayaran juga harus berhasil
             * dengan nominal yang sesuai.
             */
            ->query(
                Pesanan::query()
                    ->whereIn('status', [
                        Pesanan::DIBUAT,
                        Pesanan::DITERIMA,
                        Pesanan::DIPROSES,
                    ])

                    ->whereHas(
                        'riwayatPembayaran',
                        function (Builder $query): void {
                            $query
                                ->where(
                                    'method',
                                    Pembayaran::METODE_QRIS
                                )
                                ->where(
                                    'status',
                                    Pembayaran::BERHASIL
                                )
                                ->whereColumn(
                                    'payments.amount',
                                    'orders.total_amount'
                                );
                        }
                    )

                    ->with([
                        'meja',
                    ])

                    ->withCount('rincian')

                    /*
                     * FIFO berdasarkan waktu pembayaran.
                     * Data tanpa paid_at ditempatkan terakhir.
                     * Jika waktunya sama, gunakan ID terkecil.
                     */
                    ->orderByRaw(
                        'CASE WHEN orders.paid_at IS NULL THEN 1 ELSE 0 END ASC'
                    )

                    ->orderBy('orders.paid_at', 'asc')

                    ->orderBy('orders.id', 'asc')

                    ->limit(5)
            )

            /*
             * Perbarui antrean setiap 5 detik.
             * Tidak melakukan perubahan transaksi.
             */
            ->poll('5s')

            /*
             * Tombol menuju daftar pesanan
             * yang sudah tersedia.
             */
            ->headerActions([
                Tables\Actions\Action::make(
                    'lihatSemuaPesanan'
                )
                    ->label('Lihat Semua Pesanan')
                    ->icon(
                        'heroicon-o-arrow-top-right-on-square'
                    )
                    ->color('primary')
                    ->url(
                        PesananResource::getUrl('index')
                    ),
            ])

            /*
             * Kolom tabel antrean.
             */
            ->columns([

                Tables\Columns\TextColumn::make(
                    'number'
                )
                    ->label('Nomor Pesanan')
                    ->copyable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make(
                    'meja.number'
                )
                    ->label('Meja')
                    ->formatStateUsing(
                        fn ($state): string =>
                            filled($state)
                                ? 'Meja ' . $state
                                : '-'
                    ),

                Tables\Columns\TextColumn::make(
                    'customer_name'
                )
                    ->label('Nama Pelanggan')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make(
                    'rincian_count'
                )
                    ->label('Jenis Menu')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make(
                    'total_amount'
                )
                    ->label('Total')
                    ->formatStateUsing(
                        fn ($state): string =>
                            'Rp ' . number_format(
                                (int) $state,
                                0,
                                ',',
                                '.'
                            )
                    ),

                Tables\Columns\TextColumn::make(
                    'status'
                )
                    ->label('Status Pesanan')
                    ->badge()

                    ->formatStateUsing(
                        fn ($state): string =>
                            Pesanan::labelStatus(
                                (string) $state
                            )
                    )

                    ->color(
                        fn ($state): string =>
                            match ($state) {
                                Pesanan::DIBUAT => 'info',
                                Pesanan::DITERIMA => 'primary',
                                Pesanan::DIPROSES => 'warning',
                                default => 'gray',
                            }
                    ),

                Tables\Columns\TextColumn::make(
                    'paid_at'
                )
                    ->label('Waktu Pembayaran')
                    ->dateTime(
                        'd/m/Y H:i:s',
                        'Asia/Jakarta'
                    )
                    ->placeholder('-'),
            ])

            /*
             * Antrean hanya menampilkan
             * maksimal lima pesanan.
             */
            ->paginated(false)

            /*
             * Kondisi jika tidak ada
             * pesanan aktif.
             */
            ->emptyStateHeading(
                'Tidak Ada Pesanan Aktif'
            )

            ->emptyStateDescription(
                'Pesanan yang sudah dibayar dan ' .
                'berstatus Dibuat, Diterima, atau ' .
                'Diproses akan muncul di sini.'
            )

            ->emptyStateIcon(
                'heroicon-o-shopping-bag'
            );
    }
}
