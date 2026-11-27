<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutProcessSubmissionTest extends TestCase
{
    public function test_checkout_process_works_for_rental_with_coupon_and_proof(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $this->actingAs($user);

        $rentalItem = Item::where('type', 'rental')->first();

        // 1. Tambah item rental ke keranjang
        $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $rentalItem->id,
            'qty' => 1,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+1 day')),
        ]);

        // 2. Terapkan kode kupon
        $this->postJson(route('cart.promo.apply'), [
            'promo_code' => 'ADZRAHEMAT',
        ]);

        // 3. Submit checkout form
        $file = UploadedFile::fake()->image('bukti_transfer.jpg');

        $response = $this->post(route('checkout.process'), [
            'type' => 'rental',
            'payment_kind' => 'penuh',
            'payment_method_select' => 'bca',
            'payment_method' => 'transfer',
            'proof' => $file,
        ]);

        // Harus redirect ke WhatsApp tanpa error 500
        $response->assertStatus(302);
        $this->assertStringContainsString('https://wa.me/', $response->headers->get('Location'));

        // Order tersimpan di database
        $order = Order::where('user_id', $user->id)->latest()->first();
        $this->assertNotNull($order);

        // Isi pesan WhatsApp rapi & lengkap
        $text = rawurldecode(explode('?text=', $response->headers->get('Location'), 2)[1]);
        $this->assertStringContainsString("*PESANAN BARU — {$order->order_no}*", $text);
        $this->assertStringContainsString("• {$rentalItem->name} × 1", $text);
        $this->assertStringContainsString('(1 hari)', $text);
        $this->assertStringContainsString('(ADZRAHEMAT)', $text);
        $this->assertStringContainsString('*Dibayar: Rp', $text);
        $this->assertEquals('menunggu_verifikasi', $order->status);
        $this->assertEquals('rental', $order->type);

        // Keranjang bersih
        $this->assertEmpty(session('cart_rental'));
        $this->assertNull(Cart::where('user_id', $user->id)->first());
    }

    public function test_checkout_process_works_for_sale_only_cart(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $this->actingAs($user);

        $saleItem = Item::where('type', 'sale')->first();

        // 1. Tambah item sale saja
        $this->postJson(route('cart.add'), [
            'type' => 'sale',
            'item_id' => $saleItem->id,
            'qty' => 1,
        ]);

        // 2. Submit checkout
        $file = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

        $response = $this->post(route('checkout.process'), [
            'type' => 'sale',
            'payment_kind' => 'penuh',
            'payment_method_select' => 'qris',
            'payment_method' => 'qris',
            'proof' => $file,
        ]);

        $response->assertStatus(302);
        $this->assertStringContainsString('https://wa.me/', $response->headers->get('Location'));

        $order = Order::where('user_id', $user->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals('sale', $order->type);
    }
}
