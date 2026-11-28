<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Item;
use App\Services\StockService;
use App\Support\RentalPeriod;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

/**
 * Transaksi walk-in (PRD §4.4 skenario B, FR-14). Pelanggan ada di depan kasir dan
 * membayar di tempat, jadi tidak ada tahap "Menunggu Verifikasi":
 * - sewa → Dibooking + pembayaran tercatat; lanjut KTP lewat QR, lalu Serah Terima
 * - beli → langsung Selesai (dibayar dan dibawa pulang)
 * Harga dan total selalu dihitung dari data barang.
 */
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Transaksi walk-in';

    protected static ?string $breadcrumb = 'Transaksi walk-in';

    protected static bool $canCreateAnother = false;

    // Pesanan, barang, stok, dan pembayaran tersimpan semua atau tidak sama sekali.
    protected ?bool $hasDatabaseTransactions = true;

    /** @var array{kind: string, method: string} */
    private array $payment;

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
        $rental = $data['type'] === 'rental';

        $this->payment = [
            'kind' => $rental && ($data['payment_kind'] ?? null) === 'dp' ? 'dp' : 'penuh',
            'method' => $data['payment_method'],
        ];
        unset($data['payment_kind'], $data['payment_method']);

        $data['source'] = 'walkin';
        $data['created_by'] = auth()->id();
        $data['status'] = $rental ? OrderStatus::Dibooking->value : OrderStatus::Selesai->value;
        if (! $rental) {
            $data['start_date'] = $data['end_date'] = null;
        }

        return $data;
    }

    /** Total dari barang × qty × hari, catat pembayaran kasir, dan kurangi stok barang jual. */
    protected function afterCreate(): void
    {
        $order = $this->record->load('orderItems');
        $days = $order->type === 'rental'
            ? RentalPeriod::daysBetween($order->start_date->toDateString(), $order->end_date->toDateString())
            : 1;

        $total = $order->orderItems->sum(fn ($l) => $l->qty * (float) $l->unit_price * $days);
        $dp = $this->payment['kind'] === 'dp' ? round($total / 2) : 0;
        $order->update(['subtotal' => $total, 'total' => $total, 'dp_amount' => $dp]);

        $order->payments()->create([
            'kind' => $this->payment['kind'],
            'method' => $this->payment['method'],
            'amount' => $dp > 0 ? $dp : $total,
            'status' => $dp > 0 ? PaymentStatus::Dp->value : PaymentStatus::Lunas->value,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        if ($order->type === 'sale') {
            foreach ($order->orderItems as $line) {
                Item::whereKey($line->item_id)->decrement('stock_total', $line->qty);
            }
        }
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Simpan transaksi');
    }

    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('index', ['activeTab' => 'walkin']);
    }

    protected function getCreatedNotification(): ?Notification
    {
        $order = $this->record;

        return Notification::make()
            ->success()
            ->title($order->type === 'rental' ? "Sewa {$order->order_no} dibooking" : "Penjualan {$order->order_no} selesai")
            ->body($order->type === 'rental'
                ? 'Lanjutkan dari menu Aksi: QR Unggah KTP, Cek KTP, lalu Serah Terima dan cetak nota.'
                : 'Pembayaran tercatat. Cetak nota dari menu Aksi.')
            ->persistent();
    }

    private function fail(string $message): never
    {
        Notification::make()->title('Pesanan tidak dapat dibuat')->body($message)->danger()->send();
        $this->halt();
    }
}
