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
    /** Antrean kasir dihitung dalam satu query; angkanya harus sama dengan arti tiap kartu. */
    public function test_cashier_queue_counts_each_card_correctly(): void
    {
        $customer = User::factory()->create()->assignRole('pelanggan');
        $make = fn (string $status, ?string $start = null, ?string $end = null) => Order::create([
            'type' => 'rental', 'source' => 'online', 'user_id' => $customer->id, 'status' => $status,
            'start_date' => $start, 'end_date' => $end,
            'subtotal' => 10000, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 10000,
        ]);
        $today = today()->toDateString();

        $make(OrderStatus::MenungguVerifikasi->value, $today, today()->addDay()->toDateString());
        $make(OrderStatus::MenungguVerifikasi->value, $today, today()->addDay()->toDateString());
        $withKtp = $make(OrderStatus::Dibooking->value, $today, today()->addDays(2)->toDateString()); // ambil hari ini
        $make(OrderStatus::Dibooking->value, today()->addDay()->toDateString(), today()->addDays(3)->toDateString());
        $make(OrderStatus::SedangDisewa->value, today()->subDays(3)->toDateString(), $today);                  // kembali hari ini
        $make(OrderStatus::SedangDisewa->value, today()->subDays(4)->toDateString(), today()->subDay()->toDateString()); // terlambat
        $make(OrderStatus::SedangDisewa->value, today()->subDay()->toDateString(), today()->addDay()->toDateString());   // belum jatuh tempo
        $make(OrderStatus::Selesai->value, today()->subDays(5)->toDateString(), today()->subDays(2)->toDateString());

        IdentityDocument::create([
            'order_id' => $withKtp->id, 'file_path' => 'private/ktp/x.bin',
            'status' => KtpStatus::MenungguCek->value, 'uploaded_at' => now(),
        ]);

        $this->actingAs(User::where('email', 'admin@adzracamping.com')->firstOrFail());

        $widget = new CashierQueueWidget;
        $items = (fn () => $this->getViewData())->call($widget)['items'];
        $counts = array_column($items, 'count', 'label');

        $this->assertSame([
            'Cek pembayaran' => 2,
            'Cek KTP' => 1,
            'Siap diambil' => 2,
            'Harus kembali' => 2,
        ], $counts);
        $this->assertSame('1 dijadwalkan ambil hari ini', $items[2]['hint']);
        $this->assertSame('1 sudah lewat tanggal kembali', $items[3]['hint']);
    }

    public function test_owner_dashboard_renders_every_widget_in_one_request(): void
    {
        $this->actingAs(User::where('email', 'owner@adzracamping.com')->firstOrFail())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Antrean kasir')
            ->assertSee('Jadwal hari ini')
            ->assertSee('Keuangan bulan ini')
            ->assertSee('Pesanan terbaru')
            ->assertSee('Kunjungan terbaru');
    }
}
