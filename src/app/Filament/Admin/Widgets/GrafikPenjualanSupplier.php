<?php

namespace App\Filament\Supplier\Widgets;

use App\Models\PesananRestok;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class GrafikPenjualanSupplier extends ChartWidget
{
    protected static ?string $heading =
        'Grafik Penjualan Supplier';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '30s';

    protected static ?string $maxHeight = '300px';

    public ?string $filter = '7_hari';

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES SUPPLIER
    |--------------------------------------------------------------------------
    */

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('supplier') ?? false;
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER PERIODE
    |--------------------------------------------------------------------------
    */

    protected function getFilters(): ?array
    {
        return [
            '7_hari' => '7 Hari Terakhir',
            '30_hari' => '30 Hari Terakhir',
            '6_bulan' => '6 Bulan Terakhir',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DATA PENJUALAN SUPPLIER
    |--------------------------------------------------------------------------
    */

    protected function getData(): array
    {
        abort_unless(static::canView(), 403);

        $hariIni = CarbonImmutable::now(
            config('app.timezone')
        )->startOfDay()->locale('id');

        $filter = $this->filter ?? '7_hari';

        $bulanan = $filter === '6_bulan';

        $jumlahPeriode = match ($filter) {
            '30_hari' => 30,
            '6_bulan' => 6,
            default => 7,
        };

        $tanggalAwal = $bulanan
            ? $hariIni->startOfMonth()->subMonthsNoOverflow(5)
            : $hariIni->subDays($jumlahPeriode - 1);

        $tanggalAkhir = $hariIni->addDay();

        $formatPeriode = $bulanan
            ? '%Y-%m'
            : '%Y-%m-%d';

        $ekspresiPeriode =
            "DATE_FORMAT(created_at, '{$formatPeriode}')";

        /*
         * Menghitung transaksi restok yang selesai
         * dan berasal dari pemasok utama.
         *
         * Pesanan ditolak, dibatalkan, maupun
         * yang masih diproses tidak dihitung.
         */

        $penjualan = PesananRestok::query()
            ->where('status', PesananRestok::SELESAI)
            ->whereHas(
                'pemasok',
                function (Builder $query): void {
                    $query->where('singleton_key', 1);
                }
            )
            ->where('created_at', '>=', $tanggalAwal)
            ->where('created_at', '<', $tanggalAkhir)
            ->toBase()
            ->selectRaw(
                "{$ekspresiPeriode} AS periode,
                SUM(total_amount) AS total"
            )
            ->groupByRaw($ekspresiPeriode)
            ->pluck('total', 'periode');

        $label = [];
        $data = [];

        /*
         * Periode tanpa transaksi tetap
         * ditampilkan dengan nilai nol.
         */

        for ($i = 0; $i < $jumlahPeriode; $i++) {

            $tanggal = $bulanan
                ? $tanggalAwal->addMonthsNoOverflow($i)
                : $tanggalAwal->addDays($i);

            $kunci = $tanggal->format(
                $bulanan ? 'Y-m' : 'Y-m-d'
            );

            $label[] = $tanggal->translatedFormat(
                $bulanan ? 'M Y' : 'd M'
            );

            $data[] = (float) $penjualan->get(
                $kunci,
                0
            );
        }

        return [
            'datasets' => [
                [
                    'label' =>
                        'Nilai Restok Selesai (Rp)',

                    'data' => $data,

                    'borderColor' => '#C66A3D',

                    'backgroundColor' =>
                        'rgba(198, 106, 61, 0.12)',

                    'pointBackgroundColor' => '#C66A3D',

                    'pointBorderColor' => '#FFFFFF',

                    'pointBorderWidth' => 2,

                    'pointRadius' => 4,

                    'pointHoverRadius' => 6,

                    'borderWidth' => 3,

                    'fill' => true,

                    'tension' => 0.4,
                ],
            ],

            'labels' => $label,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | TOTAL NILAI TRANSAKSI
    |--------------------------------------------------------------------------
    */

    public function getDescription(): ?string
    {
        $data = $this->getCachedData();

        $total = array_sum(
            $data['datasets'][0]['data'] ?? []
        );

        return 'Total nilai restok periode: Rp ' .
            number_format($total, 0, ',', '.') .
            ' · Pesanan restok selesai';
    }

    /*
    |--------------------------------------------------------------------------
    | JENIS GRAFIK
    |--------------------------------------------------------------------------
    */

    protected function getType(): string
    {
        return 'line';
    }

    /*
    |--------------------------------------------------------------------------
    | KONFIGURASI TAMPILAN
    |--------------------------------------------------------------------------
    */

    protected function getOptions(): array
    {
        return [
            'responsive' => true,

            'maintainAspectRatio' => false,

            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],

            'animation' => [
                'duration' => 700,
            ],

            'plugins' => [
                'legend' => [
                    'display' => false,
                ],

                'tooltip' => [
                    'displayColors' => false,
                    'backgroundColor' => '#38291F',
                    'titleColor' => '#FFF4E3',
                    'bodyColor' => '#FFFFFF',
                    'padding' => 12,
                    'cornerRadius' => 8,
                ],
            ],

            'scales' => [
                'y' => [
                    'beginAtZero' => true,

                    'grid' => [
                        'color' =>
                            'rgba(130, 119, 111, 0.12)',
                    ],

                    'ticks' => [
                        'precision' => 0,
                    ],

                    'title' => [
                        'display' => true,
                        'text' => 'Nilai Penjualan (Rp)',
                    ],
                ],

                'x' => [
                    'grid' => [
                        'display' => false,
                    ],

                    'ticks' => [
                        'maxRotation' => 0,
                        'autoSkip' => true,
                        'maxTicksLimit' => 10,
                    ],
                ],
            ],
        ];
    }
}