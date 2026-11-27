<?php

namespace Database\Seeders;

use App\Models\PromoCode;
use Illuminate\Database\Seeder;

/** Voucher awal (sebelumnya hard-coded di controller). Kelola selanjutnya di panel: Kode Voucher. */
class PromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        PromoCode::firstOrCreate(['code' => 'ADZRAHEMAT'], [
            'description' => 'Potongan Langsung Rp 15.000',
            'type' => 'fixed',
            'value' => 15000,
            'min_subtotal' => 0,
            'is_active' => true,
        ]);

        PromoCode::firstOrCreate(['code' => 'OUTDOOR10'], [
            'description' => 'Diskon Spesial 10%',
            'type' => 'percent',
            'value' => 10,
            'max_discount' => 50000,
            'min_subtotal' => 0,
            'is_active' => true,
        ]);
    }
}
