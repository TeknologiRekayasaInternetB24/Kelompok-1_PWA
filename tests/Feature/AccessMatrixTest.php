<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\BundleResource\Pages\ListBundles;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Filament\Resources\ItemResource\Pages\ListItems;
use App\Filament\Resources\PromotionResource\Pages\ListPromotions;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Peta akses lengkap: setiap halaman x setiap jenis pengguna.
 * L = diarahkan ke login, F = 403, N = 404 (hanya staf, ID tidak ada), O = boleh dibuka.
 * Admin nonaktif dikeluarkan (L) sebelum izin dan data dicek; panel menolaknya lewat canAccessPanel (F).
 */
class AccessMatrixTest extends TestCase
{
    private const ACTORS = ['tamu', 'pelanggan', 'admin', 'owner', 'admin_nonaktif'];

    private function actor(string $name): ?User
    {
        return match ($name) {
            'tamu' => null,
            'pelanggan' => User::where('email', 'pelanggan@gmail.com')->firstOrFail(),
            'admin' => User::where('email', 'admin@adzracamping.com')->firstOrFail(),
            'owner' => User::where('email', 'owner@adzracamping.com')->firstOrFail(),
            'admin_nonaktif' => tap(User::factory()->create(['is_active' => false]))->assignRole('admin'),
        };
    }

    private function fixtures(): array
    {
        $owner = $this->actor('owner');
        $pelanggan = $this->actor('pelanggan');
        $other = User::factory()->pelanggan()->create();

        $order = fn (User $u, string $no) => Order::create([
            'order_no' => $no, 'type' => 'rental', 'source' => 'online', 'user_id' => $u->id,
            'status' => OrderStatus::MenungguVerifikasi->value,
            'start_date' => today()->addDay(), 'end_date' => today()->addDays(2),
            'subtotal' => 1, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 1,
        ]);

        return [
            'own' => $order($pelanggan, 'ADZ-RT-OWN0001'),
            'other' => $order($other, 'ADZ-RT-OTH0001'),
            'item' => Item::firstOrFail(),
            'bundle' => Bundle::firstOrFail(),
            'category' => Category::firstOrFail(),
            'promotion' => Promotion::first() ?? Promotion::create(['title' => 'Uji', 'is_active' => false]),
            'promo' => PromoCode::first() ?? PromoCode::create(['code' => 'UJI10', 'type' => 'percent', 'value' => 10, 'is_active' => false]),
            'expense' => Expense::create(['date' => today(), 'category' => 'Operasional', 'amount' => 1000, 'created_by' => $owner->id]),
            'user' => $other,
        ];
    }

    /** [url, tamu, pelanggan, admin, owner, admin_nonaktif] */
    private function matrix(array $f): array
    {
        $staff = ['L', 'F', 'O', 'O', 'F'];
        $ownerOnly = ['L', 'F', 'F', 'O', 'F'];
        $public = ['O', 'O', 'O', 'O', 'O'];
        $shop = ['L', 'O', 'F', 'F', 'L'];

        $rows = [
            // Situs publik
            '/' => $public, '/katalog' => $public, '/paket' => $public, '/panduan' => $public, '/cek-pesanan' => $public,
            '/katalog/item/'.$f['item']->slug => $public, '/paket/'.$f['bundle']->slug => $public,
            // Belanja: hanya pelanggan
            '/cart' => $shop, '/akun' => $shop,
            // Pesanan pelanggan: miliknya sendiri saja; staf boleh semua
            '/pesanan/'.$f['own']->order_no => ['L', 'O', 'O', 'O', 'L'],
            '/pesanan/'.$f['other']->order_no => ['L', 'F', 'O', 'O', 'L'],
            '/pesanan/'.$f['other']->order_no.'/nota' => ['L', 'F', 'O', 'O', 'L'],
            // File privat: tebak ID pun harus 403, bukan 404
            '/internal/files/proof/999999' => ['L', 'F', 'N', 'N', 'L'],
            '/internal/files/ktp/999999' => ['L', 'F', 'N', 'N', 'L'],
            // Panel
            '/admin' => $staff,
            '/admin/orders' => $staff, '/admin/orders/create' => $staff, "/admin/orders/{$f['own']->id}/edit" => $staff,
            '/admin/items' => $staff, '/admin/items/create' => $staff, "/admin/items/{$f['item']->id}/edit" => $staff,
            '/admin/bundles' => $staff, '/admin/bundles/create' => $staff, "/admin/bundles/{$f['bundle']->id}/edit" => $staff,
            '/admin/categories' => $staff, '/admin/categories/create' => $staff, "/admin/categories/{$f['category']->id}/edit" => $staff,
            '/admin/promotions' => $staff, '/admin/promotions/create' => $staff, "/admin/promotions/{$f['promotion']->id}/edit" => $staff,
            '/admin/expenses' => $staff, '/admin/expenses/create' => $staff,
            "/admin/expenses/{$f['expense']->id}/edit" => $ownerOnly, // milik owner: admin hanya boleh ubah miliknya
            '/admin/promo-codes' => $ownerOnly, '/admin/promo-codes/create' => $ownerOnly, "/admin/promo-codes/{$f['promo']->id}/edit" => $ownerOnly,
            '/admin/users' => $ownerOnly, '/admin/users/create' => $ownerOnly, "/admin/users/{$f['user']->id}/edit" => $ownerOnly,
            '/admin/manage-settings' => $ownerOnly,
        ];

        return $rows;
    }

