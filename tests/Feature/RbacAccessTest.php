<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacAccessTest extends TestCase
{
    public function test_admin_cannot_access_store_settings(): void
    {
        $admin = User::where('email', 'admin@adzracamping.com')->first();
        if (! $admin) {
            $role = Role::firstOrCreate(['name' => 'admin']);
            $admin = User::factory()->create();
            $admin->assignRole($role);
        }

        $this->actingAs($admin);

        $response = $this->get('/admin/manage-settings');
        $response->assertStatus(403);
    }

    /** Admin merangkap kasir: boleh lihat & catat pengeluaran, edit miliknya sendiri, tidak boleh hapus. */
    public function test_admin_as_cashier_can_record_expenses_but_not_delete(): void
    {
        $admin = User::where('email', 'admin@adzracamping.com')->firstOrFail();
        $owner = User::where('email', 'owner@adzracamping.com')->firstOrFail();

        $this->actingAs($admin);
        $this->get('/admin/expenses')->assertOk();
        $this->get('/admin/expenses/create')->assertOk();

        $own = Expense::create(['date' => today(), 'category' => 'Operasional', 'amount' => 25000, 'created_by' => $admin->id]);
        $others = Expense::create(['date' => today(), 'category' => 'Gaji Staf', 'amount' => 900000, 'created_by' => $owner->id]);

        $this->assertTrue($admin->can('update', $own));
        $this->assertFalse($admin->can('update', $others));
        $this->assertFalse($admin->can('delete', $own));
        $this->assertTrue($owner->can('delete', $others));

        $this->get("/admin/expenses/{$others->id}/edit")->assertForbidden();
    }

    public function test_customer_cannot_access_expenses(): void
    {
        $customer = User::factory()->create()->assignRole('pelanggan');

        $this->assertFalse($customer->can('viewAny', Expense::class));
        $this->actingAs($customer)->get('/admin/expenses')->assertForbidden();
    }

    public function test_owner_can_access_store_settings_and_expenses(): void
    {
        $owner = User::where('email', 'owner@adzracamping.com')->first();
        if (! $owner) {
            $role = Role::firstOrCreate(['name' => 'owner']);
            $owner = User::factory()->create();
            $owner->assignRole($role);
        }

        $this->actingAs($owner);

        $this->get('/admin/manage-settings')->assertStatus(200);
        $this->get('/admin/expenses')->assertStatus(200);
    }
}
