<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\OrderFlowException;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Alur end-to-end sesuai PRD §4–5. */
class OrderFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function customer(): User
    {
        return User::factory()->create(['phone' => '+6281200001111'])->assignRole('pelanggan');
    }

    private function admin(): User
    {
        return User::where('email', 'admin@adzracamping.com')->firstOrFail();
    }

    private function rentalItem(int $stock = 5): Item
    {
        $item = Item::where('type', 'rental')->firstOrFail();
        $item->update(['stock_total' => $stock, 'price' => 40000]);

        return $item;
    }

    private function checkoutRental(User $user, Item $item, int $qty = 1, string $kind = 'penuh'): Order
    {
        $this->actingAs($user);
        $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $item->id,
            'qty' => $qty,
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
        ])->assertOk();

        $this->post(route('checkout.process'), [
            'type' => 'rental',
            'payment_kind' => $kind,
            'payment_method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirectContains('https://wa.me/');

        return Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    public function test_full_rental_flow_from_booking_to_return(): void
    {
        $item = $this->rentalItem();
        $user = $this->customer();
        $wf = app(OrderWorkflow::class);

        // 1. Booking online dengan DP 50%: 1 unit × 40.000 × 2 hari = 80.000, DP 40.000
        $order = $this->checkoutRental($user, $item, 1, 'dp');
        $this->assertSame(OrderStatus::MenungguVerifikasi->value, $order->status);
        $this->assertEquals(80000, (float) $order->total);
        $this->assertEquals(40000, (float) $order->dp_amount);

        // KTP belum boleh diunggah sebelum booking diverifikasi
        $this->post(route('order.upload-ktp', $order->order_no), [
            'ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500),
        ])->assertForbidden();

        // 2. Admin verifikasi pembayaran → Dibooking
        $wf->approvePayment($order, $this->admin());
        $this->assertSame(OrderStatus::Dibooking->value, $order->fresh()->status);
        $this->assertEquals(40000, $order->fresh()->remaining_payment);

        // 3. Pelanggan datang ke toko & unggah KTP (terenkripsi di disk privat)
        $this->post(route('order.upload-ktp', $order->order_no), [
            'ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500),
        ])->assertRedirect();
        $doc = $order->fresh()->identityDocument;
        $this->assertSame('menunggu_cek', $doc->status);
        $this->assertStringNotContainsString('JFIF', Storage::disk('local')->get($doc->file_path));

        // 4. Serah terima ditolak: KTP belum diverifikasi
        $this->assertFlowBlocked(fn () => $wf->handover($order->fresh()));

        // 5. KTP diverifikasi, tapi DP belum lunas → barang belum boleh keluar, tetap Dibooking
        $wf->verifyKtp($order->fresh(), $this->admin());
        $this->assertSame(OrderStatus::Dibooking->value, $order->fresh()->status);
        $this->assertFlowBlocked(fn () => $wf->handover($order->fresh()));

        // 6. Pelunasan di toko → otomatis Sedang Disewa (KTP sudah cocok, sudah lunas)
        $wf->recordSettlement($order->fresh(), $this->admin(), 'tunai');
        $this->assertSame(OrderStatus::SedangDisewa->value, $order->fresh()->status);

        // 7. Pengembalian normal → Selesai, KTP terhapus (file + record)
        $wf->processReturn($order->fresh(), $this->admin(), [
            'returned_date' => $order->end_date->toDateString(),
            'fine_payment_method' => 'tunai',
            'items' => [['item_id' => $item->id, 'qty' => 1, 'condition' => 'baik', 'fine_amount' => 0]],
        ]);

        $order->refresh();
        $this->assertSame(OrderStatus::Selesai->value, $order->status);
        $this->assertNull($order->identityDocument);
        $this->assertFalse(Storage::disk('local')->exists($doc->file_path));
    }

    public function test_lost_item_reduces_stock_and_holds_ktp_and_late_fine_is_automatic(): void
    {
        $item = $this->rentalItem(5);
        $order = $this->checkoutRental($this->customer(), $item, 2);
        $wf = app(OrderWorkflow::class);

        $wf->approvePayment($order, $this->admin());
        $this->post(route('order.upload-ktp', $order->order_no), ['ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500)]);
        $wf->verifyKtp($order->fresh(), $this->admin());
        $this->assertSame(OrderStatus::SedangDisewa->value, $order->fresh()->status, 'Sudah lunas: KTP cocok langsung Sedang Disewa');

        // Terlambat 2 hari: tarif harian = 160.000 / 2 hari = 80.000 → denda 160.000
        $wf->processReturn($order->fresh(), $this->admin(), [
            'returned_date' => $order->end_date->copy()->addDays(2)->toDateString(),
            'fine_payment_method' => 'tunai',
            'items' => [['item_id' => $item->id, 'qty' => 1, 'condition' => 'hilang', 'fine_amount' => 100000]],
        ]);

        $order->refresh();
        $this->assertSame(4, $item->fresh()->stock_total);
        $this->assertSame('ditahan', $order->identityDocument->status);
        $this->assertEquals(2, $order->rentalReturn->late_days);
        $this->assertEquals(260000, (float) $order->payments()->where('kind', 'denda')->sum('amount'));
    }

    public function test_rejected_sale_order_restores_stock(): void
    {
        $item = Item::where('type', 'sale')->firstOrFail();
        $item->update(['stock_total' => 3]);
        $user = $this->customer();

        $this->actingAs($user)->postJson(route('cart.add'), ['type' => 'sale', 'item_id' => $item->id, 'qty' => 2])->assertOk();
        $this->post(route('checkout.process'), [
            'type' => 'sale',
            'payment_kind' => 'dp', // dipaksa penuh untuk pembelian
            'payment_method' => 'qris',
            'proof' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(0, (float) $order->dp_amount);
        $this->assertSame(1, $item->fresh()->stock_total);

        app(OrderWorkflow::class)->rejectPayment($order, $this->admin(), 'Nominal kurang');

        $this->assertSame(OrderStatus::Ditolak->value, $order->fresh()->status);
        $this->assertSame(3, $item->fresh()->stock_total);
    }

    public function test_expired_orders_release_rental_stock(): void
    {
        $item = $this->rentalItem(1);
        $order = $this->checkoutRental($this->customer(), $item, 1);
        $this->assertSame(0, $item->availableStockForDates(today()->addDay()->toDateString(), today()->addDays(3)->toDateString()));

        $order->update(['expires_at' => now()->subMinute()]);
        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Kedaluwarsa->value, $order->fresh()->status);
        $this->assertSame(1, $item->fresh()->availableStockForDates(today()->addDay()->toDateString(), today()->addDays(3)->toDateString()));
    }

    public function test_double_booking_is_prevented_at_checkout(): void
    {
        $item = $this->rentalItem(1);
        $first = $this->customer();
        $second = User::factory()->create()->assignRole('pelanggan');

        // Pelanggan kedua sudah memasukkan ke keranjang saat stok masih ada
        $this->actingAs($second)->postJson(route('cart.add'), [
            'type' => 'rental', 'item_id' => $item->id, 'qty' => 1,
            'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(3)->toDateString(),
        ])->assertOk();
        $secondCart = session()->all();
        $this->flushSession(); // pelanggan pertama punya sesi sendiri

        $this->checkoutRental($first, $item, 1);

        $this->actingAs($second)->withSession($secondCart)->post(route('checkout.process'), [
            'type' => 'rental', 'payment_kind' => 'penuh', 'payment_method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('cart'))->assertSessionHas('error');

        $this->assertSame(0, Order::where('user_id', $second->id)->count());
        // Bukti bayar pelanggan kedua dihapus lagi karena transaksi gagal
        $this->assertCount(1, Storage::disk('local')->allFiles('private/payments'));
    }

    public function test_checkout_uses_current_database_price(): void
    {
        $item = $this->rentalItem();
        $user = $this->customer();
        $this->actingAs($user)->postJson(route('cart.add'), [
            'type' => 'rental', 'item_id' => $item->id, 'qty' => 1,
            'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(2)->toDateString(),
        ]);

        $item->update(['price' => 99000]); // harga berubah setelah masuk keranjang

        $this->post(route('checkout.process'), [
            'type' => 'rental', 'payment_kind' => 'penuh', 'payment_method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $this->assertEquals(99000, (float) Order::where('user_id', $user->id)->firstOrFail()->total);
    }

    public function test_rental_cart_rejects_different_date_ranges(): void
    {
        $item = $this->rentalItem();
        $this->actingAs($this->customer());

        $this->postJson(route('cart.add'), [
            'type' => 'rental', 'item_id' => $item->id, 'qty' => 1,
            'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(2)->toDateString(),
        ])->assertOk();

        $this->postJson(route('cart.add'), [
            'type' => 'rental', 'item_id' => $item->id, 'qty' => 1,
            'start_date' => today()->addDays(5)->toDateString(), 'end_date' => today()->addDays(6)->toDateString(),
        ])->assertStatus(422);
    }

    public function test_rejected_ktp_keeps_order_booked(): void
    {
        $item = $this->rentalItem(5);
        $order = $this->checkoutRental($this->customer(), $item, 2);
        $wf = app(OrderWorkflow::class);

        $wf->approvePayment($order, $this->admin());
        $this->post(route('order.upload-ktp', $order->order_no), ['ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500)]);
        $wf->rejectKtp($order->fresh(), $this->admin());

        $this->assertSame(OrderStatus::Dibooking->value, $order->fresh()->status);
    }

    public function test_invalid_status_transition_is_blocked(): void
    {
        $order = $this->checkoutRental($this->customer(), $this->rentalItem());

        $this->assertFlowBlocked(fn () => app(OrderWorkflow::class)->handover($order));
        $this->assertFlowBlocked(fn () => app(OrderWorkflow::class)->completeSale($order));
    }

    public function test_customer_cannot_access_other_orders_or_private_files(): void
    {
        $order = $this->checkoutRental($this->customer(), $this->rentalItem());
        $other = User::factory()->create()->assignRole('pelanggan');

        $this->actingAs($other);
        $this->get(route('pesanan.detail', $order->order_no))->assertForbidden();
        $this->get(route('order.nota', $order->order_no))->assertForbidden();
        $this->get(route('admin.view-proof', $order->payments()->first()->id))->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.view-proof', $order->payments()->first()->id))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create(['password' => 'Rahasia!2026', 'is_active' => false]);

        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'Rahasia!2026'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_invalid_catalog_dates_do_not_cause_server_error(): void
    {
        $this->get(route('katalog', ['start_date' => 'zzz', 'end_date' => '2020-01-01']))->assertOk();
        $item = Item::where('type', 'rental')->firstOrFail();
        $this->get(route('item.detail', ['slug' => $item->slug, 'start_date' => 'abc']))->assertOk();
    }

    public function test_admin_cannot_manage_users(): void
    {
        $this->actingAs($this->admin())->get('/admin/users')->assertForbidden();
    }

    private function assertFlowBlocked(callable $callback): void
    {
        try {
            $callback();
            $this->fail('OrderFlowException diharapkan.');
        } catch (OrderFlowException) {
            $this->assertTrue(true);
        }
    }
}
