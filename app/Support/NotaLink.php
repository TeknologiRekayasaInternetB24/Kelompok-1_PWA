<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\URL;

/**
 * Nota yang dikirim ke HP pelanggan. Pelanggan walk-in sering tanpa akun, jadi
 * notanya dibuka lewat tautan bertanda tangan yang kedaluwarsa, bukan login.
 */
class NotaLink
{
    public const VALID_DAYS = 30;

    public static function url(Order $order): string
    {
        return URL::temporarySignedRoute('nota.link', now()->addDays(self::VALID_DAYS), $order->order_no);
    }

    /** wa.me ke nomor pelanggan dengan pesan berisi tautan nota; null kalau nomor tidak ada. */
    public static function whatsappUrl(Order $order): ?string
    {
        $phone = self::waNumber($order->user?->phone);
        if (! $phone) {
            return null;
        }

        $number = $order->transaction_no ?? $order->order_no;
        $message = implode("\n", [
            'Halo '.$order->user->name.',',
            "Terima kasih sudah bertransaksi di Adzra Camping. Berikut nota {$number}:",
            self::url($order),
            '',
            'Tautan berlaku '.self::VALID_DAYS.' hari.',
        ]);

        return "https://wa.me/{$phone}?text=".rawurlencode($message);
    }

    /** 0812…, +62 812…, 62812… → 62812… */
    public static function waNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return strlen($digits) >= 9 ? $digits : null;
    }
}
