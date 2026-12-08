<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Menyusun <meta name="description"> dari kalimat pembuka + deskripsi barang/paket.
 * Deskripsi asli (gaya marketplace: banner emoji, entitas HTML, baris daftar)
 * tidak diubah di database; yang dibersihkan hanya versi untuk mesin pencari.
 */
class SeoText
{
    public static function summary(string $lead, ?string $description, int $limit = 158): string
    {
        $text = html_entity_decode((string) $description, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Banner toko seperti "🏕️ ADZRA CAMP STORE 🏕️" (huruf besar, satu baris sendiri)
        $text = preg_replace('/^[^\n]*ADZRA CAMP (STORE|EQUIPMENT)[^\n]*$/mu', '', $text) ?? '';

        // Emoji/piktograf dan tanda daftar di awal baris
        $text = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $text) ?? '';
        $text = preg_replace('/^\s*[-•*]\s*/mu', '', $text) ?? '';

        return Str::limit(Str::squish($lead.' '.$text), $limit);
    }
}
