<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

/**
 * Kirim input jahat ke setiap isian situs. Syarat lulus:
 * - tidak ada error server (5xx);
 * - payload XSS tidak pernah tampil mentah di halaman;
 * - payload SQL injection tidak membocorkan data (jumlah baris tidak berubah, login gagal).
 */
class InputFuzzTest extends TestCase
{
    private const XSS = '<script>alert(1)</script>';

    /** @return list<mixed> */
    private function payloads(): array
    {
        return [
            "' OR '1'='1",
            "1; DROP TABLE users;--",
            "\" OR 1=1 --",
            "%' OR 1=1 --",
            self::XSS,
            '"><img src=x onerror=alert(1)>',
            ['x'],
            ['a' => ['b' => 'c']],
            str_repeat('A', 5000),
            "\0",
            '../../.env',
            '-1',
            '99999999999999999999',
        ];
    }

    private function assertSafe($response, string $label): void
    {
        $this->assertLessThan(500, $response->status(), "{$label} → error {$response->status()}: ".($response->exception?->getMessage() ?? ""));
        $this->assertStringNotContainsString(self::XSS, (string) $response->getContent(), "{$label} → XSS tampil mentah");
        $this->assertStringNotContainsString('onerror=alert(1)>', (string) $response->getContent(), "{$label} → XSS atribut tampil mentah");
    }

    public function test_public_get_filters_survive_malicious_input(): void
    {
        $slug = Item::firstOrFail()->slug;
        $routes = [
            '/katalog' => ['q', 'type', 'types', 'category', 'categories', 'start_date', 'end_date', 'page', 'urut', 'tersedia'],
            '/katalog/item/'.$slug => ['start_date', 'end_date'],
            '/paket' => ['start_date', 'end_date'],
            '/cek-pesanan' => ['order_no'],
            '/' => ['q'],
        ];

        foreach ($routes as $url => $fields) {
            foreach ($fields as $field) {
                foreach ($this->payloads() as $i => $payload) {
                    $this->assertSafe($this->get($url.'?'.http_build_query([$field => $payload])), "GET {$url} {$field}#{$i}");
                }
            }
        }
    }

    public function test_rate_limiter_key_survives_array_input(): void
    {
        $this->post('/cek-pesanan', ['order_no' => ['x'], 'phone_last_4' => '1234'])->assertStatus(302);
    }

