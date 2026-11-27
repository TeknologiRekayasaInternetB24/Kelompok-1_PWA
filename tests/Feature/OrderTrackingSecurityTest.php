<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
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

    private function captcha(): int
    {
        return (int) session('tracking_num1') + (int) session('tracking_num2');
    }

    public function test_tracking_requires_math_captcha_verification(): void
    {
        $order = $this->makeOrder();
        $this->get(route('cek-pesanan'));

        // Jawaban salah → ditolak, dan challenge diganti
        $this->post(route('cek-pesanan.search'), [
            'order_no' => $order->order_no,
            'phone_last_4' => '1234',
            'captcha_answer' => 999,
        ])->assertSessionHas('error');

        // Jawaban benar (challenge baru) → berhasil
        $this->post(route('cek-pesanan.search'), [
            'order_no' => strtolower($order->order_no),
            'phone_last_4' => '1234',
            'captcha_answer' => $this->captcha(),
        ])->assertOk()->assertSee($order->order_no);
    }

    public function test_like_wildcards_cannot_bypass_phone_check(): void
    {
        $order = $this->makeOrder();

        foreach (['%%%%', '____', '%234'] as $payload) {
            $this->get(route('cek-pesanan'));
            $this->post(route('cek-pesanan.search'), [
                'order_no' => $order->order_no,
                'phone_last_4' => $payload,
                'captcha_answer' => $this->captcha(),
            ])->assertSessionHasErrors('phone_last_4');
        }
    }

    public function test_wrong_last_four_digits_is_rejected(): void
    {
        $order = $this->makeOrder();
        $this->get(route('cek-pesanan'));

        $this->post(route('cek-pesanan.search'), [
            'order_no' => $order->order_no,
            'phone_last_4' => '9999',
            'captcha_answer' => $this->captcha(),
        ])->assertSessionHas('error');
    }
}
