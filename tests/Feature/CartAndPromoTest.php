<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\PromoCode;
use App\Models\User;
use Tests\TestCase;

class CartAndPromoTest extends TestCase
{
    private function addRental(int $qty = 2): Item
    {
        $item = Item::where('type', 'rental')->first();
        $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $item->id,
            'qty' => $qty,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
        ])->assertOk();

        return $item;
    }

    public function test_can_apply_and_remove_promo_code(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create());
        $item = $this->addRental(2);
        $subtotal = (int) $item->price * 2;

        $this->postJson(route('cart.promo.apply'), ['promo_code' => 'adzrahemat'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'discount_amount' => min(15000, $subtotal),
                'final_total' => max(0, $subtotal - 15000),
            ]);

        $this->assertSame('ADZRAHEMAT', session('applied_promo.code'));

        $this->postJson(route('cart.promo.remove'))
            ->assertOk()
            ->assertJson(['success' => true, 'final_total' => $subtotal]);

        $this->assertNull(session('applied_promo'));
    }

    public function test_unknown_promo_code_is_rejected(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create());
        $this->addRental();

        $this->postJson(route('cart.promo.apply'), ['promo_code' => 'PROMODISKON'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertNull(session('applied_promo'));
    }

    public function test_promo_html_payload_is_rejected_by_validation(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create());
        $this->addRental();

        $this->postJson(route('cart.promo.apply'), ['promo_code' => '<img src=x onerror=alert(1)>'])
            ->assertStatus(422);
    }

    public function test_expired_or_exhausted_promo_is_rejected(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create());
        $this->addRental();

        PromoCode::create(['code' => 'LAMA', 'type' => 'fixed', 'value' => 5000, 'ends_at' => now()->subDay()]);
        $habis = PromoCode::create(['code' => 'HABIS', 'type' => 'fixed', 'value' => 5000, 'usage_limit' => 1]);
        $habis->forceFill(['used_count' => 1])->save();

        $this->postJson(route('cart.promo.apply'), ['promo_code' => 'LAMA'])->assertStatus(422);
        $this->postJson(route('cart.promo.apply'), ['promo_code' => 'HABIS'])->assertStatus(422);
    }
}
