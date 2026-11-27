<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class OrdersRevenueChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Pemasukan & pesanan, 7 hari terakhir';
    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasRole('owner');
    }

    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => Carbon::today()->subDays($i));
        
        $labels = $days->map(fn ($d) => $d->isoFormat('D MMM'))->toArray();
        
        // 2 query teragregasi (bukan 14 query per hari)
        $from = Carbon::today()->subDays(6);
        $revenue = Payment::whereIn('status', \App\Enums\PaymentStatus::counted())->where('created_at', '>=', $from)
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
                    // Warna chart tidak bisa membaca CSS var; dipilih langkah yang
                    // terbaca di mode terang & gelap (brief §2.1).
                    'borderColor' => '#3E8A5E',
                    'backgroundColor' => 'rgba(62, 138, 94, 0.15)',
                    'pointBackgroundColor' => '#3E8A5E',
                    'fill' => true,
                    'tension' => 0.3,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Pesanan masuk',
                    'data' => $bookingData,
                    'borderColor' => '#93C4A8',
                    'backgroundColor' => 'rgba(147, 196, 168, 0.6)',
                    'borderRadius' => 4,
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
