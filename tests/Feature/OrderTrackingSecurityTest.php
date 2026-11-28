<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class OrderTrackingSecurityTest extends TestCase
{
    private function makeOrder(): Order
    {
        $user = User::factory()->create(['phone' => '+6281234561234']);

        return Order::create([
            'order_no' => 'ADZ-RT-TEST1234',
            'type' => 'rental',
            'source' => 'online',
            'user_id' => $user->id,
            'start_date' => today(),
            'end_date' => today()->addDay(),
            'total' => 100000,
        ]);
    }

    /** Token form yang dibuka beberapa detik lalu, seperti manusia mengisi form. */
    private function token(int $secondsAgo = 10): string
    {
        return Crypt::encryptString((string) now()->subSeconds($secondsAgo)->timestamp);
    }

    public function test_page_has_no_visible_captcha(): void
    {
        $this->get(route('cek-pesanan'))
            ->assertOk()
            ->assertSee('name="form_token"', false)
            ->assertDontSee('Verifikasi Keamanan');
    }

    public function test_human_submission_finds_order(): void
    {
        $order = $this->makeOrder();

        $this->post(route('cek-pesanan.search'), [
            'order_no' => strtolower($order->order_no),
            'phone_last_4' => '1234',
            'form_token' => $this->token(),
        ])->assertOk()->assertSee($order->order_no);
    }

    public function test_bots_are_rejected_before_lookup(): void
    {
        $order = $this->makeOrder();
        $valid = ['order_no' => $order->order_no, 'phone_last_4' => '1234'];

        // Field jebakan terisi
        $this->post(route('cek-pesanan.search'), $valid + ['form_token' => $this->token(), 'website' => 'http://spam.test'])
            ->assertSessionHas('error');
        // Dikirim terlalu cepat setelah form dibuka
        $this->post(route('cek-pesanan.search'), $valid + ['form_token' => $this->token(0)])
            ->assertSessionHas('error');
        // Token palsu atau tidak ada
        $this->post(route('cek-pesanan.search'), $valid + ['form_token' => 'palsu'])
            ->assertSessionHas('error');
        $this->post(route('cek-pesanan.search'), $valid)
            ->assertSessionHasErrors('form_token');
    }

    public function test_like_wildcards_cannot_bypass_phone_check(): void
    {
        $order = $this->makeOrder();

        foreach (['%%%%', '____', '%234'] as $payload) {
            $this->post(route('cek-pesanan.search'), [
                'order_no' => $order->order_no,
                'phone_last_4' => $payload,
                'form_token' => $this->token(),
            ])->assertSessionHasErrors('phone_last_4');
        }
    }

    public function test_wrong_last_four_digits_is_rejected(): void
    {
        $order = $this->makeOrder();

        $this->post(route('cek-pesanan.search'), [
            'order_no' => $order->order_no,
            'phone_last_4' => '9999',
            'form_token' => $this->token(),
        ])->assertSessionHas('error');
    }
}
