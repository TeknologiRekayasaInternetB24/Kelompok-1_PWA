<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Tests\TestCase;

class AuthRequirementForRentalTest extends TestCase
{
    public function test_guest_pressing_rent_or_buy_gets_unauthorized(): void
    {
        $rentalItem = Item::where('type', 'rental')->first();

        // 1. Guest request add to cart via JSON -> Mendapat 401 Unauthorized
        $response = $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $rentalItem->id,
            'qty' => 1,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+1 day')),
        ]);

        $response->assertStatus(401);

        // 2. Guest submit form biasa -> Redirect ke login
        $normalResponse = $this->post(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $rentalItem->id,
            'qty' => 1,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+1 day')),
        ]);

        $normalResponse->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_add_to_cart_successfully(): void
    {
        $user = User::factory()->pelanggan()->create();
        $this->actingAs($user);

        $rentalItem = Item::where('type', 'rental')->first();

        $response = $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $rentalItem->id,
            'qty' => 1,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+1 day')),
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }
}
