<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Bundle;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;

/**
 * Perhitungan stok sewa per tanggal (PRD §5):
 *   tersedia = stok_total − Σ qty order aktif yang tanggalnya beririsan
 *
 * Semua perhitungan dilakukan massal (2 query untuk N item) agar tidak terjadi N+1.
 */
class StockService
{
    /**
     * Qty item yang sudah teralokasi pada rentang tanggal (langsung + lewat paket).
     *
     * @param  array<int>  $itemIds
     * @return array<int,int> item_id => qty teralokasi
     */
    public function allocatedForItems(array $itemIds, string $start, string $end): array
    {
        $itemIds = array_values(array_unique(array_filter($itemIds)));
        if ($itemIds === []) {
            return [];
        }

        $activeOrders = Order::query()
            ->select('id')
            ->where('type', 'rental')
            ->whereIn('status', OrderStatus::reservingStock())
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start);

        $direct = OrderItem::query()
            ->whereIn('order_id', $activeOrders)
            ->whereIn('item_id', $itemIds)
            ->groupBy('item_id')
            ->selectRaw('item_id, SUM(qty) as total')
            ->pluck('total', 'item_id');

        $viaBundle = OrderItem::query()
            ->join('bundle_items', 'bundle_items.bundle_id', '=', 'order_items.bundle_id')
            ->whereIn('order_items.order_id', $activeOrders)
            ->whereIn('bundle_items.item_id', $itemIds)
            ->groupBy('bundle_items.item_id')
            ->selectRaw('bundle_items.item_id as item_id, SUM(order_items.qty * bundle_items.qty) as total')
            ->pluck('total', 'item_id');

        $result = [];
        foreach ($itemIds as $id) {
            $result[$id] = (int) ($direct[$id] ?? 0) + (int) ($viaBundle[$id] ?? 0);
        }

        return $result;
    }

    /**
     * Stok tersedia untuk sekumpulan item.
     *
     * @param  Collection<int,Item>|iterable<Item>  $items
     * @return array<int,int> item_id => qty tersedia
     */
    public function availableForItems(iterable $items, ?string $start, ?string $end): array
    {
        $items = collect($items);
        $rentalIds = $items->where('type', 'rental')->pluck('id')->all();
        $allocated = ($start && $end) ? $this->allocatedForItems($rentalIds, $start, $end) : [];

        return $items->mapWithKeys(fn (Item $item) => [
            $item->id => $item->type === 'rental'
                ? max(0, (int) $item->stock_total - ($allocated[$item->id] ?? 0))
                : (int) $item->stock_total,
        ])->all();
    }

    public function availableForItem(Item $item, ?string $start, ?string $end): int
    {
        return $this->availableForItems([$item], $start, $end)[$item->id] ?? 0;
    }

    /** Stok paket = jumlah paket utuh yang bisa dibentuk dari komponen yang tersedia. */
    public function availableForBundle(Bundle $bundle, ?string $start, ?string $end): int
    {
        $bundle->loadMissing('bundleItems.item');
        if ($bundle->bundleItems->isEmpty()) {
            return 0;
        }

        $components = $bundle->bundleItems->pluck('item')->filter();
        if ($components->count() !== $bundle->bundleItems->count() || $components->contains(fn ($i) => ! $i->is_active)) {
            return 0;
        }

        $available = $this->availableForItems($components, $start, $end);

        return (int) $bundle->bundleItems
            ->map(fn ($bi) => intdiv($available[$bi->item_id] ?? 0, max(1, (int) $bi->qty)))
            ->min();
    }
}
