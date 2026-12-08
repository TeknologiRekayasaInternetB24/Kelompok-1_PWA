<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Tests\TestCase;

class MixedCartCheckoutTest extends TestCase
{
    public function test_checkout_handles_mixed_rental_and_sale_items_with_promo(): void
    {
        $user = User::factory()->pelanggan()->create();
        $this->actingAs($user);

        $rentalItem = Item::where('type', 'rental')->first();
        $saleItem = Item::where('type', 'sale')->first();

        // 1. Tambah item rental (punya duration)
        $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $rentalItem->id,
            'qty' => 1,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
        ]);

        // 2. Tambah item sale (beli putus, tidak punya duration)
        $this->postJson(route('cart.add'), [
            'type' => 'sale',
            'item_id' => $saleItem->id,
            'qty' => 1,
        ]);

        // 3. Terapkan voucher promo
        $this->postJson(route('cart.promo.apply'), [
            'promo_code' => 'ADZRAHEMAT',
        ]);

        // 4. Akses halaman checkout -> Harus 200 OK tanpa error Undefined array key "duration"
        $response = $this->get(route('checkout'));
        $response->assertStatus(200);
        $response->assertSee('Ringkasan Barang yang Dipesan');
        $response->assertSee('Diskon Kode Promo');
    }
}
