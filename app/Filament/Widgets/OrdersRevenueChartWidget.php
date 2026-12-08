<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class OrdersRevenueChartWidget extends ChartWidget
{
    protected ?string $heading = 'Pemasukan & pesanan, 7 hari terakhir';
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return Auth::user()?->can('lihat laporan') ?? false;
    }

    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => Carbon::today()->subDays($i));
        
        $labels = $days->map(fn ($d) => $d->isoFormat('D MMM'))->toArray();
        
        // 2 query teragregasi (bukan 14 query per hari)
        $from = Carbon::today()->subDays(6);
        $revenue = Payment::whereIn('status', PaymentStatus::counted())->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, SUM(amount) as total')->groupBy('d')->pluck('total', 'd');
        $orders = Order::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as total')->groupBy('d')->pluck('total', 'd');

        $revenueData = $days->map(fn ($d) => (float) ($revenue[$d->toDateString()] ?? 0))->toArray();
        $bookingData = $days->map(fn ($d) => (int) ($orders[$d->toDateString()] ?? 0))->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan (DP + lunas)',
                    'data' => $revenueData,
                    // Chart.js tidak membaca CSS var; warna dipilih yang terbaca di
                    // mode terang & gelap. Hijau = uang (merek), biru = jumlah pesanan.
                    'borderColor' => config('adzra.colors.500'),
                    'backgroundColor' => config('adzra.colors.500').'1F', // alpha 0.12
                    'pointBackgroundColor' => config('adzra.colors.500'),
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.3,
                    'yAxisID' => 'y',
                    'order' => 1,
                ],
                [
                    'label' => 'Pesanan masuk',
                    'data' => $bookingData,
                    'borderColor' => '#0EA5E9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.35)',
                    'borderRadius' => 4,
                    'maxBarThickness' => 28,
                    'order' => 2,
                    'type' => 'bar',
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'left',
                    'title' => [
                        'display' => true,
                        'text' => 'Rupiah',
                    ],
                ],
                'y1' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'right',
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Pesanan',
                    ],
                ],
            ],
        ];
    }
}
