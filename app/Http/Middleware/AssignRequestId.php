<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setiap request punya request_id yang ikut di semua baris log-nya, jadi satu kejadian
 * bisa dilacak dari awal sampai akhir. ID dari proxy (X-Request-Id) dipakai bila formatnya wajar.
 */
class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header('X-Request-Id');
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9-]{8,64}$/', $id)) {
            $id = (string) Str::uuid();
        }

        Context::add(['request_id' => $id, 'ip' => $request->ip()]);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $id);

        return $response;
    }
}
