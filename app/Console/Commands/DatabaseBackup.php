<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class DatabaseBackup extends Command
{
    protected $signature = 'db:backup
        {--output= : Path file backup tujuan}
        {--keep=10 : Jumlah file backup terbaru yang dipertahankan}';

    protected $description = 'Buat backup database (SQLite/MySQL) ke penyimpanan privat.';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        $backupDir = storage_path('app/private/backups');
        $customOutput = $this->option('output');

        if ($driver === 'sqlite') {
            return $this->backupSqlite($connection, $backupDir, $customOutput ? (string) $customOutput : null);
        }

        if ($driver === 'mysql') {
            return $this->backupMysql($connection, $backupDir, $customOutput ? (string) $customOutput : null);
        }

        $this->error("Koneksi database [{$connection}] ({$driver}) belum didukung oleh db:backup.");

        return self::FAILURE;
    }

    private function backupSqlite(string $connection, string $backupDir, ?string $customOutput): int
    {
        $dbPath = (string) config("database.connections.{$connection}.database");
        if ($dbPath === '' || $dbPath === ':memory:') {
            $this->error('Backup SQLite tidak bisa dijalankan pada database :memory:.');

            return self::FAILURE;
        }

        if (! File::exists($dbPath)) {
            $this->error("File database SQLite tidak ditemukan di: {$dbPath}");

            return self::FAILURE;
        }

        $target = $customOutput ?: $backupDir.DIRECTORY_SEPARATOR.'backup-'.now()->format('Y-m-d_H-i-s').'.sqlite';
        File::ensureDirectoryExists(dirname($target));
        if (File::exists($target)) {
            File::delete($target);
        }

        $escapedTarget = str_replace("'", "''", $target);

        try {
            DB::connection($connection)->getPdo()->exec("VACUUM INTO '{$escapedTarget}'");
        } catch (\Throwable) {
            if (! @copy($dbPath, $target)) {
                $this->error('Gagal menyalin database SQLite ke file backup.');

                return self::FAILURE;
            }
        }

        if (! File::exists($target) || File::size($target) === 0) {
            $this->error('File backup gagal dibuat atau berukuran 0 byte.');

            return self::FAILURE;
        }

        $size = File::size($target);
        $hash = hash_file('sha256', $target);

        Log::info('database.backup_created', [
            'driver' => 'sqlite',
            'path' => $target,
            'size_bytes' => $size,
            'sha256' => $hash,
        ]);

        if (! $customOutput) {
            $this->pruneOldBackups($backupDir, 'backup-*.sqlite', (int) $this->option('keep'));
        }

        $this->info("Backup berhasil disimpan: {$target}");
        $this->line("Ukuran : {$size} bytes");
        $this->line("SHA-256: {$hash}");

        return self::SUCCESS;
    }

    private function backupMysql(string $connection, string $backupDir, ?string $customOutput): int
    {
        $config = config("database.connections.{$connection}");
        $target = $customOutput ?: $backupDir.DIRECTORY_SEPARATOR.'backup-'.now()->format('Y-m-d_H-i-s').'.sql';
        File::ensureDirectoryExists(dirname($target));

        $args = [
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--host='.(string) ($config['host'] ?? '127.0.0.1'),
            '--port='.(string) ($config['port'] ?? 3306),
            '--user='.(string) ($config['username'] ?? 'root'),
            (string) ($config['database'] ?? ''),
        ];

        $env = [];
        if (filled($config['password'] ?? null)) {
            $env['MYSQL_PWD'] = (string) $config['password'];
        }

        $process = new Process($args, null, $env);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('mysqldump gagal: '.trim($process->getErrorOutput()));

            return self::FAILURE;
        }

        File::put($target, $process->getOutput());

        $size = File::size($target);
        $hash = hash_file('sha256', $target);

        Log::info('database.backup_created', [
            'driver' => 'mysql',
            'path' => $target,
            'size_bytes' => $size,
            'sha256' => $hash,
        ]);

        if (! $customOutput) {
            $this->pruneOldBackups($backupDir, 'backup-*.sql', (int) $this->option('keep'));
        }

        $this->info("Backup MySQL berhasil disimpan: {$target}");
        $this->line("Ukuran : {$size} bytes");
        $this->line("SHA-256: {$hash}");

        return self::SUCCESS;
    }

    private function pruneOldBackups(string $backupDir, string $pattern, int $keep): void
    {
        if ($keep <= 0 || ! File::isDirectory($backupDir)) {
            return;
        }

        $files = collect(File::glob($backupDir.DIRECTORY_SEPARATOR.$pattern))
            ->sortByDesc(fn (string $path) => File::lastModified($path))
            ->values();

        $files->slice($keep)->each(fn (string $old) => File::delete($old));
    }
}
