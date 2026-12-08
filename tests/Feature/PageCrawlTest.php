<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Support\NotaLink;
use Tests\TestCase;

/**
 * Buka setiap halaman per peran dan pastikan tidak ada error server (5xx).
 * Menangkap halaman yang rusak setelah perubahan tampilan atau relasi data.
 */
class PageCrawlTest extends TestCase
{
    private function customer(): User
    {
        return User::where('email', 'pelanggan@gmail.com')->firstOrFail();
    }

    private function order(): Order
    {
        $item = Item::where('type', 'rental')->firstOrFail();
        $order = Order::create([
            'order_no' => 'ADZ-RT-CRAWL001',
            'type' => 'rental',
            'source' => 'online',
            'status' => 'menunggu_verifikasi',
            'user_id' => $this->customer()->id,
            'start_date' => today()->addDay(),
            'end_date' => today()->addDays(2),
            'total' => 100000,
        ]);
        $order->orderItems()->create(['item_id' => $item->id, 'item_name' => $item->name, 'qty' => 1, 'unit_price' => 50000]);

        return $order;
    }

    /** @param  list<string>  $urls */
    private function assertPagesWork(array $urls): void
    {
        foreach ($urls as $url) {
            $status = $this->get($url)->status();
            $this->assertLessThan(500, $status, "Halaman {$url} error {$status}");
            $this->assertNotEquals(404, $status, "Halaman {$url} tidak ditemukan");
        }
    }

    public function test_public_pages_work_for_guests(): void
    {
        $item = Item::firstOrFail();
        $bundle = Bundle::first();
        $order = $this->order();

        $this->assertPagesWork(array_filter([
            '/',
            '/katalog',
            '/katalog?type=rental',
            '/katalog?type=sale',
            '/katalog?category='.Category::firstOrFail()->id,
            '/katalog?search=tenda',
            '/katalog/item/'.$item->slug,
            '/paket',
            $bundle ? '/paket/'.$bundle->slug : null,
            '/cek-pesanan',
            '/cart',
            '/login',
            '/register',
            NotaLink::url($order),
        ]));

        // Halaman yang butuh login mengarah ke /login, bukan error
        foreach (['/checkout', '/akun', '/pesanan-saya', '/admin'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_customer_pages_work(): void
    {
        $order = $this->order();
        $this->actingAs($this->customer());

        $this->assertPagesWork([
            '/',
            '/cart',
            '/akun',
            '/akun?tab=riwayat',
            '/panduan',
            '/pesanan/'.$order->order_no,
            '/pesanan/'.$order->order_no.'/nota',
        ]);

        $this->get('/admin')->assertForbidden();
    }

    /** @return list<string> */
    private function adminUrls(Order $order): array
    {
        return [
            '/admin',
            '/admin/orders',
            '/admin/orders?tab=online',
            '/admin/orders?tab=walkin',
            '/admin/orders/create',
            '/admin/orders/'.$order->id.'/edit',
            '/admin/items',
            '/admin/items/create',
            '/admin/items/'.Item::firstOrFail()->id.'/edit',
            '/admin/categories',
            '/admin/bundles',
            '/admin/expenses',
            '/admin/expenses/create',
            '/admin/promotions',
            '/admin/promo-codes',
        ];
    }

    public function test_admin_pages_work(): void
    {
        $order = $this->order();
        $this->actingAs(User::where('email', 'admin@adzracamping.com')->firstOrFail());

        $this->assertPagesWork($this->adminUrls($order));
    }

    public function test_owner_pages_work(): void
    {
        $order = $this->order();
        $this->actingAs(User::where('email', 'owner@adzracamping.com')->firstOrFail());

        $this->assertPagesWork([
            ...$this->adminUrls($order),
            '/admin/users',
            '/admin/users/create',
            '/admin/manage-settings',
            '/admin/categories/create',
            '/admin/bundles/create',
            '/admin/promotions/create',
            '/admin/promo-codes/create',
        ]);
    }
}
