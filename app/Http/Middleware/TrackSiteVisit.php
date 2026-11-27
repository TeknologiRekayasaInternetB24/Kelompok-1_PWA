<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Statistik kunjungan harian (PRD FR-25). Ditulis di terminate() — setelah respons terkirim —
 * dengan insertOrIgnore pada index unik (date, visitor_hash): 1 query, tanpa race condition.
 */
class TrackSiteVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $this->shouldTrack($request, $response)) {
            return;
        }

        try {
            $today = now()->toDateString();
            $referrerHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

            SiteVisit::insertOrIgnore([
                'date' => $today,
                'visitor_hash' => hash_hmac('sha256', $request->ip().'|'.$request->userAgent().'|'.$today, (string) config('app.key')),
                'path' => Str::limit($request->path(), 250, ''),
                'referrer' => Str::limit($referrerHost ?: 'Direct / Langsung', 250, ''),
                'city' => null,
                'device' => $this->device((string) $request->userAgent()),
                'utm_source' => Str::limit((string) $request->query('utm_source', $request->query('source', '')), 100, '') ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e); // analitik tidak boleh mengganggu pengguna
        }
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->isSuccessful()
            && ! $request->ajax()
            && ! $request->is('admin*', 'livewire*', 'internal*', 'up')
            && $request->cookie('adzra_cookie_consent') !== 'declined';
    }

    private function device(string $userAgent): string
    {
        $ua = strtolower($userAgent);

        return match (true) {
            str_contains($ua, 'ipad') || str_contains($ua, 'tablet') => 'Tablet',
            str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone') => 'Mobile',
            default => 'Desktop',
        };
    }
}
