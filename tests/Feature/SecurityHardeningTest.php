<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Rules\SafeLink;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** Hasil audit keamanan 27 Nov 2026 (OWASP A01, A03). */
class SecurityHardeningTest extends TestCase
{
    /** A01: admin yang dinonaktifkan kehilangan sesi, tidak bisa membuka bukti bayar/KTP. */
    public function test_deactivated_admin_is_logged_out_before_reaching_private_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/payments/bukti.jpg', 'x');

        $admin = User::where('email', 'admin@adzracamping.com')->firstOrFail();
        $customer = User::factory()->create()->assignRole('pelanggan');
        $order = Order::create([
            'type' => 'sale', 'source' => 'web', 'user_id' => $customer->id, 'status' => 'menunggu_verifikasi',
            'subtotal' => 10000, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 10000,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id, 'kind' => 'penuh', 'method' => 'transfer',
            'amount' => 10000, 'proof_path' => 'private/payments/bukti.jpg', 'status' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($admin)->get(route('admin.view-proof', $payment))->assertOk();

        $admin->update(['is_active' => false]);

        $this->actingAs($admin->fresh())
            ->get(route('admin.view-proof', $payment))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** A03: link tombol dari panel hanya path internal atau https. */
    public function test_safe_link_rejects_script_and_foreign_host_tricks(): void
    {
        $passes = fn (string $link) => Validator::make(['url' => $link], ['url' => [new SafeLink]])->passes();

        foreach (['/paket', '/katalog?type=rental', 'https://wa.me/6281234567890'] as $ok) {
            $this->assertTrue($passes($ok), $ok);
        }

        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', ' javascript:alert(1)', 'data:text/html,x', '//evil.com', '/\\evil.com', "/\t/evil.com", 'http://example.com'] as $bad) {
            $this->assertFalse($passes($bad), $bad);
        }
    }
}
