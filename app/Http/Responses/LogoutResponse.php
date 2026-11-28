<?php

namespace App\Http\Responses;

use Filament\Http\Responses\Auth\Contracts\LogoutResponse as Responsable;
use Illuminate\Http\RedirectResponse;

/**
 * Logout dari panel admin kembali ke halaman login toko (/login),
 * sama seperti logout dari situs, bukan ke /admin/login.
 */
class LogoutResponse implements Responsable
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route('login')->with('success', 'Anda telah keluar dari akun.');
    }
}
