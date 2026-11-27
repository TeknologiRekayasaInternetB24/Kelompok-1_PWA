<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Expense;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Keuangan bulan berjalan (owner). Dibandingkan dengan periode yang sama bulan lalu
 * (tanggal 1 s.d. tanggal hari ini), supaya awal bulan tidak terlihat seperti rugi.
 *
 * Catatan: pesanan walk-in belum membuat catatan pembayaran (A3), jadi tunai walk-in
 * belum masuk angka pemasukan.
 */
class FinanceOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Keuangan bulan ini';

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasRole('owner');
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $start = now()->startOfMonth();
        $prevStart = now()->subMonthNoOverflow()->startOfMonth();
        $prevEnd = now()->subMonthNoOverflow()->endOfDay();

        $income = $this->income($start, now());
        $prevIncome = $this->income($prevStart, $prevEnd);
        $expenses = $this->expenses($start, now());
        $prevExpenses = $this->expenses($prevStart, $prevEnd);
        $profit = $income - $expenses;

        return [
            Stat::make('Pemasukan', self::rupiah($income))
                ->description(self::compare($income, $prevIncome))
                ->descriptionIcon($income >= $prevIncome ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color('gray')
                ->url(route('filament.admin.resources.orders.index')),

            Stat::make('Pengeluaran', self::rupiah($expenses))
                ->description(self::compare($expenses, $prevExpenses))
                ->descriptionIcon($expenses >= $prevExpenses ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color('gray')
                ->url(route('filament.admin.resources.expenses.index')),

            Stat::make('Laba bersih', self::rupiah($profit))
                ->description($profit < 0 ? 'Pengeluaran lebih besar dari pemasukan' : 'Pemasukan dikurangi pengeluaran')
                ->descriptionIcon($profit < 0 ? 'heroicon-m-exclamation-circle' : null)
                ->color($profit < 0 ? 'danger' : 'gray'),
        ];
    }

    private function income(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) Payment::whereIn('status', PaymentStatus::counted())
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount');
    }

    private function expenses(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) Expense::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('amount');
    }

    private static function compare(float $now, float $before): string
    {
        if ($before <= 0) {
            return 'Belum ada data bulan lalu';
        }

        $pct = (int) round(($now - $before) / $before * 100);

        return match (true) {
            $pct > 0 => "Naik {$pct}% dari periode sama bulan lalu",
            $pct < 0 => 'Turun '.abs($pct).'% dari periode sama bulan lalu',
            default => 'Sama dengan periode sama bulan lalu',
        };
    }

    private static function rupiah(float $value): string
    {
        return ($value < 0 ? '−Rp ' : 'Rp ').number_format(abs($value), 0, ',', '.');
    }
}
