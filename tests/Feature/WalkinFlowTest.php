<?php

namespace Tests\Feature;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource\Pages\CreateOrder;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Http\Controllers\KtpLinkController;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** PRD §4.4 skenario B: walk-in dibayar di kasir, KTP lewat QR, lalu serah terima. */
class WalkinFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Repeater::fake();
        $this->actingAs(User::where('email', 'admin@adzracamping.com')->firstOrFail());
    }

    private function walkinCustomer(): User
    {
        // Pelanggan walk-in biasanya tanpa email dan tanpa password.
        return User::create(['name' => 'Budi Walkin', 'phone' => '+6281299990000', 'is_active' => true])->assignRole('pelanggan');
    }

    private function item(string $type, float $price, int $stock = 5): Item
    {
        $item = Item::where('type', $type)->firstOrFail();
        $item->update(['price' => $price, 'stock_total' => $stock, 'is_active' => true]);

        return $item;
    }

    public function test_walkin_rental_is_booked_and_paid_without_verification(): void
    {
        $item = $this->item('rental', 40000);
        $customer = $this->walkinCustomer();

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $customer->id,
                'type' => 'rental',
                'start_date' => today()->toDateString(),
                'end_date' => today()->addDays(2)->toDateString(),
                // unit_price dikirim client tapi harus diabaikan: harga selalu dari data barang.
                'orderItems' => [['item_id' => $item->id, 'item_name' => $item->name, 'qty' => 2, 'unit_price' => 1]],
                'payment_kind' => 'penuh',
                'payment_method' => 'tunai',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::with('payments', 'orderItems')->latest('id')->firstOrFail();
        $this->assertSame('walkin', $order->source);
        $this->assertSame(OrderStatus::Dibooking->value, $order->status);
        $this->assertEquals(160000, (float) $order->total); // 2 × 40.000 × 2 hari
        $this->assertEquals(40000, (float) $order->orderItems->first()->unit_price);

        $payment = $order->payments->sole();
        $this->assertSame(['penuh', 'tunai', PaymentStatus::Lunas->value], [$payment->kind, $payment->method, $payment->status]);
        $this->assertEquals(160000, (float) $payment->amount);
        $this->assertSame(0.0, $order->remaining_payment);
    }

    public function test_walkin_dp_must_be_settled_before_handover(): void
    {
        $item = $this->item('rental', 50000);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $this->walkinCustomer()->id,
                'type' => 'rental',
                'start_date' => today()->addDay()->toDateString(),
                'end_date' => today()->addDays(2)->toDateString(),
                'orderItems' => [['item_id' => $item->id, 'item_name' => $item->name, 'qty' => 1]],
                'payment_kind' => 'dp',
                'payment_method' => 'qris',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::latest('id')->firstOrFail();
        $this->assertEquals(50000, (float) $order->total);
        $this->assertEquals(25000, (float) $order->dp_amount);
        $this->assertSame(PaymentStatus::Dp->value, $order->payments()->sole()->status);
        $this->assertEquals(25000, $order->remaining_payment);
    }

    public function test_walkin_sale_is_finished_immediately_and_reduces_stock(): void
    {
        $item = $this->item('sale', 75000, stock: 4);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $this->walkinCustomer()->id,
                'type' => 'sale',
                'orderItems' => [['item_id' => $item->id, 'item_name' => $item->name, 'qty' => 3]],
                'payment_method' => 'transfer',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::Selesai->value, $order->status);
        $this->assertEquals(225000, (float) $order->total);
        $this->assertSame(PaymentStatus::Lunas->value, $order->payments()->sole()->status);
        $this->assertSame(1, $item->fresh()->stock_total);
    }

    public function test_customer_uploads_ktp_from_qr_link_without_logging_in(): void
    {
        $order = $this->bookedWalkin();
        $url = KtpLinkController::urlFor($order);

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Kirim foto KTP');
        $this->post($url, ['ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500)])->assertRedirect($url);

        $this->assertSame(KtpStatus::MenungguCek->value, $order->fresh()->identityDocument->status);

        // Setelah kasir mencocokkan KTP, serah terima bisa dilakukan.
        $admin = User::where('email', 'admin@adzracamping.com')->firstOrFail();
        app(OrderWorkflow::class)->verifyKtp($order->fresh(), $admin);
        app(OrderWorkflow::class)->handover($order->fresh());
        $this->assertSame(OrderStatus::SedangDisewa->value, $order->fresh()->status);

        // Tautan yang sama tidak bisa dipakai lagi setelah barang diserahkan.
        $this->post($url, ['ktp' => UploadedFile::fake()->image('ktp.jpg')])->assertForbidden();
    }

    public function test_ktp_link_rejects_missing_tampered_or_expired_signature(): void
    {
        $order = $this->bookedWalkin();
        $other = $this->bookedWalkin();
        auth()->logout();

        $this->get(route('ktp.link', $order->order_no))->assertForbidden();

        $tampered = str_replace($order->order_no, $other->order_no, KtpLinkController::urlFor($order));
        $this->post($tampered, ['ktp' => UploadedFile::fake()->image('ktp.jpg')])->assertForbidden();

        $url = KtpLinkController::urlFor($order);
        $this->travel(KtpLinkController::VALID_MINUTES + 1)->minutes();
        $this->get($url)->assertForbidden();

        $this->assertNull($other->fresh()->identityDocument);
    }

    public function test_order_list_separates_online_and_walkin(): void
    {
        $walkin = $this->bookedWalkin();
        $online = Order::create([
            'type' => 'rental', 'source' => 'online', 'user_id' => $walkin->user_id,
            'status' => OrderStatus::MenungguVerifikasi->value,
            'start_date' => today(), 'end_date' => today()->addDay(),
            'subtotal' => 10000, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 10000,
        ]);

        Livewire::withQueryParams(['activeTab' => 'walkin'])->test(ListOrders::class)
            ->assertCanSeeTableRecords([$walkin])
            ->assertCanNotSeeTableRecords([$online])
            ->assertTableActionVisible('ktp_link', $walkin)
            ->mountTableAction('ktp_link', $walkin)
            ->assertSee('Minta pelanggan memindai QR')
            ->assertSee('<svg', escape: false);

        Livewire::withQueryParams(['activeTab' => 'online'])->test(ListOrders::class)
            ->assertCanSeeTableRecords([$online])
            ->assertCanNotSeeTableRecords([$walkin]);
    }

    private function bookedWalkin(): Order
    {
        return Order::create([
            'type' => 'rental', 'source' => 'walkin', 'user_id' => $this->walkinCustomer()->id,
            'status' => OrderStatus::Dibooking->value,
            'start_date' => today(), 'end_date' => today()->addDay(),
            'subtotal' => 0, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 0,
        ]);
    }
}
