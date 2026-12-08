<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderFlowException;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderWorkflow;
use Illuminate\Database\QueryException;
use Livewire\Livewire;
use Tests\TestCase;

/** Penjaga untuk temuan audit: status basi, catat ganda, pengembalian, dana kembali, paket, keranjang. */
class AuditFixesTest extends TestCase
{
    private function admin(): User
    {
        return User::where('email', 'admin@adzracamping.com')->firstOrFail();
    }

    private function rentalOrder(string $status, float $total = 100000, int $qty = 1): Order
    {
        $order = Order::create([
            'type' => 'rental', 'source' => 'online', 'user_id' => User::factory()->pelanggan()->create()->id,
            'status' => $status, 'start_date' => today()->addDay(), 'end_date' => today()->addDays(2),
            'subtotal' => $total, 'dp_amount' => $total / 2, 'discount_amount' => 0, 'total' => $total,
        ]);
        $item = Item::where('type', 'rental')->firstOrFail();
        $order->orderItems()->create(['item_id' => $item->id, 'item_name' => $item->name, 'qty' => $qty, 'unit_price' => $total]);

        return $order;
    }

    public function test_stale_order_object_cannot_overwrite_a_newer_status(): void
    {
        $order = $this->rentalOrder(OrderStatus::MenungguVerifikasi->value);
        $stale = Order::findOrFail($order->id); // dimuat tugas kedaluwarsa

        app(OrderWorkflow::class)->approvePayment($order, $this->admin()); // admin menyetujui duluan

        try {
            app(OrderWorkflow::class)->expire($stale);
            $this->fail('Order yang sudah disetujui ikut kedaluwarsa');
        } catch (OrderFlowException) {
        }
        $this->assertSame(OrderStatus::Dibooking->value, $order->fresh()->status);
    }

    public function test_settlement_is_recorded_once_even_from_a_stale_page(): void
    {
        $order = $this->rentalOrder(OrderStatus::Dibooking->value);
        $order->payments()->create(['kind' => 'dp', 'method' => 'transfer', 'amount' => 50000, 'status' => PaymentStatus::Dp->value]);
        $second = Order::findOrFail($order->id)->load('payments'); // klik kedua, data lama

        app(OrderWorkflow::class)->recordSettlement($order, $this->admin(), 'tunai');
        $this->assertThrows(fn () => app(OrderWorkflow::class)->recordSettlement($second, $this->admin(), 'tunai'), OrderFlowException::class);
        $this->assertSame(1, $order->payments()->where('kind', 'pelunasan')->count());

        // Penjaga di database juga menolak pelunasan kedua
        $this->assertThrows(fn () => Payment::create(['order_id' => $order->id, 'kind' => 'pelunasan', 'method' => 'tunai', 'amount' => 1, 'status' => 'lunas']), QueryException::class);
    }

    public function test_return_cannot_mark_more_items_lost_than_rented(): void
    {
        $order = $this->rentalOrder(OrderStatus::SedangDisewa->value, qty: 1);
        $item = $order->orderItems()->first()->item;
        $stock = $item->stock_total;
        $other = Item::where('type', 'rental')->whereKeyNot($item->id)->firstOrFail();
        $base = ['returned_date' => today()->addDays(2)->toDateString(), 'fine_payment_method' => 'tunai'];

        foreach ([[$item->id, 10], [$other->id, 1]] as [$itemId, $qty]) {
            $this->assertThrows(fn () => app(OrderWorkflow::class)->processReturn($order, $this->admin(), $base + [
                'items' => [['item_id' => $itemId, 'qty' => $qty, 'condition' => 'hilang']],
            ]), OrderFlowException::class);
        }
        $this->assertSame($stock, $item->fresh()->stock_total);
        $this->assertSame(OrderStatus::SedangDisewa->value, $order->fresh()->status);
    }

    public function test_refunded_cancellation_is_not_counted_as_income(): void
    {
        $kept = $this->rentalOrder(OrderStatus::Dibooking->value);
        $refunded = $this->rentalOrder(OrderStatus::Dibooking->value);
        foreach ([$kept, $refunded] as $order) {
            $order->payments()->create(['kind' => 'dp', 'method' => 'transfer', 'amount' => 50000, 'status' => PaymentStatus::Dp->value]);
        }

        app(OrderWorkflow::class)->cancel($kept, 'No-show, DP hangus');
        app(OrderWorkflow::class)->cancel($refunded, 'Toko batal', refunded: true);

        $this->assertSame(PaymentStatus::Dp->value, $kept->payments()->first()->status);
        $this->assertSame(PaymentStatus::Dikembalikan->value, $refunded->payments()->first()->status);
        $this->assertNotContains(PaymentStatus::Dikembalikan->value, PaymentStatus::counted());
    }

    public function test_bundle_with_active_orders_reports_it(): void
    {
        $bundle = Bundle::has('bundleItems')->firstOrFail();
        $this->assertFalse($bundle->hasActiveOrders());

        $order = $this->rentalOrder(OrderStatus::Dibooking->value);
        $order->orderItems()->create(['bundle_id' => $bundle->id, 'item_name' => $bundle->name, 'qty' => 1, 'unit_price' => 1]);
        $this->assertTrue($bundle->hasActiveOrders());

        $order->update(['status' => OrderStatus::Selesai->value]);
        $this->assertFalse($bundle->hasActiveOrders());
    }

    public function test_owner_can_reject_delete_request_of_category_that_got_items(): void
    {
        $category = Item::firstOrFail()->category;
        $category->forceFill(['delete_requested_by' => $this->admin()->id, 'delete_requested_at' => now()])->save();

        $this->actingAs(User::where('email', 'owner@adzracamping.com')->firstOrFail());
        Livewire::test(ListCategories::class)->callTableAction('reject_delete', $category);

        $this->assertNull($category->refresh()->delete_requested_at);
    }

    public function test_checkout_shows_store_bank_info_and_cart_survives_quote_in_promo(): void
    {
        \App\Models\Setting::set('bank_info', 'BRI 0001-02-03 a/n Toko Uji');
        \App\Models\PromoCode::create(['code' => 'JUMAT', 'type' => 'percent', 'value' => 10, 'is_active' => true, 'description' => "Promo Jum'at"]);
        $this->actingAs(User::factory()->pelanggan()->create());
        $item = Item::where('type', 'rental')->firstOrFail();
        $item->update(['stock_total' => 5]);
        app(CartService::class)->addRental($item, 1, today()->addDay()->toDateString(), today()->addDays(2)->toDateString());
        app(CartService::class)->applyPromo('JUMAT');

        $this->get(route('checkout', ['type' => 'rental']))->assertOk()
            ->assertSee('BRI 0001-02-03 a/n Toko Uji')
            ->assertDontSee('123-456-7890');

        // Kutip tunggal tidak boleh memotong string JavaScript di x-data
        $this->get(route('cart'))->assertOk()->assertSee("promoDescDisplay: 'Promo Jum\u0027at'", false);
    }

    public function test_adding_same_rental_twice_adds_up(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create());
        $item = Item::where('type', 'rental')->firstOrFail();
        $item->update(['stock_total' => 10]);
        $cart = app(CartService::class);
        $start = today()->addDay()->toDateString();
        $end = today()->addDays(2)->toDateString();

        $cart->addRental($item, 2, $start, $end);
        $cart->addRental($item, 1, $start, $end);

        $this->assertSame(3, array_values($cart->rental())[0]['qty']);
    }
}
