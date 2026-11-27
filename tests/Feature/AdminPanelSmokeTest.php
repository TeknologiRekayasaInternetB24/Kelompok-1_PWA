<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Halaman panel admin utama dapat dirender (dengan data pesanan) oleh owner. */
class AdminPanelSmokeTest extends TestCase
{
    public function test_owner_can_open_main_admin_pages(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create()->assignRole('pelanggan');
        $item = Item::where('type', 'rental')->first();

        $this->actingAs($customer)->postJson(route('cart.add'), [
            'type' => 'rental', 'item_id' => $item->id, 'qty' => 1,
            'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(2)->toDateString(),
        ]);
        $this->post(route('checkout.process'), [
            'type' => 'rental', 'payment_kind' => 'penuh', 'payment_method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ]);
        $order = Order::firstOrFail();

        $owner = User::where('email', 'owner@adzracamping.com')->firstOrFail();
        $this->actingAs($owner);

        foreach (['/admin', '/admin/orders', '/admin/orders/create', "/admin/orders/{$order->id}/edit", '/admin/promo-codes', '/admin/promo-codes/create', '/admin/users'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
