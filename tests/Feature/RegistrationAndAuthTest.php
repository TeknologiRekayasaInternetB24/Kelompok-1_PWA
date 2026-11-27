<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class RegistrationAndAuthTest extends TestCase
{
    public function test_guest_cannot_access_cart_and_redirects_to_login(): void
    {
        $response = $this->get(route('cart'));
        $response->assertRedirect(route('login'));
    }

    /** Staf yang login setelah dilempar dari /cart tetap masuk ke panel, bukan keranjang. */
    public function test_staff_login_goes_to_panel_even_when_cart_was_intended(): void
    {
        $this->get(route('cart'))->assertRedirect(route('login'));

        $this->post(route('login.post'), [
            'email' => 'admin@adzracamping.com',
            'password' => config('app.seed_password'),
        ])->assertRedirect('/admin');
    }

    public function test_staff_login_keeps_intended_internal_page(): void
    {
        $this->get('/internal/files/proof/999')->assertRedirect(route('login'));

        $this->post(route('login.post'), [
            'email' => 'owner@adzracamping.com',
            'password' => config('app.seed_password'),
        ])->assertRedirect(url('/internal/files/proof/999'));
    }

    public function test_customer_login_still_returns_to_cart(): void
    {
        $customer = User::factory()->create(['password' => 'Rahasia-123!'])->assignRole('pelanggan');

        $this->get(route('cart'))->assertRedirect(route('login'));

        $this->post(route('login.post'), ['email' => $customer->email, 'password' => 'Rahasia-123!'])
            ->assertRedirect(route('cart'));
    }

    public function test_registration_validates_strict_rules(): void
    {
        $randomSuffix = rand(1000, 9999);
        $testEmail = 'bambang.'.$randomSuffix.'@test.com';
        $testPhone = '81234'.$randomSuffix.'01';

        // 1. Gagal jika nama < 3 huruf, no hp < 9 digit, alamat < 10 huruf, password tanpa simbol/huruf besar
        $failResponse = $this->post(route('register.post'), [
            'name' => 'Ab',
            'dial_code' => '+62',
            'phone' => '12345',
            'email' => $testEmail,
            'address' => 'Jl. Pdk',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $failResponse->assertSessionHasErrors(['name', 'phone', 'address', 'password']);

        // 2. Berhasil jika semua aturan ketat terpenuhi
        $successResponse = $this->post(route('register.post'), [
            'name' => 'Bambang Sudirman',
            'dial_code' => '+62',
            'phone' => $testPhone,
            'email' => $testEmail,
            'address' => 'Jl. Pandanarum No. 45 Pacet Mojokerto',
            'password' => 'Rahasia!2026',
            'password_confirmation' => 'Rahasia!2026',
        ]);

        // Verifikasi TIDAK login otomatis, melainkan redirect ke halaman login dengan pesan sukses
        $successResponse->assertRedirect(route('login'));
        $successResponse->assertSessionHas('success');
        $this->assertGuest();

        // Akun tersimpan dengan nomor telepon berawalan +62
        $createdUser = User::where('email', $testEmail)->first();
        $this->assertNotNull($createdUser);
        $this->assertEquals('+62'.$testPhone, $createdUser->phone);
    }
}
