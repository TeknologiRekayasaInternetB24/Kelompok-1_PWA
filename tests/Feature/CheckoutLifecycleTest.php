<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Item;
use App\Models\User;
use Tests\TestCase;

class CheckoutLifecycleTest extends TestCase
{
    public function test_cart_remains_intact_if_user_leaves_checkout_without_paying(): void
    {
        $user = User::factory()->pelanggan()->create();
        $this->actingAs($user);

        $saleItem = Item::where('type', 'sale')->first();

        // User masukkan barang ke keranjang
        $this->post(route('cart.add'), [
            'type' => 'sale',
            'item_id' => $saleItem->id,
            'qty' => 1,
        ]);

        // User buka halaman checkout
        $checkoutResponse = $this->get(route('checkout'));
        $checkoutResponse->assertStatus(200);

        // Simulasi user keluar halaman (misal buka beranda atau katalog)
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);

        // Cek keranjang: keranjang TIDAK BOLEH kosong, harus tetap utuh
        $cartResponse = $this->get(route('cart'));
        $cartResponse->assertStatus(200);
        $this->assertNotEmpty(session('cart_sale'));
    }

    public function test_cart_persists_across_logout_and_login(): void
    {
        $user = User::factory()->pelanggan()->create([
            'password' => bcrypt('secret123'),
        ]);
        $this->actingAs($user);

        $saleItem = Item::where('type', 'sale')->where('stock_total', '>=', 2)->first() ?? Item::where('type', 'sale')->first();
        if ($saleItem->stock_total < 2) {
            $saleItem->update(['stock_total' => 10]);
        }

        // Tambah item ke keranjang
        $this->post(route('cart.add'), [
            'type' => 'sale',
            'item_id' => $saleItem->id,
            'qty' => 2,
        ]);

        // User logout
        $this->post(route('logout'));

        // Keranjang tersimpan di database untuk user tersebut
        $savedCart = Cart::where('user_id', $user->id)->first();
        $this->assertNotNull($savedCart);
        $this->assertNotEmpty($savedCart->sale_items);

        // User login kembali
        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        // Keranjang pulih kembali
        $cartResponse = $this->get(route('cart'));
        $cartResponse->assertStatus(200);
        $this->assertNotEmpty(session('cart_sale'));
    }
}
