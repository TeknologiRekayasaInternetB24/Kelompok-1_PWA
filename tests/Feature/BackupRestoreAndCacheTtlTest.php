<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupRestoreAndCacheTtlTest extends TestCase
{
    public function test_setting_cache_auto_expires_after_ttl(): void
    {
        Cache::flush();
        Setting::clearMemo();
        Setting::set('store_name', 'Adzra Awal');

        $this->assertSame('Adzra Awal', Setting::get('store_name'));

        // Ubah DB langsung tanpa event model untuk menguji TTL cache
        DB::table('settings')->where('key', 'store_name')->update(['value' => 'Adzra Terbaru']);

        Setting::clearMemo();
        $this->assertSame('Adzra Awal', Setting::get('store_name'));

        // Lewati batas TTL (30 menit) -> cache otomatis hilang dan membaca ulang dari DB
        $this->travel(Setting::CACHE_TTL_MINUTES + 1)->minutes();
        Setting::clearMemo();

        $this->assertSame('Adzra Terbaru', Setting::get('store_name'));
    }

    public function test_database_backup_and_restore_recovers_lost_data(): void
    {
        $originalDefault = config('database.default');
        $testDir = storage_path('framework/testing/backup_suite_'.uniqid());
        $liveDb = $testDir.DIRECTORY_SEPARATOR.'live.sqlite';
        $backupFile = $testDir.DIRECTORY_SEPARATOR.'snapshot.sqlite';
        $backupDir = storage_path('app/private/backups');
        $preRestoreBefore = File::isDirectory($backupDir) ? File::glob($backupDir.DIRECTORY_SEPARATOR.'pre-restore-*.sqlite') : [];

        File::ensureDirectoryExists($testDir);
        File::put($liveDb, '');

        try {
            Config::set('database.connections.backup_test', [
                'driver' => 'sqlite',
                'database' => $liveDb,
                'prefix' => '',
            ]);
            Config::set('database.default', 'backup_test');

            Artisan::call('migrate', ['--database' => 'backup_test', '--force' => true]);
            DB::connection('backup_test')->table('settings')->updateOrInsert(
                ['key' => 'backup_marker'],
                ['value' => 'data-asli-sebelum-insiden']
            );

            $exitBackup = Artisan::call('db:backup', ['--output' => $backupFile]);
            $this->assertSame(0, $exitBackup);
            $this->assertFileExists($backupFile);
            $this->assertGreaterThan(0, File::size($backupFile));

            // Simulasi data terhapus / rusak setelah backup
            DB::connection('backup_test')->table('settings')->where('key', 'backup_marker')->delete();
            $this->assertNull(
                DB::connection('backup_test')->table('settings')->where('key', 'backup_marker')->value('value')
            );

            $exitRestore = Artisan::call('db:restore', [
                'file' => $backupFile,
                '--force' => true,
            ]);
            $this->assertSame(0, $exitRestore);
            $this->assertSame(
                'data-asli-sebelum-insiden',
                DB::connection('backup_test')->table('settings')->where('key', 'backup_marker')->value('value')
            );
        } finally {
            DB::purge('backup_test');
            gc_collect_cycles();
            Config::set('database.default', $originalDefault);
            File::deleteDirectory($testDir);

            if (File::isDirectory($backupDir)) {
                $after = File::glob($backupDir.DIRECTORY_SEPARATOR.'pre-restore-*.sqlite');
                foreach (array_diff($after, $preRestoreBefore) as $createdSafety) {
                    File::delete($createdSafety);
                }
            }
        }
    }

    public function test_database_restore_rejects_invalid_backup_file(): void
    {
        $originalDefault = config('database.default');
        $testDir = storage_path('framework/testing/backup_invalid_'.uniqid());
        $liveDb = $testDir.DIRECTORY_SEPARATOR.'live.sqlite';
        $bogusFile = $testDir.DIRECTORY_SEPARATOR.'bukan-sqlite.txt';

        File::ensureDirectoryExists($testDir);
        File::put($liveDb, '');
        File::put($bogusFile, 'ini bukan file sqlite');

        try {
            Config::set('database.connections.backup_test', [
                'driver' => 'sqlite',
                'database' => $liveDb,
                'prefix' => '',
            ]);
            Config::set('database.default', 'backup_test');

            Artisan::call('migrate', ['--database' => 'backup_test', '--force' => true]);
            DB::connection('backup_test')->table('settings')->updateOrInsert(
                ['key' => 'backup_marker'],
                ['value' => 'tetap-aman']
            );

            $exitRestore = Artisan::call('db:restore', [
                'file' => $bogusFile,
                '--force' => true,
            ]);

            $this->assertNotSame(0, $exitRestore);
            $this->assertSame(
                'tetap-aman',
                DB::connection('backup_test')->table('settings')->where('key', 'backup_marker')->value('value')
            );
        } finally {
            DB::purge('backup_test');
            gc_collect_cycles();
            Config::set('database.default', $originalDefault);
            File::deleteDirectory($testDir);
        }
    }
}
