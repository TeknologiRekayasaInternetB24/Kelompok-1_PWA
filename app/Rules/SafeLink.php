<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Link tombol yang diisi dari panel: hanya path di situs ini ("/paket") atau https.
 * Menolak javascript:/data: (XSS, OWASP A03) dan "//evil.com" atau "/\evil.com"
 * (browser membacanya sebagai domain lain).
 */
class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $link = (string) $value;

        $safe = ! preg_match('/[\x00-\x20\\\\]/', $link)
            && (preg_match('#^/(?!/)#', $link) === 1 || str_starts_with(strtolower($link), 'https://'));

        if (! $safe) {
            $fail('Link harus diawali "/" (halaman di situs ini) atau "https://", tanpa spasi.');
        }
    }
}
