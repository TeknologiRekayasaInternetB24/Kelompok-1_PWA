<?php

namespace App\Filament\Widgets;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Models\IdentityDocument;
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

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasAnyRole(['admin', 'owner']);
    }

    protected function getViewData(): array
    {
        $c = $this->counts();
        $orders = fn (array $filters) => route('filament.admin.resources.orders.index', ['tableFilters' => $filters]);

        return [
            'updatedAt' => now()->format('H.i'),
            'items' => [
                [
                    'tone' => 'warning',
                    'icon' => 'heroicon-o-banknotes',
                    'count' => $c['pending_payment'],
                    'label' => 'Cek pembayaran',
                    'hint' => $c['pending_payment'] ? 'Bukti transfer menunggu diverifikasi' : 'Semua pembayaran sudah dicek',
                    'alert' => $c['pending_payment'] > 0,
                    'url' => $orders(['status' => ['value' => OrderStatus::MenungguVerifikasi->value]]),
                ],
                [
                    'tone' => 'info',
                    'icon' => 'heroicon-o-identification',
                    'count' => $c['pending_ktp'],
                    'label' => 'Cek KTP',
                    'hint' => $c['pending_ktp'] ? 'Wajib terverifikasi sebelum serah terima' : 'Semua KTP sudah dicek',
                    'alert' => $c['pending_ktp'] > 0,
                    'url' => $orders(['ktp_menunggu' => ['isActive' => true]]),
                ],
                [
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-arrow-up-tray',
                    'count' => $c['ready'],
                    'label' => 'Siap diambil',
                    'hint' => $c['pickup_today'] ? "{$c['pickup_today']} dijadwalkan ambil hari ini" : 'Tidak ada jadwal ambil hari ini',
                    'alert' => false,
                    'url' => $orders(['siap_diambil' => ['isActive' => true]]),
                ],
                [
                    'tone' => 'danger',
                    'icon' => 'heroicon-o-arrow-down-tray',
                    'count' => $c['due_by'],
                    'label' => 'Harus kembali',
                    'hint' => $c['overdue'] ? "{$c['overdue']} sudah lewat tanggal kembali" : 'Jatuh tempo hari ini',
                    'alert' => $c['overdue'] > 0,
                    'url' => $orders(['harus_kembali' => ['isActive' => true]]),
                ],
            ],
        ];
    }

    /**
     * Semua angka antrean dalam satu query (dulu enam). Widget ini di-poll tiap menit,
     * jadi query-nya dijaga sekecil mungkin. DATE() dipakai karena kolom tanggal bisa
     * tersimpan dengan jam (SQLite).
     *
     * @return array{pending_payment:int, pending_ktp:int, ready:int, pickup_today:int, due_by:int, overdue:int}
     */
    private function counts(): array
    {
        $today = today()->toDateString();
        $ktpTable = (new IdentityDocument)->getTable();

        $row = Order::query()->toBase()->selectRaw(
            'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending_payment,
             SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) AS ready,
             SUM(CASE WHEN status = ? AND DATE(start_date) = ? THEN 1 ELSE 0 END) AS pickup_today,
             SUM(CASE WHEN status = ? AND DATE(end_date) <= ? THEN 1 ELSE 0 END) AS due_by,
             SUM(CASE WHEN status = ? AND DATE(end_date) < ? THEN 1 ELSE 0 END) AS overdue,
             (SELECT COUNT(*) FROM '.$ktpTable.' WHERE status = ?) AS pending_ktp',
            [
                OrderStatus::MenungguVerifikasi->value,
                OrderStatus::Dibooking->value, OrderStatus::Dibayar->value,
                OrderStatus::Dibooking->value, $today,
                OrderStatus::SedangDisewa->value, $today,
                OrderStatus::SedangDisewa->value, $today,
                KtpStatus::MenungguCek->value,
            ],
        )->first();

        return array_map('intval', (array) $row);
    }
}
