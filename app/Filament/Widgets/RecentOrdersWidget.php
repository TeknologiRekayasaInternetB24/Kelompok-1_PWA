<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class RecentOrdersWidget extends BaseWidget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasAnyRole(['admin', 'owner']);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()
                    ->with('user:id,name')
                    ->withExists(['payments as has_proof' => fn ($q) => $q->whereNotNull('proof_path')])
                    ->latest('created_at')
            )
            ->heading('Pesanan terbaru')
            ->columns([
                Tables\Columns\TextColumn::make('order_no')
                    ->label('No. order')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Pelanggan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'rental' ? 'Sewa' : 'Beli')
                    ->color('gray')
                    ->label('Tipe'),
                OrderResource::sourceColumn(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($record) => $record->status_label)
                    ->color(fn (string $state) => OrderStatus::tryFrom($state)?->color() ?? 'gray')
                    ->icon(fn (string $state) => OrderStatus::tryFrom($state)?->icon())
                    ->label('Status'),
                Tables\Columns\TextColumn::make('total')
                    ->money('IDR')
                    ->weight('bold')
                    ->alignEnd()
                    ->label('Total'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d/m/Y H:i')
                    ->label('Dibuat'),
            ])
            ->actions([
                Tables\Actions\Action::make('view_proof')
                    ->label('Bukti')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(fn (Order $record) => (bool) $record->has_proof)
                    ->modalWidth('4xl')
                    ->modalHeading(fn (Order $record) => 'Bukti Pembayaran Order #' . $record->order_no)
                    ->modalContent(fn (Order $record) => view('filament.modals.view-payment-proof', ['order' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Tables\Actions\Action::make('open_order')
                    ->label('Kelola')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Order $record) => route('filament.admin.resources.orders.edit', $record)),
            ])
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5);
    }
}
