<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use App\Models\User;
use App\Support\HeroDefaults;
use Livewire\Livewire;
use Tests\TestCase;

class FrontendLayoutTest extends TestCase
{
    public function test_footer_shows_social_media_instead_of_security_list(): void
    {
        Setting::set('social_instagram', 'https://instagram.com/adzracamping');

        $this->get('/')
            ->assertOk()
            ->assertSee('Ikuti Kami')
            ->assertSee('https://instagram.com/adzracamping', false)
            ->assertSee('Google Maps')
            ->assertDontSee('Keamanan &amp; Privasi', false)
            ->assertDontSee('KTP Diunggah Mandiri saat Ambil');
    }

    public function test_empty_social_links_are_hidden(): void
    {
        $this->get('/')->assertOk()->assertDontSee('>TikTok<', false)->assertDontSee('>Facebook<', false);
    }

    public function test_every_page_has_the_loading_screen(): void
    {
        foreach (['/', '/katalog', '/paket', '/cek-pesanan', '/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('id="page-loading-skeleton"', false);
        }
    }

    public function test_home_has_camping_hero_and_auto_carousel(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('hero-campfire-glow', false)
            ->assertSee(HeroDefaults::IMAGE)
            ->assertSee('aria-roledescription="carousel"', false)
            ->assertSee('@touchstart.passive', false)
            ->assertDontSee('Jeda geser otomatis');
    }

    public function test_owner_can_save_social_links_but_only_https(): void
    {
        $owner = User::where('email', 'owner@adzracamping.com')->firstOrFail();
        $this->actingAs($owner);

        Livewire::test(ManageSettings::class)
            ->set('data.social_instagram', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors(['data.social_instagram']);

        Livewire::test(ManageSettings::class)
            ->set('data.social_tiktok', 'https://tiktok.com/@adzracamping')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('https://tiktok.com/@adzracamping', Setting::get('social_tiktok'));
    }
}
