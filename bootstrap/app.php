<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: [
            'adzra_cookie_consent',
        ]);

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
