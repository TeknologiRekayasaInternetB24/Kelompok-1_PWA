<?php

namespace Tests\Feature;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Filament\Widgets\CashierQueueWidget;
use App\Models\IdentityDocument;
use App\Models\Order;
use App\Models\User;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    /** Antrean kasir dipisah per alur (online / walk-in / pengembalian), dihitung dalam satu query. */
    public function test_cashier_queue_counts_each_lane_correctly(): void
    {
        $customer = User::factory()->create()->assignRole('pelanggan');
        $make = fn (string $source, string $status, ?string $start = null, ?string $end = null) => Order::create([
            'type' => 'rental', 'source' => $source, 'user_id' => $customer->id, 'status' => $status,
            'start_date' => $start, 'end_date' => $end,
            'subtotal' => 10000, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 10000,
        ]);
        $ktp = fn (Order $order) => IdentityDocument::create([
            'order_id' => $order->id, 'file_path' => 'private/ktp/x.bin',
            'status' => KtpStatus::MenungguCek->value, 'uploaded_at' => now(),
        ]);
        $today = today()->toDateString();
        $day = fn (int $offset) => today()->addDays($offset)->toDateString();

        // Online
        $make('online', OrderStatus::MenungguVerifikasi->value, $today, $day(1));
        $make('online', OrderStatus::MenungguVerifikasi->value, $today, $day(1));
        $ktp($make('online', OrderStatus::Dibooking->value, $today, $day(2)));      // ambil hari ini, KTP masuk
        $make('online', OrderStatus::Dibooking->value, $day(1), $day(3));
        $make('online', OrderStatus::SedangDisewa->value, $day(-3), $today);        // kembali hari ini
        $make('online', OrderStatus::SedangDisewa->value, $day(-4), $day(-1));      // terlambat
        $make('online', OrderStatus::SedangDisewa->value, $day(-1), $day(1));       // belum jatuh tempo
        $make('online', OrderStatus::Selesai->value, $day(-5), $day(-2));

        // Walk-in
        $ktp($make('walkin', OrderStatus::Dibooking->value, $today, $day(1)));
        $make('walkin', OrderStatus::Dibooking->value, $today, $day(1));            // belum unggah KTP
        $make('walkin', OrderStatus::SedangDisewa->value, $day(-3), $day(-2));      // terlambat

        $this->actingAs(User::where('email', 'admin@adzracamping.com')->firstOrFail());

        $lanes = (fn () => $this->getViewData())->call(new CashierQueueWidget)['lanes'];
        $counts = array_map(fn ($lane) => array_column($lane['steps'], 'count', 'label'), $lanes);

        $this->assertSame([
            'online' => ['Cek pembayaran' => 2, 'Cek KTP' => 1, 'Menunggu diambil' => 2],
            'walkin' => ['Cek KTP' => 1, 'Menunggu diambil' => 2],
            'return' => ['Harus kembali' => 3],
        ], $counts);
        $this->assertSame('1 dijadwalkan ambil hari ini', $lanes['online']['steps'][2]['hint']);
        $this->assertSame('1 belum unggah, tunjukkan QR Unggah KTP', $lanes['walkin']['steps'][0]['hint']);
        $this->assertSame('2 sudah lewat tanggal kembali', $lanes['return']['steps'][0]['hint']);
    }

    public function test_owner_dashboard_renders_every_widget_in_one_request(): void
    {
        $this->actingAs(User::where('email', 'owner@adzracamping.com')->firstOrFail())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Antrean kasir')
            ->assertSee('Transaksi walk-in baru')
            ->assertSee('Jadwal hari ini')
            ->assertSee('Keuangan bulan ini')
            ->assertSee('Pesanan terbaru')
            ->assertSee('Kunjungan terbaru');
    }
}
