<?php

namespace App\Support;

/** Isi bawaan hero beranda, dipakai halaman depan dan form Pengaturan Toko. */
final class HeroDefaults
{
    public const IMAGE = 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=1920&q=80';

    /** Foto bawaan lama (pegunungan). Diganti otomatis oleh migrasi kalau owner belum memilih foto sendiri. */
    public const OLD_IMAGE = 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1920&q=80';

    public const BADGE = 'Perlengkapan Camping Terawat, Bersih & Higienis';

    public const TITLE = 'Jelajahi Puncak Impian Bersama Adzra Camping';

    public const SUBTITLE = 'Pusat persewaan dan penjualan alat outdoor terpercaya. Tenda waterproof, sleeping bag polar tebal, kompor windproof hingga paket bundle hemat keluarga.';
}
