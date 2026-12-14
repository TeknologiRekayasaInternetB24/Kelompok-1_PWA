<?php

namespace App\Providers;

use App\Http\Middleware\TrackSiteVisit;
use App\Http\Responses\LogoutResponse;
use App\Services\CartService;
use App\Services\StockService;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(StockService::class);
        $this->app->scoped(CartService::class);

        // Instance yang sama dipakai untuk handle() dan terminate()
        $this->app->singleton(TrackSiteVisit::class);

        // Logout dari panel admin ke /login, sama dengan logout dari situs
        $this->app->bind(\Filament\Auth\Http\Responses\Contracts\LogoutResponse::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Barang, paket, kategori, banner: satu aturan (hapus lewat persetujuan owner)
        foreach ([\App\Models\Item::class, \App\Models\Bundle::class, \App\Models\Category::class, \App\Models\Promotion::class] as $model) {
            Gate::policy($model, \App\Policies\InventoryPolicy::class);
        }

        // Log: user_id ikut di setiap baris setelah pengguna dikenali; login situs & panel lewat satu pintu (Auth)
        Event::listen(Authenticated::class, fn (Authenticated $e) => Context::add('user_id', $e->user->getAuthIdentifier()));
        Event::listen(Login::class, fn (Login $e) => Log::info('auth.login', ['user_id' => $e->user->getAuthIdentifier(), 'remember' => $e->remember]));
        Event::listen(Failed::class, fn (Failed $e) => Log::warning('auth.login_failed', ['email' => $e->credentials['email'] ?? null]));
        Event::listen(Logout::class, fn (Logout $e) => Log::info('auth.logout', ['user_id' => $e->user?->getAuthIdentifier()]));

        // Data yang dihapus (satuan, massal, atau lewat persetujuan owner) tercatat dari satu tempat
        foreach ([\App\Models\Item::class, \App\Models\Bundle::class, \App\Models\Category::class, \App\Models\Promotion::class,
            \App\Models\PromoCode::class, \App\Models\Order::class, \App\Models\User::class, \App\Models\Expense::class] as $model) {
            $model::deleted(fn ($record) => Log::notice('data.deleted', ['model' => class_basename($record), 'id' => $record->getKey()]));
        }
        // Jejak uang keluar: nominal & kategori, tanpa keterangan bebas
        \App\Models\Expense::saved(fn ($e) => Log::info('expense.saved', [
            'id' => $e->id, 'amount' => $e->amount, 'category' => $e->category, 'changed' => array_keys($e->getChanges()),
        ]));

        // Cek pesanan publik: per IP dan per nomor order (cegah brute-force 4 digit HP)
        RateLimiter::for('order-tracking', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perHour(10)->by('order:'.strtoupper((string) $request->input('order_no'))),
        ]);
    }
}
