<?php

namespace App\Providers;

use App\Http\Middleware\TrackSiteVisit;
use App\Http\Responses\LogoutResponse;
use App\Services\CartService;
use App\Services\StockService;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as FilamentLogoutResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->app->bind(FilamentLogoutResponse::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        // Cek pesanan publik: per IP dan per nomor order (cegah brute-force 4 digit HP)
        RateLimiter::for('order-tracking', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perHour(10)->by('order:'.strtoupper((string) $request->input('order_no'))),
        ]);
    }
}
