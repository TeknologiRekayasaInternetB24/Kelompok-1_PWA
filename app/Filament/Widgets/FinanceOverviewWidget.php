<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Expense;
use App\Models\Payment;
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

    // Satu permintaan untuk seluruh dasbor; lazy = satu request tambahan per widget.
    protected static bool $isLazy = false;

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

        // Per hari bulan ini: dipakai untuk total sekaligus grafik kecil di kartu.
        $incomeDaily = $this->daily(
            Payment::whereIn('status', PaymentStatus::counted())->where('created_at', '>=', $start),
            'created_at',
        );
        $expenseDaily = $this->daily(Expense::whereDate('date', '>=', $start), 'date');
        $profitDaily = array_map(fn ($in, $out) => $in - $out, $incomeDaily, $expenseDaily);

        $income = array_sum($incomeDaily);
        $expenses = array_sum($expenseDaily);
        $profit = $income - $expenses;
        $prevIncome = (float) Payment::whereIn('status', PaymentStatus::counted())
            ->whereBetween('created_at', [$prevStart, $prevEnd])->sum('amount');
        $prevExpenses = (float) Expense::whereDate('date', '>=', $prevStart)
            ->whereDate('date', '<=', $prevEnd)->sum('amount');

        return [
            Stat::make('Pemasukan', self::rupiah($income))
                ->description(self::compare($income, $prevIncome))
                ->descriptionIcon(self::trendIcon($income, $prevIncome))
                ->chart(self::cumulative($incomeDaily))
                ->color('success')
                ->url(route('filament.admin.resources.orders.index')),

            Stat::make('Pengeluaran', self::rupiah($expenses))
                ->description(self::compare($expenses, $prevExpenses))
                ->descriptionIcon(self::trendIcon($expenses, $prevExpenses))
                ->chart(self::cumulative($expenseDaily))
                ->color('gray')
                ->url(route('filament.admin.resources.expenses.index')),

            Stat::make('Laba bersih', self::rupiah($profit))
                ->description($profit < 0 ? 'Pengeluaran lebih besar dari pemasukan' : 'Pemasukan dikurangi pengeluaran')
                ->descriptionIcon($profit < 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle')
                ->chart(self::cumulative($profitDaily))
                ->color($profit < 0 ? 'danger' : 'success'),
        ];
    }

    /**
     * Jumlah per tanggal dari tanggal 1 s.d. hari ini (hari kosong = 0), satu query.
     *
     * @return list<float>
     */
    private function daily($query, string $column): array
    {
        $totals = $query->selectRaw("DATE({$column}) as d, SUM(amount) as total")
            ->groupBy('d')
            ->pluck('total', 'd');

        $days = [];
        for ($day = now()->startOfMonth(); $day->lte(today()); $day = $day->addDay()) {
            $days[] = (float) ($totals[$day->toDateString()] ?? 0);
        }

        return $days;
    }

    /** Grafik kartu = akumulasi sejak tanggal 1, supaya terbaca sebagai "naik terus" atau "tertahan". */
    private static function cumulative(array $daily): array
    {
        $sum = 0;

        return array_map(function ($v) use (&$sum) {
            return $sum += $v;
        }, $daily);
    }

    /** Tanpa ikon tren kalau bulan lalu belum ada data: tidak ada yang dibandingkan. */
    private static function trendIcon(float $now, float $before): ?string
    {
        if ($before <= 0) {
            return null;
        }

        return $now >= $before ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';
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
