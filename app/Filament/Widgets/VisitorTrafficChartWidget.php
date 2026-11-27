<?php

namespace App\Filament\Widgets;

use App\Models\SiteVisit;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class VisitorTrafficChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Pengunjung unik, 7 hari terakhir';
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 1];

    protected static ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasRole('owner');
    }

    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => Carbon::today()->subDays($i));
        
        $labels = $days->map(fn ($d) => $d->isoFormat('D MMM'))->toArray();

        // 1 query teragregasi (index unik date+visitor_hash → 1 baris = 1 pengunjung)
        $counts = SiteVisit::where('date', '>=', Carbon::today()->subDays(6)->toDateString())
            ->selectRaw('date, COUNT(*) as total')->groupBy('date')->pluck('total', 'date')
            ->mapWithKeys(fn ($total, $date) => [Carbon::parse($date)->toDateString() => $total]);

        $traffic = $days->map(fn ($d) => (int) ($counts[$d->toDateString()] ?? 0))->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Pengunjung unik',
                    'data' => $traffic,
                    'borderColor' => '#0EA5E9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.12)',
                    'pointBackgroundColor' => '#0EA5E9',
                    'borderWidth' => 2,
                    'tension' => 0.3,
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