    public function test_every_page_for_every_actor(): void
    {
        $f = $this->fixtures();
        $failures = [];

        foreach (self::ACTORS as $i => $name) {
            $user = $this->actor($name);
            foreach ($this->matrix($f) as $url => $expected) {
                $this->app['auth']->forgetGuards();
                $this->flushSession();
                $response = $user ? $this->actingAs($user)->get($url) : $this->get($url);
                $status = $response->getStatusCode();
                $location = (string) $response->headers->get('Location');

                $got = match (true) {
                    $status === 200 => 'O',
                    $status === 403 => 'F',
                    $status === 404 => 'N',
                    in_array($status, [301, 302], true) && str_contains($location, '/login') => 'L',
                    default => "{$status} {$location}",
                };

                $want = $name === 'admin_nonaktif' ? (str_starts_with($url, '/admin') ? 'F' : 'L') : $expected[$i];
                if ($got !== $want) {
                    $failures[] = "{$name} {$url}: harus {$want}, dapat {$got}";
                }
            }
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_admin_dashboard_does_not_leak_owner_reports(): void
    {
        $this->actingAs($this->actor('admin'));
        $html = $this->get('/admin')->assertOk()->getContent();

        foreach (['FinanceOverviewWidget', 'OrdersRevenueChartWidget', 'VisitorOriginWidget', 'VisitorTrafficChartWidget'] as $widget) {
            $this->assertStringNotContainsString($widget, $html, "{$widget} tampil untuk admin");
        }
        // Menu owner tidak terlihat
        foreach (['/admin/users', '/admin/promo-codes', '/admin/manage-settings'] as $url) {
            $this->assertStringNotContainsString('href="'.url($url).'"', $html, "{$url} tampil di menu admin");
        }
    }

    public function test_inventory_delete_needs_owner_approval_on_every_resource(): void
    {
        $f = $this->fixtures();
        $emptyCategory = Category::create(['name' => 'Kosong Uji', 'type' => 'rental']);
        $bundleDel = Bundle::create(['name' => 'Paket Uji Hapus', 'price' => 1000, 'is_active' => false]);

        $cases = [
            [ListItems::class, $f['item']],
            [ListBundles::class, $bundleDel],
            [ListCategories::class, $emptyCategory],
            [ListPromotions::class, $f['promotion']],
        ];

        foreach ($cases as [$page, $record]) {
            $this->actingAs($this->actor('admin'));
            Livewire::test($page)
                ->assertTableActionHidden('delete', $record)
                ->assertTableActionHidden('reject_delete', $record)
                ->callTableAction('request_delete', $record);
            $this->assertNotNull($record->refresh()->delete_requested_at, $page);

            $this->actingAs($this->actor('owner'));
            Livewire::test($page)
                ->assertTableActionHidden('request_delete', $record)
                ->callTableAction('delete', $record);
            $this->assertNull($record::query()->find($record->getKey()), $page.' tidak terhapus');
        }
    }

    public function test_category_with_items_cannot_be_deleted_by_anyone(): void
    {
        $category = Item::firstOrFail()->category;

        foreach (['admin', 'owner'] as $name) {
            $user = $this->actor($name);
            $this->assertFalse($user->can('delete', $category), "{$name} bisa hapus kategori berisi barang");
            $this->assertFalse($user->can('requestDelete', $category), "{$name} bisa ajukan hapus kategori berisi barang");
        }

        $this->actingAs($this->actor('owner'));
        Livewire::test(ListCategories::class)->assertTableActionHidden('delete', $category);
        $this->assertModelExists($category);
    }

    public function test_signed_links_reject_tampering(): void
    {
        $f = $this->fixtures();
        $nota = URL::temporarySignedRoute('nota.link', now()->addDay(), ['order' => $f['own']->order_no]);

        $this->get($nota)->assertOk();
        $this->get(str_replace($f['own']->order_no, $f['other']->order_no, $nota))->assertForbidden();
        $this->get(route('nota.link', ['order' => $f['own']->order_no]))->assertForbidden();
        $this->get(route('ktp.link', ['order' => $f['own']->order_no]))->assertForbidden();
    }

    /** Ekspor/impor Filament tidak dipakai; rutenya dulu error 500 (tabel tidak ada) untuk siapa pun yang login. */
    public function test_unused_filament_export_routes_do_not_leak(): void
    {
        foreach (['/filament/exports/1/download', '/filament/imports/1/failed-rows/download'] as $url) {
            $this->get($url)->assertNotFound();
            foreach (['pelanggan', 'admin', 'owner'] as $name) {
                $this->actingAs($this->actor($name))->get($url)->assertNotFound();
            }
            $this->app['auth']->forgetGuards();
        }
    }
}
