<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Zona waktu aplikasi pindah dari UTC ke Asia/Jakarta (WIB, UTC+7).
 *
 * Waktu yang ditulis sistem (created_at, verified_at, expires_at, ...) selama ini
 * disimpan dalam UTC. Supaya tetap benar setelah pindah, semuanya digeser +7 jam.
 *
 * TIDAK digeser:
 * - kolom tanggal saja (start_date, end_date, date): dipilih pengguna, bukan jam;
 * - promo_codes.starts_at / ends_at: diketik owner sebagai jam WIB sejak awal.
 */
return new class extends Migration
{
    private const HOURS = 7;

    /** @var array<string, list<string>> */
    private const COLUMNS = [
        'users' => ['email_verified_at', 'created_at', 'updated_at'],
        'categories' => ['created_at', 'updated_at'],
        'items' => ['created_at', 'updated_at', 'deleted_at'],
        'bundles' => ['created_at', 'updated_at', 'deleted_at'],
        'carts' => ['created_at', 'updated_at'],
        'orders' => ['terms_accepted_at', 'expires_at', 'created_at', 'updated_at'],
        'order_items' => ['created_at', 'updated_at'],
        'payments' => ['verified_at', 'created_at', 'updated_at'],
        'identity_documents' => ['uploaded_at', 'verified_at', 'created_at', 'updated_at'],
        'returns' => ['created_at', 'updated_at'],
        'return_items' => ['created_at', 'updated_at'],
        'expenses' => ['created_at', 'updated_at'],
        'promo_codes' => ['created_at', 'updated_at'],
        'promotions' => ['created_at', 'updated_at'],
        'settings' => ['created_at', 'updated_at'],
        'site_visits' => ['created_at', 'updated_at'],
        'roles' => ['created_at', 'updated_at'],
        'permissions' => ['created_at', 'updated_at'],
        'password_reset_tokens' => ['created_at'],
        'failed_jobs' => ['failed_at'],
    ];

    public function up(): void
    {
        // Menggeser data tanpa mengganti zona waktu = semua jam jadi salah 7 jam.
        if (config('app.timezone') !== 'Asia/Jakarta') {
            throw new RuntimeException(
                'Ubah APP_TIMEZONE di .env menjadi Asia/Jakarta, jalankan php artisan config:clear, lalu ulangi php artisan migrate.'
            );
        }

        $this->shift(self::HOURS);
    }

    public function down(): void
    {
        $this->shift(-self::HOURS);
    }

    private function shift(int $hours): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $updates = [];
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $updates[$column] = DB::raw($this->addHours($column, $hours));
                }
            }

            foreach ($updates as $column => $expression) {
                DB::table($table)->whereNotNull($column)->update([$column => $expression]);
            }
        }
    }

    private function addHours(string $column, int $hours): string
    {
        $col = DB::getQueryGrammar()->wrap($column);

        return match (DB::getDriverName()) {
            'sqlite' => "datetime({$col}, '".sprintf('%+d', $hours)." hours')",
            'pgsql' => "{$col} + interval '{$hours} hours'",
            default => "DATE_ADD({$col}, INTERVAL {$hours} HOUR)",
        };
    }
};
