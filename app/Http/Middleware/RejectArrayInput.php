<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Semua isian situs berupa teks, kecuali filter katalog `types[]` dan `categories[]`.
 * Penyerang bisa mengirim `?q[]=x` atau `order_no[]=1`; kode dan view yang membaca
 * input sebagai teks lalu error 500 (dan membocorkan jejak kode saat APP_DEBUG aktif).
 * Middleware ini membuang nilai array dari isian teks sebelum sampai ke controller/view.
 *
 * Hanya untuk route di routes/web.php; Filament/Livewire memakai payload sendiri.
 */
class RejectArrayInput
{
    /** Isian yang memang boleh berupa daftar nilai sederhana. */
    private const LIST_KEYS = ['types', 'categories'];

    public function handle(Request $request, Closure $next): Response
    {
        $request->query->replace($this->clean($request->query->all()));
        $request->request->replace($this->clean($request->request->all()));
        if ($request->isJson()) {
            $request->json()->replace($this->clean($request->json()->all()));
        }

        return $next($request);
    }

    private function clean(array $input): array
    {
        foreach ($input as $key => $value) {
            if (! is_array($value)) {
                continue;
            }

            if (in_array($key, self::LIST_KEYS, true)) {
                $input[$key] = array_values(array_filter($value, 'is_scalar'));
            } else {
                unset($input[$key]);
            }
        }

        return $input;
    }
}
