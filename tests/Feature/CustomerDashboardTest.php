<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Dashboard pelanggan, rincian DP, batas bukti bayar 5 MB, dan isolasi transaksi antar pelanggan. */
class CustomerDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function customer(string $phone): User
    {
        return User::factory()->create(['phone' => $phone])->assignRole('pelanggan');
    }

    private function admin(): User
    {
        return User::where('email', 'admin@adzracamping.com')->firstOrFail();
    }

    private function rentalItem(): Item
    {
        $item = Item::where('type', 'rental')->firstOrFail();
        $item->update(['stock_total' => 10, 'price' => 40000]);

        return $item;
    }

    private function addRental(Item $item): void
    {
        $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $item->id,
            'qty' => 1,
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
        ])->assertOk();
    }

    /** 1 unit × 40.000 × 2 hari = 80.000. */
    private function checkoutRental(User $user, string $kind = 'dp', ?UploadedFile $proof = null): Order
    {
        $this->actingAs($user);
        $this->addRental($this->rentalItem());

        $this->post(route('checkout.process'), [
            'type' => 'rental',
            'payment_kind' => $kind,
            'payment_method' => 'transfer',
            'proof' => $proof ?? UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirectContains('https://wa.me/');

        return Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    public function test_dp_splits_upfront_and_store_amounts_from_checkout_onwards(): void
    {
        $order = $this->checkoutRental($this->customer('+6281200002001'));

        // Sebelum diverifikasi pun sisa di toko sudah dikurangi DP
        $this->assertEquals(40000, $order->upfront_amount);
        $this->assertEquals(40000, $order->due_at_store);
        $this->assertSame('menunggu', $order->payment_state['key']);

        app(OrderWorkflow::class)->approvePayment($order, $this->admin());
        $order->refresh();
        $this->assertEquals(40000, $order->due_at_store);
        $this->assertSame('dp', $order->payment_state['key']);

        app(OrderWorkflow::class)->recordSettlement($order, $this->admin(), 'tunai');
        $order->refresh();
        $this->assertEquals(0, $order->due_at_store);
        $this->assertSame('lunas', $order->payment_state['key']);

        $this->get(route('pesanan.detail', $order->order_no))
            ->assertOk()
            ->assertSee('Dibayar di muka (DP 50%)')
            ->assertSee('Lunas');
    }

    public function test_full_payment_leaves_nothing_due_at_store(): void
    {
        $order = $this->checkoutRental($this->customer('+6281200002002'), 'penuh');

        $this->assertEquals(80000, $order->upfront_amount);
        $this->assertEquals(0, $order->due_at_store);
    }

    public function test_checkout_shows_dp_now_and_at_store(): void
    {
        $this->actingAs($this->customer('+6281200002003'));
        $this->addRental($this->rentalItem());

        $this->get(route('checkout', ['type' => 'rental']))
            ->assertOk()
            ->assertSee('Rp 40.000')
            ->assertSee('+ Rp 40.000 di toko')
            ->assertSee('Maksimal ukuran file 5 MB');
    }

    public function test_payment_proof_up_to_5_mb_is_accepted_and_larger_is_rejected(): void
    {
        $user = $this->customer('+6281200002004');
        $this->checkoutRental($user, 'penuh', UploadedFile::fake()->create('bukti.pdf', 5000, 'application/pdf'));

        $this->addRental($this->rentalItem());
        $this->post(route('checkout.process'), [
            'type' => 'rental',
            'payment_kind' => 'penuh',
            'payment_method' => 'transfer',
            'proof' => UploadedFile::fake()->create('bukti.pdf', 5200, 'application/pdf'),
        ])->assertSessionHasErrors(['proof' => 'Ukuran bukti pembayaran maksimal 5 MB.']);
    }

    public function test_dashboard_shows_cart_active_orders_and_ktp_card(): void
    {
        $user = $this->customer('+6281200002005');
        $order = $this->checkoutRental($user);
        app(OrderWorkflow::class)->approvePayment($order, $this->admin());

        // Barang lain masih di keranjang
        $this->addRental($this->rentalItem());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Di keranjang')
            ->assertSee('#'.$order->order_no)
            ->assertSee('Unggah foto KTP untuk #'.$order->order_no)
            ->assertSee('DP 50% diterima');

        // KTP bisa diunggah langsung dari dashboard dan kembali ke dashboard
        $this->from(route('dashboard'))
            ->post(route('order.upload-ktp', $order->order_no), [
                'ktp_for' => $order->order_no,
                'ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500),
            ])->assertRedirect(route('dashboard'));
        $this->assertSame('menunggu_cek', $order->fresh()->identityDocument->status);
    }

    public function test_history_tab_lists_finished_orders(): void
    {
        $user = $this->customer('+6281200002006');
        $order = $this->checkoutRental($user);
        app(OrderWorkflow::class)->cancel($order, 'Batal atas permintaan pelanggan');

        $this->get(route('dashboard'))->assertOk()->assertDontSee('#'.$order->order_no);
        $this->get(route('dashboard', ['tab' => 'riwayat']))
            ->assertOk()
            ->assertSee('#'.$order->order_no)
            ->assertSee('Dibatalkan');

        $this->get('/pesanan-saya')->assertRedirect('/akun?tab=riwayat');
    }

    public function test_customer_never_sees_or_touches_another_customers_order(): void
    {
        $owner = $this->customer('+6281200002007');
        $order = $this->checkoutRental($owner);
        app(OrderWorkflow::class)->approvePayment($order, $this->admin());

        $other = $this->customer('+6281200002008');
        $this->actingAs($other);

        foreach (['berlangsung', 'riwayat'] as $tab) {
            $this->get(route('dashboard', ['tab' => $tab]))->assertOk()->assertDontSee($order->order_no);
        }
        $this->get(route('pesanan.detail', $order->order_no))->assertForbidden();
        $this->get(route('order.nota', $order->order_no))->assertForbidden();
        $this->post(route('order.upload-ktp', $order->order_no), [
            'ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500),
        ])->assertForbidden();
        $this->assertNull($order->fresh()->identityDocument);
    }

    public function test_guide_is_public_and_dashboard_requires_login(): void
    {
        $this->get(route('panduan'))
            ->assertOk()
            ->assertSee('Cara sewa')
            ->assertSee('maksimal 5 MB')
            ->assertSee('DP 50%');

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
