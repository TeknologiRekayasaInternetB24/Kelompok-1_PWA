<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang dinonaktifkan owner langsung kehilangan sesinya, termasuk cookie
 * "ingat saya" (OWASP A01/A07). Tanpa ini, admin yang dinonaktifkan masih bisa
 * membuka /internal/files/ktp/{id} dengan sesi lamanya.
 * Panel /admin sudah dijaga terpisah oleh User::canAccessPanel().
 */
class LogoutInactiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Akun Anda dinonaktifkan. Hubungi admin toko.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 401)
                : redirect()->route('login')->with('error', $message);
        }

        return $next($request);
    }
}
