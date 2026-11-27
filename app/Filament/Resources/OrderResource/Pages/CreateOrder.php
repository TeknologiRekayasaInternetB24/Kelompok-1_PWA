<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Item;
use App\Services\StockService;
use App\Support\RentalPeriod;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

/** Transaksi walk-in (PRD FR-14): stok dicek, total dihitung server dari item. */
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function beforeCreate(): void
    {
        $data = $this->form->getRawState();
        $lines = collect($data['orderItems'] ?? []);
        $demand = $lines->groupBy('item_id')->map(fn ($rows) => $rows->sum(fn ($r) => (int) $r['qty']));
        $items = Item::whereIn('id', $demand->keys())->get()->keyBy('id');

        $wrongType = $items->first(fn (Item $i) => $i->type !== $data['type']);
        if ($wrongType) {
            $this->fail("{$wrongType->name} bukan barang ".($data['type'] === 'rental' ? 'sewa' : 'jual').'.');
        }

        $available = app(StockService::class)->availableForItems(
            $items,
            $data['type'] === 'rental' ? $data['start_date'] : null,
            $data['type'] === 'rental' ? $data['end_date'] : null,
        );

        foreach ($demand as $itemId => $qty) {
            if (($available[$itemId] ?? 0) < $qty) {
                $this->fail("Stok {$items[$itemId]->name} tidak mencukupi (tersedia: ".($available[$itemId] ?? 0).').');
            }
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['status'] ??= OrderStatus::MenungguVerifikasi->value;
        if ($data['type'] === 'sale') {
            $data['start_date'] = $data['end_date'] = null;
        }

        return $data;
    }

    /** Hitung subtotal/total dari item (bukan input manual) dan kurangi stok barang jual. */
    protected function afterCreate(): void
    {
        $order = $this->record->load('orderItems');
        $days = $order->type === 'rental'
            ? RentalPeriod::daysBetween($order->start_date->toDateString(), $order->end_date->toDateString())
            : 1;

        $subtotal = $order->orderItems->sum(fn ($l) => $l->qty * (float) $l->unit_price * $days);
        $order->update(['subtotal' => $subtotal, 'total' => $subtotal]);

        if ($order->type === 'sale') {
            foreach ($order->orderItems as $line) {
                Item::whereKey($line->item_id)->decrement('stock_total', $line->qty);
            }
        }
    }

    private function fail(string $message): never
    {
        Notification::make()->title('Pesanan tidak dapat dibuat')->body($message)->danger()->send();
        $this->halt();
    }
}
