<?php

use App\Support\HeroDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Foto hero bawaan diganti dari pegunungan ke suasana tenda di hutan.
 * Hanya mengubah toko yang masih memakai foto bawaan lama; foto pilihan owner tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->swap(HeroDefaults::OLD_IMAGE, HeroDefaults::IMAGE);
    }

    public function down(): void
    {
        $this->swap(HeroDefaults::IMAGE, HeroDefaults::OLD_IMAGE);
    }

    private function swap(string $from, string $to): void
    {
        DB::table('settings')->where('key', 'hero_bg_image')->where('value', $from)->update(['value' => $to]);
        Cache::forget('settings.all');
    }
};
