<?php

namespace App\Support;

/** Isi bawaan hero beranda, dipakai halaman depan dan form Pengaturan Toko. */
final class HeroDefaults
{
    public const IMAGE = 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=1920&q=80';

    /** Foto bawaan lama (pegunungan). Diganti otomatis oleh migrasi kalau owner belum memilih foto sendiri. */
    public const OLD_IMAGE = 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1920&q=80';

    public const TITLE = 'Sewa alat camping di Pacet, ambil sebelum berangkat.';

    public const SUBTITLE = 'Tenda waterproof, sleeping bag polar, kompor windproof, dan paket hemat untuk keluarga. Pilih tanggal sewanya di katalog, lalu ambil barangnya di toko kami.';
}
