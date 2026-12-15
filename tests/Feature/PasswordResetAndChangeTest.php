<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetAndChangeTest extends TestCase
{
    public function test_login_page_shows_forgot_password_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa Sandi?')
            ->assertSee(route('password.forgot'));
    }

    public function test_user_can_reset_password_via_email_otp(): void
    {
        $user = User::factory()->create([
            'email' => 'reset.email@example.com',
            'phone' => '+6281234567890',
            'password' => 'OldPass#1234',
        ])->assignRole('pelanggan');

        $this->post(route('password.forgot.send'), ['email' => $user->email])
            ->assertRedirect(route('password.verify'));

        // Pastikan kode tersimpan di cache, lalu uji kode salah ditolak
        $this->assertTrue(Cache::has("pwd_reset_otp:{$user->id}"));
        $this->post(route('password.verify.post'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        // Setel kode OTP yang diketahui di cache lalu verifikasi
        Cache::put("pwd_reset_otp:{$user->id}", [
            'hash' => Hash::make('654321'),
            'channel' => 'email',
            'attempts' => 0,
        ], now()->addMinutes(10));

        $this->post(route('password.verify.post'), ['code' => '654321'])
            ->assertRedirect(route('password.reset.form'));

        $this->post(route('password.reset.save'), [
            'password' => 'NewPass#1234',
            'password_confirmation' => 'NewPass#1234',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPass#1234', $user->fresh()->password));
    }

    public function test_user_can_fallback_to_whatsapp_otp_and_reset_password(): void
    {
        $user = User::factory()->create([
            'email' => 'reset.wa@example.com',
            'phone' => '+6285712345678',
            'password' => 'OldPass#1234',
        ])->assignRole('pelanggan');

        $this->post(route('password.forgot.send'), ['email' => $user->email])
            ->assertRedirect(route('password.verify'));

        $this->post(route('password.forgot.whatsapp'))
            ->assertRedirect(route('password.verify'));

        $this->get(route('password.verify'))
            ->assertOk()
            ->assertSee('https://wa.me/6285712345678?text=');

        Cache::put("pwd_reset_otp:{$user->id}", [
            'hash' => Hash::make('778899'),
            'channel' => 'whatsapp',
            'attempts' => 0,
        ], now()->addMinutes(10));

        $this->post(route('password.verify.post'), ['code' => '778899'])
            ->assertRedirect(route('password.reset.form'));

        $this->post(route('password.reset.save'), [
            'password' => 'WaNewPass#99',
            'password_confirmation' => 'WaNewPass#99',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('WaNewPass#99', $user->fresh()->password));
    }

    public function test_logged_in_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Current#1234',
        ])->assignRole('pelanggan');

        $this->actingAs($user)
            ->get(route('password.change'))
            ->assertOk()
            ->assertSee('Ganti Password Akun');

        $this->actingAs($user)
            ->post(route('password.change.update'), [
                'current_password' => 'Wrong#1234',
                'password' => 'Updated#5678',
                'password_confirmation' => 'Updated#5678',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->post(route('password.change.update'), [
                'current_password' => 'Current#1234',
                'password' => 'Updated#5678',
                'password_confirmation' => 'Updated#5678',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Updated#5678', $user->fresh()->password));
    }
}
