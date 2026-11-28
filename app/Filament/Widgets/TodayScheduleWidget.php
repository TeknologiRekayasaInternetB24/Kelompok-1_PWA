<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Jadwal sewa yang harus ditangani hari ini: barang yang mestinya diambil
 * dan barang yang mestinya kembali, termasuk yang sudah lewat tanggal.
 */
class TodayScheduleWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    // Langsung tampil: ini hal pertama yang dicari kasir.
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasAnyRole(['admin', 'owner']);
    }

    public function table(Table $table): Table
    {
        $today = today()->toDateString();

        return $table
            ->heading('Jadwal hari ini')
            ->description('Sewa yang dijadwalkan diambil atau kembali, termasuk yang terlambat.')
            ->query(
                Order::query()
                    ->with(['user:id,name,phone', 'payments'])
                    ->where('type', 'rental')
                    ->where(fn (Builder $q) => $q
                        ->where(fn (Builder $q) => $q->where('status', OrderStatus::Dibooking->value)->whereDate('start_date', '<=', $today))
                        ->orWhere(fn (Builder $q) => $q->where('status', OrderStatus::SedangDisewa->value)->whereDate('end_date', '<=', $today)))
                    ->orderByRaw('CASE WHEN status = ? THEN end_date ELSE start_date END', [OrderStatus::SedangDisewa->value])
            )
            ->columns([
                Tables\Columns\TextColumn::make('agenda')
                    ->label('Jadwal')
                    ->badge()
                    ->state(fn (Order $record) => self::agenda($record)['label'])
                    ->color(fn (Order $record) => self::agenda($record)['color'])
                    ->icon(fn (Order $record) => self::agenda($record)['icon']),
                Tables\Columns\TextColumn::make('order_no')
                    ->label('No. order')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Pelanggan')
                    ->description(fn (Order $record) => $record->user?->phone)
                    ->searchable(),
                OrderResource::sourceColumn(),
                Tables\Columns\TextColumn::make('period')
                    ->label('Tanggal sewa')
                    ->state(fn (Order $record) => $record->start_date?->format('d/m').' – '.$record->end_date?->format('d/m/Y')),
                Tables\Columns\TextColumn::make('remaining_payment')
                    ->label('Sisa bayar')
                    ->money('IDR')
                    ->alignEnd()
                    ->placeholder('Lunas')
                    ->state(fn (Order $record) => $record->remaining_payment > 0 ? $record->remaining_payment : null),
            ])
            ->actions([
                Tables\Actions\Action::make('open_order')
                    ->label('Kelola')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Order $record) => route('filament.admin.resources.orders.edit', $record)),
            ])
            ->emptyStateIcon('heroicon-o-calendar')
            ->emptyStateHeading('Tidak ada jadwal hari ini')
            ->emptyStateDescription('Belum ada sewa yang harus diambil atau dikembalikan.')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }

    /** @return array{label: string, color: string, icon: string} */
    private static function agenda(Order $order): array
    {
        $today = today();

        if ($order->status === OrderStatus::Dibooking->value) {
            return $order->start_date->lt($today)
                ? ['label' => 'Belum diambil', 'color' => 'warning', 'icon' => 'heroicon-m-exclamation-circle']
                : ['label' => 'Ambil hari ini', 'color' => 'info', 'icon' => 'heroicon-m-arrow-up-tray'];
        }

        $late = (int) $order->end_date->diffInDays($today);

        return $late > 0
            ? ['label' => "Terlambat {$late} hari", 'color' => 'danger', 'icon' => 'heroicon-m-exclamation-triangle']
            : ['label' => 'Kembali hari ini', 'color' => 'primary', 'icon' => 'heroicon-m-arrow-down-tray'];
    }
}
