<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\ItemResource\Pages\CreateItem;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Logging\StructuredLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Mockery;
use Monolog\Handler\TestHandler;
use Tests\TestCase;

/** Audit OWASP 6 Des 2026: isian panel (A04/A07) dan standar log (A09). */
class LoggingAndPanelInputTest extends TestCase
{
    private function owner(): User
    {
        return User::where('email', 'owner@adzracamping.com')->firstOrFail();
    }

    public function test_staff_account_needs_strong_password_and_unique_email(): void
    {
        $this->actingAs($this->owner());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Staf Lemah', 'email' => 'lemah@x.test', 'password' => '1', 'is_active' => true])
            ->call('create')
            ->assertHasFormErrors(['password']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Dobel', 'email' => 'admin@adzracamping.com', 'password' => 'Kuat-Sekali1', 'is_active' => true])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);

        $this->assertDatabaseMissing('users', ['email' => 'lemah@x.test']);
    }

    public function test_settings_and_item_reject_nonsense_values(): void
    {
        $this->actingAs($this->owner());

        Livewire::test(ManageSettings::class)
            ->set('data.expire_hours', -5)
            ->set('data.whatsapp_number', 'abc"><x')
            ->call('save')
            ->assertHasErrors(['data.expire_hours', 'data.whatsapp_number']);
        $this->assertNotSame('-5', (string) Setting::get('expire_hours'));

        Livewire::test(CreateItem::class)
            ->fillForm(['name' => 'Tenda Minus', 'type' => 'rental', 'price' => -50000, 'stock_total' => -3, 'image_url_source' => 'link', 'image_url' => 'http://contoh.test/a.jpg'])
            ->call('create')
            ->assertHasFormErrors(['price', 'stock_total', 'image_url']);
    }

    public function test_log_line_is_json_with_request_id_and_secrets_redacted(): void
    {
        $handler = new TestHandler;
        $logger = Log::build(['driver' => 'monolog', 'handler' => TestHandler::class, 'tap' => [StructuredLog::class]]);
        $logger->setHandlers([$handler]);
        (new StructuredLog)($logger); // formatter dipasang ulang ke handler pengganti

        Context::add('request_id', 'req-12345678');
        $logger->warning('auth.login_failed', ['email' => 'a@b.test', 'password' => 'rahasia123', 'nested' => ['token' => 'abc']]);

        $line = json_decode($handler->getRecords()[0]->formatted, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('auth.login_failed', $line['message']);
        $this->assertSame('WARNING', $line['level_name']);
        $this->assertSame('req-12345678', $line['extra']['request_id']);
        $this->assertSame('[REDACTED]', $line['context']['password']);
        $this->assertSame('[REDACTED]', $line['context']['nested']['token']);
        $this->assertStringNotContainsString('rahasia123', $handler->getRecords()[0]->formatted);
    }

    public function test_security_events_are_logged(): void
    {
        $this->get('/')->assertHeader('X-Request-Id');

        Log::spy();
        $this->post(route('login.post'), ['email' => 'owner@adzracamping.com', 'password' => 'salah-total']);
        Log::shouldHaveReceived('warning')->with('auth.login_failed', ['email' => 'owner@adzracamping.com'])->once();

        $this->actingAs(User::factory()->pelanggan()->create())->get('/internal/files/proof/1');
        Log::shouldHaveReceived('warning')->with('access.denied', Mockery::on(fn ($ctx) => $ctx['path'] === 'internal/files/proof/1'));
    }
}
