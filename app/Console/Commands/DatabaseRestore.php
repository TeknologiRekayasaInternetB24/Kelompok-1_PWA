<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class DatabaseRestore extends Command
{
    protected $signature = 'db:restore
        {file? : Path atau nama file backup (default: backup terbaru)}
        {--force : Lewati konfirmasi}';

    protected $description = 'Pulihkan database dari file backup (dengan safety snapshot otomatis sebelum menimpa).';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        if ($driver !== 'sqlite') {
            $this->error("Restore otomatis via command saat ini hanya mendukung driver SQLite (aktif: {$driver}).");

            return self::FAILURE;
        }

        $backupDir = storage_path('app/private/backups');
        $backupFile = $this->resolveBackupFile($backupDir, $this->argument('file') ? (string) $this->argument('file') : null);

        if (! $backupFile || ! File::exists($backupFile)) {
            $this->error('File backup tidak ditemukan.');

            return self::FAILURE;
        }

        $size = File::size($backupFile);
        if ($size < 16) {
            $this->error('File backup kosong atau tidak valid.');

            return self::FAILURE;
        }

        $header = File::get($backupFile);
        if (! str_starts_with($header, "SQLite format 3\0")) {
            $this->error('Format file backup tidak valid (bukan file database SQLite yang sah).');

            return self::FAILURE;
        }

        $dbPath = (string) config("database.connections.{$connection}.database");
        if ($dbPath === '' || $dbPath === ':memory:') {
            $this->error('Restore SQLite tidak bisa dijalankan pada database :memory:.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Timpa database aktif [{$dbPath}] dengan backup [{$backupFile}]?", false)) {
            $this->line('Restore dibatalkan.');

            return self::FAILURE;
        }

        File::ensureDirectoryExists($backupDir);
        File::ensureDirectoryExists(dirname($dbPath));

        if (File::exists($dbPath) && File::size($dbPath) > 0) {
            $safetyCopy = $backupDir.DIRECTORY_SEPARATOR.'pre-restore-'.now()->format('Y-m-d_H-i-s').'.sqlite';
            @copy($dbPath, $safetyCopy);
            $this->line("Safety snapshot sebelum restore: {$safetyCopy}");
        }

        DB::purge($connection);
        gc_collect_cycles();

        if (! @copy($backupFile, $dbPath)) {
            $this->error('Gagal menyalin file backup ke database aktif.');

            return self::FAILURE;
        }

        DB::reconnect($connection);
        Cache::flush();
        Setting::clearMemo();

        Log::notice('database.restored', [
            'driver' => 'sqlite',
            'source' => $backupFile,
            'target' => $dbPath,
        ]);

        $this->info("Database berhasil dipulihkan dari: {$backupFile}");

        return self::SUCCESS;
    }

    private function resolveBackupFile(string $backupDir, ?string $argument): ?string
    {
        if ($argument) {
            if (File::exists($argument)) {
                return $argument;
            }

            $inBackupDir = $backupDir.DIRECTORY_SEPARATOR.$argument;

            return File::exists($inBackupDir) ? $inBackupDir : null;
        }

        if (! File::isDirectory($backupDir)) {
            return null;
        }

        return collect(File::glob($backupDir.DIRECTORY_SEPARATOR.'backup-*.sqlite'))
            ->sortByDesc(fn (string $path) => File::lastModified($path))
            ->first();
    }
}
