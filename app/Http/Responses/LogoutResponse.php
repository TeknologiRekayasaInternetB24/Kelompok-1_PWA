<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;

/**
 * Logout dari panel admin kembali ke halaman login toko (/login),
 * sama seperti logout dari situs, bukan ke /admin/login.
 */
class LogoutResponse implements \Filament\Auth\Http\Responses\Contracts\LogoutResponse
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route('login')->with('success', 'Anda telah keluar dari akun.');
    }
}
