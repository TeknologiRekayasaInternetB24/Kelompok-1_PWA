<?php

namespace App\Http\Controllers;

use App\Models\IdentityDocument;
use App\Models\Payment;
use App\Services\KtpStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * File privat (KTP, bukti bayar) — hanya owner/admin (middleware role di route).
 * Tidak di-cache browser/proxy, disajikan dalam sandbox, akses KTP dicatat (PRD §8).
 */
class PrivateFileController extends Controller
{
    private const HEADERS = [
        'Cache-Control' => 'private, no-store, max-age=0',
        'X-Content-Type-Options' => 'nosniff',
        'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
    ];

    public function ktp(Request $request, IdentityDocument $identityDocument, KtpStorage $ktp): Response
    {
        $file = $ktp->read($identityDocument) ?? abort(404, 'File KTP sudah dihapus atau tidak ditemukan.');
        [$content, $mime] = $file;

        Log::info('ktp.viewed', [
            'document_id' => $identityDocument->id,
            'order_id' => $identityDocument->order_id,
            'viewer_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return response($content, 200, ['Content-Type' => $mime, ...self::HEADERS]);
    }

    public function paymentProof(Payment $payment): Response
    {
        $disk = Storage::disk('local');
        if (! $payment->proof_path || ! $disk->exists($payment->proof_path)) {
            abort(404, 'File bukti pembayaran tidak ditemukan.');
        }

        // response()->file() memaksa Cache-Control "public"; kirim isi langsung (maks 5 MB) agar tetap private/no-store
        return response($disk->get($payment->proof_path), 200, [
            'Content-Type' => $disk->mimeType($payment->proof_path) ?: 'application/octet-stream',
            ...self::HEADERS,
        ]);
    }
}
