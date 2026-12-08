<?php

namespace App\Filament\Admin\Widgets;

use App\Models\PeringatanStok;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PeringatanStokDashboard extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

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
            ->heading('Peringatan Stok Menipis')
            ->description(
                'Daftar 5 peringatan stok aktif terbaru.'
            )

            /*
             * Menggunakan peringatan stok yang sudah
             * dibuat oleh sistem inventory.
             *
             * Tidak menghitung atau mengubah stok.
             */
            ->query(
                PeringatanStok::query()
                    ->aktif()
                    ->with('produk')
                    ->orderByDesc('detected_at')
                    ->limit(5)
            )

            ->columns([

                /*
                 * Nama produk.
                 *
                 * Relasi produk() pada model
                 * PeringatanStok sudah menggunakan
                 * withTrashed().
                 */
                Tables\Columns\TextColumn::make(
                    'produk.name'
                )
                    ->label('Nama Produk')
                    ->default('Produk tidak ditemukan')
                    ->wrap(),

                /*
                 * Nilai stok yang tersimpan pada
                 * catatan peringatan.
                 */
                Tables\Columns\TextColumn::make(
                    'stock_quantity'
                )
                    ->label('Stok Tercatat')
                    ->sortable(),

                /*
                 * Batas minimum pada saat
                 * peringatan tercatat.
                 */
                Tables\Columns\TextColumn::make(
                    'minimum_quantity'
                )
                    ->label('Batas Minimum')
                    ->sortable(),

                /*
                 * Status peringatan.
                 */
                Tables\Columns\TextColumn::make(
                    'status'
                )
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string =>
                            $state === 'active'
                                ? 'Stok Menipis'
                                : 'Selesai'
                    )
                    ->color(
                        fn (string $state): string =>
                            $state === 'active'
                                ? 'warning'
                                : 'success'
                    ),

                /*
                 * Waktu peringatan terdeteksi.
                 */
                Tables\Columns\TextColumn::make(
                    'detected_at'
                )
                    ->label('Terdeteksi')
                    ->dateTime(
                        'd/m/Y H:i',
                        'Asia/Jakarta'
                    )
                    ->sortable(),
            ])

            /*
             * Widget hanya menampilkan
             * 5 peringatan terbaru.
             */
            ->paginated(false)

            /*
             * Tampilan saat tidak ada
             * peringatan stok aktif.
             */
            ->emptyStateHeading(
                'Tidak Ada Peringatan Stok Aktif'
            )

            ->emptyStateDescription(
                'Belum ada produk yang tercatat memiliki peringatan stok aktif.'
            );
    }
}