    public function test_guest_forms_survive_malicious_input(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $forms = [
            '/login' => ['email' => 'a@b.c', 'password' => 'x'],
            '/register' => ['name' => 'Budi', 'dial_code' => '+62', 'phone' => '81234567', 'email' => 'b@c.d', 'address' => 'Jalan panjang sekali', 'password' => 'Aa1!aaaa', 'password_confirmation' => 'Aa1!aaaa'],
            '/cek-pesanan' => ['order_no' => 'ADZ-RT-X', 'phone_last_4' => '1234', 'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp)],
        ];

        foreach ($forms as $url => $valid) {
            foreach (array_keys($valid) as $field) {
                foreach ($this->payloads() as $i => $payload) {
                    $this->assertSafe($this->post($url, [$field => $payload] + $valid), "POST {$url} {$field}#{$i}");
                    auth()->logout();
                }
            }
        }

        $this->assertSame(1, User::where('email', 'b@c.d')->count() <= 1 ? 1 : 0, 'register ganda');
    }

    public function test_sql_injection_cannot_log_in_or_leak_rows(): void
    {
        $users = User::count();

        foreach (["' OR '1'='1", "owner@adzracamping.com'--", "\" OR \"\"=\""] as $payload) {
            $this->post('/login', ['email' => $payload, 'password' => $payload]);
            $this->assertGuest();
        }

        // Satu kata tanpa spasi: kalau bocor jadi SQL, semua barang tampil; kalau aman, tidak ada yang cocok.
        $name = Item::where('is_active', true)->firstOrFail()->name;
        $this->get('/katalog?'.http_build_query(['q' => "zzqx'OR'1'='1"]))->assertOk()->assertDontSee($name);
        $this->get('/katalog?'.http_build_query(['q' => 'zzqx%']))->assertOk()->assertDontSee($name);
        $this->assertSame($users, User::count());
    }

    public function test_customer_forms_survive_malicious_input(): void
    {
        $customer = User::where('email', 'pelanggan@gmail.com')->firstOrFail();
        $item = Item::where('type', 'rental')->firstOrFail();
        $this->actingAs($customer);
        $this->withoutMiddleware(ThrottleRequests::class);

        $forms = [
            '/cart/add' => ['type' => 'rental', 'qty' => 1, 'item_id' => $item->id, 'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(2)->toDateString()],
            '/cart/remove' => ['type' => 'rental', 'key' => 'x'],
            '/cart/promo/apply' => ['promo_code' => 'HEMAT'],
            '/checkout/process' => ['type' => 'rental', 'payment_kind' => 'penuh', 'payment_method' => 'transfer'],
        ];

        foreach ($forms as $url => $valid) {
            foreach (array_keys($valid) as $field) {
                foreach ($this->payloads() as $i => $payload) {
                    $this->assertSafe($this->post($url, [$field => $payload] + $valid), "POST {$url} {$field}#{$i}");
                }
            }
        }

        foreach ($this->payloads() as $i => $payload) {
            $this->assertSafe($this->get('/checkout?'.http_build_query(['type' => $payload])), "GET /checkout type#{$i}");
            $this->assertSafe($this->get('/akun?'.http_build_query(['riwayat' => $payload, 'tab' => $payload])), "GET /akun page#{$i}");
        }
    }

    public function test_upload_rejects_disguised_files(): void
    {
        $customer = User::where('email', 'pelanggan@gmail.com')->firstOrFail();
        $this->actingAs($customer);

        // File sungguhan (bukan fake): jenis file ditentukan dari isinya, sama seperti di server.
        $files = [
            'bukti.php' => '<?php echo 1; ?>',
            'bukti.jpg' => '<?php echo 1; ?>',
            'bukti.png' => '<html><script>alert(1)</script></html>',
            'bukti.svg' => '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>',
        ];

        foreach ($files as $name => $content) {
            $dir = storage_path('framework'.DIRECTORY_SEPARATOR.'testing');
            @mkdir($dir, 0755, true);
            $path = $dir.DIRECTORY_SEPARATOR.'fuzz_'.$name;
            file_put_contents($path, $content);
            $file = new UploadedFile($path, $name, null, null, true);

            $this->post('/checkout/process', ['type' => 'sale', 'payment_method' => 'transfer', 'proof' => $file])
                ->assertSessionHasErrors('proof');
            @unlink($path);
        }
    }

    public function test_customer_cannot_open_another_customers_order(): void
    {
        $other = User::factory()->pelanggan()->create();
        $order = Order::create([
            'order_no' => 'ADZ-RT-OTHER001', 'type' => 'rental', 'source' => 'online', 'user_id' => $other->id,
            'start_date' => today()->addDay(), 'end_date' => today()->addDays(2), 'total' => 1,
        ]);

        $this->actingAs(User::where('email', 'pelanggan@gmail.com')->firstOrFail());

        $this->get('/pesanan/'.$order->order_no)->assertForbidden();
        $this->get('/pesanan/'.$order->order_no.'/nota')->assertForbidden();
        $this->post('/pesanan/'.$order->order_no.'/upload-ktp', ['ktp' => UploadedFile::fake()->image('k.jpg')])->assertForbidden();
        // Pelanggan tidak boleh tahu apakah file ada: 403 baik ID ada maupun tidak.
        $payment = $order->payments()->create(['kind' => 'penuh', 'method' => 'transfer', 'amount' => 1, 'status' => 'menunggu_verifikasi']);
        $this->get('/internal/files/proof/'.$payment->id)->assertForbidden();
        $this->get('/internal/files/proof/999999')->assertForbidden();
        $this->get('/internal/files/ktp/999999')->assertForbidden();
    }
}
