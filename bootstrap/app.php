<?php

use App\Http\Middleware\RejectArrayInput;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Route situs + RejectArrayInput (isian teks tidak boleh berupa array).
        // Livewire/Filament mendaftarkan route sendiri, jadi tidak terpengaruh.
        using: function () {
            Route::middleware(['web', RejectArrayInput::class])
                ->group(base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: [
            'adzra_cookie_consent',
        ]);

        // Bersihkan input sebelum middleware lain membacanya (mis. kunci rate limit cek pesanan).
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: RejectArrayInput::class,
        );
        // Cek peran sebelum mencari data, supaya bukan-staf tidak bisa menebak ID file KTP/bukti bayar (404 vs 403).
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \Spatie\Permission\Middleware\RoleMiddleware::class,
        );

        $middleware->web(append: [
            \App\Http\Middleware\LogoutInactiveUser::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\TrackSiteVisit::class,
        ]);

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Pelanggaran alur dari panel/admin ditampilkan sebagai pesan, bukan halaman 500
        $exceptions->render(function (\App\Exceptions\OrderFlowException $e, $request) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        });
    })->create();
