<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show(): View
    {
        return view('frontend.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        // Batasi percobaan per kombinasi email+IP (melengkapi throttle per IP di route)
        $key = 'login:'.Str::lower($request->validated('email')).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        // Akun nonaktif tidak bisa login (PRD FR-20)
        $credentials = [...$request->validated(), 'is_active' => true];
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'Email atau password yang Anda masukkan salah.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $this->cart->restoreFor($request->user());

        if (! $request->user()->hasAnyRole(['owner', 'admin'])) {
            return redirect()->intended(route('home'));
        }

        // Staf selalu ke panel. Tujuan sebelum login (mis. /cart dari ikon keranjang)
        // hanya dipakai kalau memang halaman panel atau file internal.
        $intended = (string) $request->session()->pull('url.intended');
        $path = '/'.ltrim((string) parse_url($intended, PHP_URL_PATH), '/');

        return redirect()->to(Str::startsWith($path, ['/admin', '/internal/']) ? $intended : '/admin');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->cart->persist($request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari akun.');
    }
}
