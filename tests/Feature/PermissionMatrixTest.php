<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\ItemResource\Pages\ListItems;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

/** Akses diatur lewat izin spatie (migrasi create_role_permissions), bukan nama peran di kode. */
class PermissionMatrixTest extends TestCase
{
    private function owner(): User
    {
        return User::where('email', 'owner@adzracamping.com')->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@adzracamping.com')->firstOrFail();
    }

    public function test_admin_requests_item_delete_and_owner_approves_or_rejects(): void
    {
        $item = Item::firstOrFail();

        $this->assertFalse($this->admin()->can('delete', $item));
        $this->assertTrue($this->owner()->can('delete', $item));

        $this->actingAs($this->admin());
        Livewire::test(ListItems::class)
            ->assertTableActionHidden('delete', $item)
            ->callTableAction('request_delete', $item);

        $item->refresh();
        $this->assertSame($this->admin()->id, $item->delete_requested_by);
        $this->assertNotNull($item->delete_requested_at);
        $this->assertFalse($this->admin()->can('requestDelete', $item), 'tidak bisa diajukan dua kali');

        // Owner menolak: pengajuan hilang, barang tetap ada
        $this->actingAs($this->owner());
        Livewire::test(ListItems::class)
            ->assertTableActionHidden('request_delete', $item)
            ->callTableAction('reject_delete', $item);
        $this->assertNull($item->refresh()->delete_requested_at);

        // Diajukan lagi, lalu owner menyetujui: barang terhapus (soft delete)
        $item->forceFill(['delete_requested_by' => $this->admin()->id, 'delete_requested_at' => now()])->save();
        Livewire::test(ListItems::class)->callTableAction('delete', $item);
        $this->assertSoftDeleted($item);
    }

    public function test_admin_cannot_delete_order_even_by_calling_the_action(): void
    {
        $order = Order::create([
            'type' => 'rental', 'source' => 'online', 'user_id' => User::role('pelanggan')->firstOrFail()->id,
            'status' => OrderStatus::MenungguVerifikasi->value,
            'start_date' => today(), 'end_date' => today()->addDay(),
            'subtotal' => 10000, 'dp_amount' => 0, 'discount_amount' => 0, 'total' => 10000,
        ]);

        $this->assertTrue($this->admin()->can('view', $order));
        $this->assertFalse($this->admin()->can('delete', $order));
        $this->assertTrue($this->owner()->can('delete', $order));

        $this->actingAs($this->admin());
        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionHidden('delete');
        $this->assertModelExists($order);
    }

    public function test_staff_accounts_cannot_shop(): void
    {
        foreach ([$this->owner(), $this->admin()] as $staff) {
            $this->actingAs($staff);
            $this->get('/cart')->assertForbidden();
            $this->get('/checkout')->assertForbidden();
            $this->get('/akun')->assertForbidden();
            $this->postJson('/cart/add', ['type' => 'sale', 'item_id' => Item::firstOrFail()->id, 'qty' => 1])->assertForbidden();
            $this->get('/')->assertOk()->assertDontSee('id="navbar-cart-btn"', false);
        }

        $customer = User::role('pelanggan')->firstOrFail();
        $this->actingAs($customer)->get('/cart')->assertOk();
        $this->get('/')->assertSee('id="navbar-cart-btn"', false);
    }

    public function test_role_names_are_not_hardcoded_in_access_checks(): void
    {
        $hits = [];
        foreach (['app', 'resources/views', 'routes'] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir)));
            foreach ($files as $file) {
                if ($file->isFile() && preg_match('/hasRole|hasAnyRole|role:/', file_get_contents($file->getPathname()))) {
                    $hits[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $hits, 'Pakai can(\'izin\'), atur pembagiannya di migrasi create_role_permissions');
    }
}
