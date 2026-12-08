<?php

namespace App\Filament\Widgets;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\IdentityDocument;
use App\Models\Order;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * Antrean kasir, dipisah per alur PRD:
 * - Online (§4.1–4.4 A): cek pembayaran → cek KTP (+ pelunasan) → otomatis Sedang Disewa
 * - Walk-in (§4.4 B): sudah bayar di kasir → KTP lewat QR → otomatis Sedang Disewa
 * - Pengembalian (§4.5): sama untuk keduanya
 * Tiap baris membuka daftar pesanan dengan tab dan filter yang sama dengan hitungannya.
 */
class CashierQueueWidget extends Widget
{
    protected string $view = 'filament.widgets.cashier-queue';

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()?->can('kelola pesanan') ?? false;
    }

    protected function getViewData(): array
    {
        $c = $this->counts();
        $orders = fn (?string $tab, array $filters) => OrderResource::getUrl('index', array_filter([
            'tab' => $tab,
            'tableFilters' => $filters,
        ]));
        $ktp = ['ktp_menunggu' => ['isActive' => true]];
        $ready = ['siap_diambil' => ['isActive' => true]];

        return [
            'updatedAt' => now()->format('H.i'),
            'lanes' => [
                'online' => [
                    'title' => 'Pesanan online',
                    'note' => 'Dibayar lewat website, diambil di toko',
                    'icon' => 'heroicon-o-globe-alt',
                    'steps' => [
                        [
                            'label' => 'Cek pembayaran', 'tone' => 'warning', 'count' => $c['online_payment'],
                            'hint' => 'Cocokkan bukti transfer dengan mutasi',
                            'url' => $orders('online', ['status' => ['value' => OrderStatus::MenungguVerifikasi->value]]),
                        ],
                        [
                            'label' => 'Cek KTP', 'tone' => 'info', 'count' => $c['online_ktp'],
                            'hint' => 'Diunggah pelanggan saat tiba di toko',
                            'url' => $orders('online', $ktp),
                        ],
                        [
                            'label' => 'Menunggu diambil', 'tone' => 'primary', 'count' => $c['online_ready'],
                            'hint' => $c['online_pickup_today'] ? "{$c['online_pickup_today']} dijadwalkan ambil hari ini" : 'Tidak ada jadwal ambil hari ini',
                            'url' => $orders('online', $ready),
                        ],
                    ],
                    'action' => null,
                ],
                'walkin' => [
                    'title' => 'Walk-in',
                    'note' => 'Datang langsung dan bayar di kasir',
                    'icon' => 'heroicon-o-building-storefront',
                    'steps' => [
                        [
                            'label' => 'Cek KTP', 'tone' => 'info', 'count' => $c['walkin_ktp'],
                            'hint' => $c['walkin_no_ktp'] ? "{$c['walkin_no_ktp']} belum unggah, tunjukkan QR Unggah KTP" : 'Pelanggan unggah lewat QR di kasir',
                            'url' => $orders('walkin', $ktp),
                        ],
                        [
                            'label' => 'Menunggu diambil', 'tone' => 'primary', 'count' => $c['walkin_ready'],
                            'hint' => 'Setelah KTP cocok dan lunas, status otomatis Sedang Disewa',
                            'url' => $orders('walkin', $ready),
                        ],
                    ],
                    'action' => ['label' => 'Transaksi walk-in baru', 'url' => OrderResource::getUrl('create')],
                ],
                'return' => [
                    'title' => 'Pengembalian',
                    'note' => 'Online dan walk-in',
                    'icon' => 'heroicon-o-arrow-down-tray',
                    'steps' => [
                        [
                            'label' => 'Harus kembali', 'tone' => 'danger', 'count' => $c['due_by'],
                            'hint' => $c['overdue'] ? "{$c['overdue']} sudah lewat tanggal kembali" : 'Jatuh tempo hari ini',
                            'alert' => $c['overdue'] > 0,
                            'url' => $orders(null, ['harus_kembali' => ['isActive' => true]]),
                        ],
                    ],
                    'action' => null,
                ],
            ],
        ];
    }

    /**
     * Semua angka antrean dalam satu query. Widget ini di-poll tiap menit, jadi
     * query-nya dijaga kecil. DATE() dipakai karena kolom tanggal bisa tersimpan
     * dengan jam (SQLite).
     *
     * "Cek pembayaran" tidak disaring sumber: hanya pesanan online yang masuk lewat
     * verifikasi, dan walk-in lama yang terlanjur berstatus itu tetap terlihat.
     *
     * @return array<string, int>
     */
    private function counts(): array
    {
        $today = today()->toDateString();
        $orders = (new Order)->getTable();
        $docs = (new IdentityDocument)->getTable();
        $hasKtp = "EXISTS (SELECT 1 FROM {$docs} d WHERE d.order_id = {$orders}.id AND d.status = ?)";
        $noKtp = "NOT EXISTS (SELECT 1 FROM {$docs} d WHERE d.order_id = {$orders}.id)";
        $booked = OrderStatus::Dibooking->value;
        $waiting = KtpStatus::MenungguCek->value;

        $row = Order::query()->toBase()->selectRaw(
            "SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS online_payment,
             SUM(CASE WHEN source = 'online' AND status = ? AND {$hasKtp} THEN 1 ELSE 0 END) AS online_ktp,
             SUM(CASE WHEN source = 'online' AND status IN (?, ?) THEN 1 ELSE 0 END) AS online_ready,
             SUM(CASE WHEN source = 'online' AND status = ? AND DATE(start_date) = ? THEN 1 ELSE 0 END) AS online_pickup_today,
             SUM(CASE WHEN source = 'walkin' AND status = ? AND {$hasKtp} THEN 1 ELSE 0 END) AS walkin_ktp,
             SUM(CASE WHEN source = 'walkin' AND status = ? AND {$noKtp} THEN 1 ELSE 0 END) AS walkin_no_ktp,
             SUM(CASE WHEN source = 'walkin' AND status = ? THEN 1 ELSE 0 END) AS walkin_ready,
             SUM(CASE WHEN status = ? AND DATE(end_date) <= ? THEN 1 ELSE 0 END) AS due_by,
             SUM(CASE WHEN status = ? AND DATE(end_date) < ? THEN 1 ELSE 0 END) AS overdue",
            [
                OrderStatus::MenungguVerifikasi->value,
                $booked, $waiting,
                $booked, OrderStatus::Dibayar->value,
                $booked, $today,
                $booked, $waiting,
                $booked,
                $booked,
                OrderStatus::SedangDisewa->value, $today,
                OrderStatus::SedangDisewa->value, $today,
            ],
        )->first();

        return array_map('intval', (array) $row);
    }
}
