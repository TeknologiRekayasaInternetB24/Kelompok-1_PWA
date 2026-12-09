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
use App\Support\NotaLink;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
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
                // unit_price dikirim client tapi harus diabaikan: harga selalu dari data barang.
                'lines' => [['item_id' => $item->id, 'qty' => 2, 'unit_price' => 1]],
                'start_date' => today()->toDateString(),
                'end_date' => today()->addDays(2)->toDateString(),
                'payment_kind' => 'penuh',
                'payment_method' => 'tunai',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::with('payments', 'orderItems')->latest('id')->firstOrFail();
        $this->assertSame(['walkin', 'rental', null], [$order->source, $order->type, $order->transaction_no]);
        $this->assertSame(OrderStatus::Dibooking->value, $order->status);
        $this->assertEquals(160000, (float) $order->total); // 2 × 40.000 × 2 hari
        $this->assertEquals(40000, (float) $order->orderItems->first()->unit_price);

        $payment = $order->payments->sole();
        $this->assertSame(['penuh', 'tunai', PaymentStatus::Lunas->value], [$payment->kind, $payment->method, $payment->status]);
        $this->assertEquals(160000, (float) $payment->amount);
        $this->assertSame(0.0, $order->remaining_payment);
    }

    public function test_walkin_rental_cannot_start_in_the_past(): void
    {
        $item = $this->item('rental', 40000);

        foreach ([today()->subDay(), today()->subYear()] as $past) {
            Livewire::test(CreateOrder::class)
                ->fillForm([
                    'user_id' => $this->walkinCustomer()->id,
                    'lines' => [['item_id' => $item->id, 'qty' => 1]],
                    'start_date' => $past->toDateString(),
                    'end_date' => today()->addDay()->toDateString(),
                    'payment_method' => 'tunai',
                ])
                ->call('create')
                ->assertHasFormErrors(['start_date']);
        }

        $this->assertSame(0, Order::count());
    }

    public function test_walkin_rental_only_allows_full_payment(): void
    {
        $item = $this->item('rental', 50000);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $this->walkinCustomer()->id,
                'lines' => [['item_id' => $item->id, 'qty' => 1]],
                'start_date' => today()->addDay()->toDateString(),
                'end_date' => today()->addDays(2)->toDateString(),
                'payment_kind' => 'penuh',
                'payment_method' => 'qris',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::latest('id')->firstOrFail();
        $this->assertEquals(50000, (float) $order->total);
        $this->assertEquals(0, (float) $order->dp_amount);
        $this->assertSame(PaymentStatus::Lunas->value, $order->payments()->sole()->status);
        $this->assertEquals(0, $order->remaining_payment);
    }

    public function test_walkin_sale_is_finished_immediately_and_reduces_stock(): void
    {
        $item = $this->item('sale', 75000, stock: 4);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $this->walkinCustomer()->id,
                'transaction_type' => 'sale',
                'lines' => [['item_id' => $item->id, 'qty' => 3]],
                'payment_method' => 'transfer',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(['sale', OrderStatus::Selesai->value], [$order->type, $order->status]);
        $this->assertNull($order->start_date);
        $this->assertEquals(225000, (float) $order->total);
        $this->assertSame(PaymentStatus::Lunas->value, $order->payments()->sole()->status);
        $this->assertSame(1, $item->fresh()->stock_total);
    }

    public function test_insufficient_stock_saves_nothing(): void
    {
        $tent = $this->item('rental', 40000, stock: 5);
        $gas = $this->item('sale', 25000, stock: 1);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $this->walkinCustomer()->id,
                'transaction_type' => 'mixed',
                'lines' => [['item_id' => $tent->id, 'qty' => 1], ['item_id' => $gas->id, 'qty' => 2]],
                'start_date' => today()->toDateString(),
                'end_date' => today()->addDay()->toDateString(),
                'payment_method' => 'tunai',
            ])
            ->call('create')
            ->assertNotified('Transaksi tidak dapat disimpan');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $gas->fresh()->stock_total);
    }

    /** Sewa + beli dalam satu transaksi: dipecah per jenis, diikat satu nomor transaksi. */
    public function test_mixed_walkin_is_split_into_rental_and_sale_orders(): void
    {
        $tent = $this->item('rental', 40000);
        $gas = $this->item('sale', 25000, stock: 10);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $this->walkinCustomer()->id,
                'transaction_type' => 'mixed',
                'lines' => [['item_id' => $tent->id, 'qty' => 1], ['item_id' => $gas->id, 'qty' => 2]],
                'start_date' => today()->toDateString(),
                'end_date' => today()->addDays(2)->toDateString(),
                'payment_kind' => 'penuh',
                'payment_method' => 'tunai',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        [$rental, $sale] = Order::with('orderItems', 'payments')->orderBy('id')->get()->all();

        $this->assertNotNull($rental->transaction_no);
        $this->assertSame($rental->transaction_no, $sale->transaction_no);

        $this->assertSame(['rental', OrderStatus::Dibooking->value], [$rental->type, $rental->status]);
        $this->assertSame([$tent->id], $rental->orderItems->pluck('item_id')->all());
        $this->assertEquals(80000, (float) $rental->total);
        $this->assertSame(PaymentStatus::Lunas->value, $rental->payments->sole()->status); // walk-in selalu bayar penuh

        $this->assertSame(['sale', OrderStatus::Selesai->value], [$sale->type, $sale->status]);
        $this->assertSame([$gas->id], $sale->orderItems->pluck('item_id')->all());
        $this->assertEquals(50000, (float) $sale->total);
        $this->assertSame(PaymentStatus::Lunas->value, $sale->payments->sole()->status);
        $this->assertSame(8, $gas->fresh()->stock_total);
    }

    public function test_nota_has_two_copies_with_rental_and_one_copy_for_sale_only(): void
    {
        $rental = $this->bookedWalkin();
        $sale = Order::create([
            'type' => 'sale', 'source' => 'walkin', 'user_id' => $rental->user_id,
            'status' => OrderStatus::Selesai->value,
            'subtotal' => 0, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 0,
        ]);

        $this->assertSame(['Arsip toko', 'Arsip pelanggan'], $this->renderNota($rental)['copies']);
        $this->assertSame([null], $this->renderNota($sale)['copies']);

        // Satu transaksi sewa + beli: nota mana pun memuat keduanya, 2 bagian karena ada sewa.
        $rental->update(['transaction_no' => 'ADZ-TX-TEST0001']);
        $sale->update(['transaction_no' => 'ADZ-TX-TEST0001']);
        $data = $this->renderNota($sale);
        $this->assertSame(['Arsip toko', 'Arsip pelanggan'], $data['copies']);
        $this->assertSame('ADZ-TX-TEST0001', $data['number']);
        $this->assertSame([$rental->id, $sale->id], $data['orders']->pluck('id')->all());
    }

    public function test_nota_can_be_sent_to_customer_whatsapp_and_opened_without_login(): void
    {
        $order = $this->bookedWalkin();

        $wa = NotaLink::whatsappUrl($order);
        $this->assertStringStartsWith('https://wa.me/6281299990000?text=', $wa);
        parse_str((string) parse_url($wa, PHP_URL_QUERY), $query);
        $this->assertSame(1, preg_match('~https?://\S+/nota/\S+~', $query['text'], $match));

        auth()->logout();
        $this->get($match[0])->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('nota.link', $order->order_no))->assertForbidden(); // tanpa tanda tangan
        $this->get(route('order.nota', $order->order_no))->assertRedirect(route('login'));

        $this->assertSame('6281234567890', NotaLink::waNumber('0812-3456-7890'));
        $this->assertSame('6281234567890', NotaLink::waNumber('+62 812 3456 7890'));
        $this->assertNull(NotaLink::waNumber('123'));
    }

    /** Data yang benar-benar dikirim controller ke view nota. */
    private function renderNota(Order $order): array
    {
        $captured = [];
        View::composer('pdf.nota', function ($view) use (&$captured) {
            $captured = $view->getData();
        });
        $this->get(route('order.nota', $order->order_no))->assertOk();

        return $captured;
    }


    public function test_customer_uploads_ktp_from_qr_link_without_logging_in(): void
    {
        $order = $this->bookedWalkin();
        $url = KtpLinkController::urlFor($order);

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Kirim foto KTP');
        $this->post($url, ['ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500)])->assertRedirect($url);

        $this->assertSame(KtpStatus::MenungguCek->value, $order->fresh()->identityDocument->status);

        // Setelah kasir mencocokkan KTP (pesanan sudah lunas), barang otomatis Sedang Disewa.
        $admin = User::where('email', 'admin@adzracamping.com')->firstOrFail();
        app(OrderWorkflow::class)->verifyKtp($order->fresh(), $admin);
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

        Livewire::withQueryParams(['tab' => 'walkin'])->test(ListOrders::class)
            ->assertCanSeeTableRecords([$walkin])
            ->assertCanNotSeeTableRecords([$online])
            ->assertTableActionVisible('ktp_link', $walkin)
            ->mountTableAction('ktp_link', $walkin)
            ->assertMountedActionModalSee('Minta pelanggan memindai QR')
            ->assertMountedActionModalSeeHtml('<svg');

        Livewire::withQueryParams(['tab' => 'online'])->test(ListOrders::class)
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
