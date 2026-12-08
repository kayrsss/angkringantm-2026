<?php

namespace App\Filament\Supplier\Resources\LaporanRestokResource\Pages;

use App\Filament\Supplier\Resources\LaporanRestokResource;
use App\Models\PesananRestok;
use App\Models\RiwayatPengiriman;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListLaporanRestoks extends ListRecords
{
    protected static string $resource = LaporanRestokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('eksporCsv')
                ->label('Ekspor CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(
                    fn (): StreamedResponse => $this->unduhCsv()
                ),
        ];
    }

    protected function unduhCsv(): StreamedResponse
    {
        $query = clone $this->getFilteredTableQuery();

        $query
            ->with(['pembuat', 'pemasok'])
            ->withCount('rincian')
            ->reorder('created_at', 'desc');

        $namaFile = 'laporan-supplier-' .
            now()->format('Ymd-His') .
            '.csv';

        return response()->streamDownload(
            function () use ($query): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    throw new \RuntimeException(
                        'File CSV tidak dapat dibuat.'
                    );
                }

                // BOM untuk kompatibilitas Excel.
                fwrite($output, "\xEF\xBB\xBF");

                fputcsv(
                    $output,
                    [
                        'Tanggal Pesanan',
                        'Nomor Pesanan',
                        'Pemasok',
                        'Diajukan Oleh',
                        'Jenis Barang',
                        'Nilai Pesanan (Rp)',
                        'Status',
                        'Tanggal Dikirim',
                        'Nomor Pengiriman',
                        'Riwayat Status',
                    ],
                    ';',
                    '"',
                    ''
                );

                foreach ($query->lazy(200) as $pesanan) {
                    $riwayat = RiwayatPengiriman::query()
                        ->where(
                            'restock_order_id',
                            $pesanan->id
                        )
                        ->orderBy('created_at')
                        ->orderBy('id')
                        ->get();

                    $pengiriman = $riwayat
                        ->filter(
                            fn (
                                RiwayatPengiriman $item
                            ): bool =>
                                $item->to_status ===
                                PesananRestok::DIKIRIM
                        )
                        ->last();

                    $nomorPengiriman = $riwayat
                        ->pluck('tracking_number')
                        ->filter()
                        ->last() ?: '-';

                    $riwayatStatus = $riwayat
                        ->map(
                            function (
                                RiwayatPengiriman $item
                            ): string {
                                $dari = $item->from_status
                                    ? PesananRestok::labelStatus(
                                        $item->from_status
                                    )
                                    : '-';

                                $ke = $item->to_status
                                    ? PesananRestok::labelStatus(
                                        $item->to_status
                                    )
                                    : '-';

                                return $dari .
                                    ' → ' .
                                    $ke .
                                    ' (' .
                                    (
                                        $item->created_at?->format(
                                            'd/m/Y H:i'
                                        ) ?? '-'
                                    ) .
                                    ')';
                            }
                        )
                        ->implode(' | ');

                    fputcsv(
                        $output,
                        [
                            $pesanan->created_at?->format(
                                'd/m/Y H:i'
                            ) ?? '-',

                            self::amanUntukCsv(
                                $pesanan->number
                            ),

                            self::amanUntukCsv(
                                $pesanan->pemasok?->name
                            ),

                            self::amanUntukCsv(
                                $pesanan->pembuat?->name
                            ),

                            (int) $pesanan->rincian_count,

                            (int) $pesanan->total_amount,

                            PesananRestok::labelStatus(
                                $pesanan->status
                            ),

                            $pengiriman?->created_at?->format(
                                'd/m/Y H:i'
                            ) ?? '-',

                            self::amanUntukCsv(
                                $nomorPengiriman
                            ),

                            self::amanUntukCsv(
                                $riwayatStatus
                            ),
                        ],
                        ';',
                        '"',
                        ''
                    );
                }

                fclose($output);
            },
            $namaFile,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }

    private static function amanUntukCsv(
        ?string $nilai
    ): string {
        $teks = trim((string) $nilai);

        return preg_match('/^[=+\-@]/u', $teks)
            ? "'" . $teks
            : $teks;
    }
}
