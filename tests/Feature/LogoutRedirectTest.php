<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LogoutRedirectTest extends TestCase
{
    public function test_site_logout_goes_to_login_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_panel_logout_goes_to_login_page(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(Role::firstOrCreate(['name' => 'owner']));

        $this->actingAs($owner)
            ->post(route('filament.admin.auth.logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_has_no_separate_login_page(): void
    {
        $this->get('/admin/login')->assertNotFound();
        $this->get('/admin')->assertRedirect(route('login'));
    }
}
