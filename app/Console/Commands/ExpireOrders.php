<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Console\Command;
use Throwable;

/**
 * PRD §5: order yang tidak diverifikasi dalam X jam (Setting expire_hours) → Kedaluwarsa.
 * Stok dilepas & KTP (jika ada) dihapus oleh OrderWorkflow.
 */
class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Tandai pesanan menunggu verifikasi yang melewati batas waktu sebagai kedaluwarsa';

    public function handle(OrderWorkflow $workflow): int
    {
        $count = 0;

        Order::query()
            ->where('status', OrderStatus::MenungguVerifikasi->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->with('identityDocument')
            ->chunkById(100, function ($orders) use ($workflow, &$count) {
                foreach ($orders as $order) {
                    try {
                        $workflow->expire($order);
                        $count++;
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            });

        $this->info("{$count} pesanan ditandai kedaluwarsa.");

        return self::SUCCESS;
    }
}
