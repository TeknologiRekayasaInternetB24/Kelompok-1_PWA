<?php

namespace App\Filament\Widgets;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * Antrean kerja kasir: empat hal yang harus diselesaikan di meja kasir.
 * Tiap angka membuka daftar pesanan dengan filter yang sama persis dengan hitungannya.
 */
class CashierQueueWidget extends Widget
{
    protected static string $view = 'filament.widgets.cashier-queue';

    protected static ?int $sort = 1;

    // Langsung tampil: ini hal pertama yang dicari kasir.
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasAnyRole(['admin', 'owner']);
    }

    protected function getViewData(): array
    {
        $today = today()->toDateString();

        $pendingPayment = Order::where('status', OrderStatus::MenungguVerifikasi->value)->count();
        $pendingKtp = Order::whereRelation('identityDocument', 'status', KtpStatus::MenungguCek->value)->count();
        $ready = Order::whereIn('status', [OrderStatus::Dibooking->value, OrderStatus::Dibayar->value])->count();
        $pickupToday = Order::where('status', OrderStatus::Dibooking->value)->whereDate('start_date', $today)->count();
        $onRent = Order::where('status', OrderStatus::SedangDisewa->value);
        $dueBy = (clone $onRent)->whereDate('end_date', '<=', $today)->count();
        $overdue = (clone $onRent)->whereDate('end_date', '<', $today)->count();

        $orders = fn (array $filters) => route('filament.admin.resources.orders.index', ['tableFilters' => $filters]);

        return [
            'updatedAt' => now()->format('H.i'),
            'items' => [
                [
                    'count' => $pendingPayment,
                    'label' => 'Cek pembayaran',
                    'hint' => $pendingPayment ? 'Bukti transfer menunggu diverifikasi' : 'Semua pembayaran sudah dicek',
                    'alert' => $pendingPayment > 0,
                    'url' => $orders(['status' => ['value' => OrderStatus::MenungguVerifikasi->value]]),
                ],
                [
                    'count' => $pendingKtp,
                    'label' => 'Cek KTP',
                    'hint' => $pendingKtp ? 'Wajib terverifikasi sebelum serah terima' : 'Semua KTP sudah dicek',
                    'alert' => $pendingKtp > 0,
                    'url' => $orders(['ktp_menunggu' => ['isActive' => true]]),
                ],
                [
                    'count' => $ready,
                    'label' => 'Siap diambil',
                    'hint' => $pickupToday ? "{$pickupToday} dijadwalkan ambil hari ini" : 'Tidak ada jadwal ambil hari ini',
                    'alert' => false,
                    'url' => $orders(['siap_diambil' => ['isActive' => true]]),
                ],
                [
                    'count' => $dueBy,
                    'label' => 'Harus kembali',
                    'hint' => $overdue ? "{$overdue} sudah lewat tanggal kembali" : 'Jatuh tempo hari ini',
                    'alert' => $overdue > 0,
                    'url' => $orders(['harus_kembali' => ['isActive' => true]]),
                ],
            ],
        ];
    }
}
