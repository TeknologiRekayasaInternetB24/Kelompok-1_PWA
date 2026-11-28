<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_app_runs_in_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    /** Bug: 00.30 WIB = 17.30 UTC hari sebelumnya, jadi "kemarin" dulu lolos validasi. */
    public function test_yesterday_is_rejected_just_after_midnight_wib(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 00:30', 'Asia/Jakarta'));
        $item = Item::where('type', 'rental')->firstOrFail();
        $this->actingAs(User::where('email', 'pelanggan@gmail.com')->firstOrFail());

        $this->postJson(route('cart.add'), [
            'type' => 'rental',
            'item_id' => $item->id,
            'qty' => 1,
            'start_date' => '2026-11-28',
            'end_date' => '2026-11-30',
        ])->assertJsonValidationErrors('start_date');
    }

    public function test_migration_shifts_system_times_but_not_owner_entered_promo_times(): void
    {
        $user = User::factory()->create();
        $promo = PromoCode::create([
            'code' => 'WIBTEST', 'type' => 'fixed', 'value' => 1000,
            'starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2026-12-31 23:59:00',
        ]);
        DB::table('users')->where('id', $user->id)->update(['created_at' => '2026-11-28 17:30:00']);

        $migration = require database_path('migrations/2025_01_01_000100_convert_timestamps_to_wib.php');
        $migration->up();

        $this->assertSame('2026-11-29 00:30:00', DB::table('users')->where('id', $user->id)->value('created_at'));
        $this->assertSame('2026-12-01 00:00:00', (string) DB::table('promo_codes')->where('id', $promo->id)->value('starts_at'));

        $migration->down();
        $this->assertSame('2026-11-28 17:30:00', DB::table('users')->where('id', $user->id)->value('created_at'));
    }

    public function test_migration_refuses_to_run_while_still_utc(): void
    {
        config(['app.timezone' => 'UTC']);
        $migration = require database_path('migrations/2025_01_01_000100_convert_timestamps_to_wib.php');

        $this->expectException(\RuntimeException::class);
        $migration->up();
    }
}
