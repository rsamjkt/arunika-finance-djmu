<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Command: djmu:backup-db
 *
 * Backup database aplikasi menggunakan mysqldump + gzip.
 * Simpan ke storage/backups/ dengan rotasi (simpan 14 hari terakhir).
 *
 * Jadwal: setiap hari pukul 02:00 (lihat routes/console.php)
 *
 * Penggunaan:
 *   php artisan djmu:backup-db
 *   php artisan djmu:backup-db --rotasi=30   — simpan 30 hari
 */
class BackupDb extends Command
{
    protected $signature = 'djmu:backup-db
                            {--rotasi=14 : Jumlah hari backup yang disimpan}';

    protected $description = 'Backup database aplikasi ke storage/backups/';

    public function handle(): int
    {
        $rotasiHari = (int) ($this->option('rotasi') ?? 14);

        $namaFile   = 'djmu-finance-' . date('Y-m-d_His') . '.sql.gz';
        $backupDir  = storage_path('backups');
        $backupPath = $backupDir . '/' . $namaFile;

        // Pastikan direktori ada
        if (! is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $this->info("Mulai backup database ke: {$backupPath}");

        // Bangun perintah mysqldump
        $dbHost     = config('database.connections.mysql.host', '127.0.0.1');
        $dbPort     = config('database.connections.mysql.port', '3306');
        $dbName     = config('database.connections.mysql.database');
        $dbUser     = config('database.connections.mysql.username');
        $dbPassword = config('database.connections.mysql.password');

        // Gunakan file options (hindari password di command line)
        $mysqlOptFile = tempnam(sys_get_temp_dir(), 'djmu_mysql_');
        file_put_contents($mysqlOptFile, "[client]\npassword={$dbPassword}\n");
        chmod($mysqlOptFile, 0600);

        $cmd = sprintf(
            'mysqldump --defaults-extra-file=%s -h %s -P %s -u %s --single-transaction --routines --triggers %s | gzip > %s 2>&1',
            escapeshellarg($mysqlOptFile),
            escapeshellarg($dbHost),
            escapeshellarg($dbPort),
            escapeshellarg($dbUser),
            escapeshellarg($dbName),
            escapeshellarg($backupPath)
        );

        exec($cmd, $output, $exitCode);

        // Hapus file options sementara
        @unlink($mysqlOptFile);

        if ($exitCode !== 0) {
            $this->error('Backup GAGAL! Exit code: ' . $exitCode);
            $this->error(implode("\n", $output));

            return self::FAILURE;
        }

        $ukuranKb = round(filesize($backupPath) / 1024, 1);
        $this->info("Backup berhasil: {$namaFile} ({$ukuranKb} KB)");

        // ── Rotasi: hapus file backup lama ──────────────────────────────
        $this->rotasiBackup($backupDir, $rotasiHari);

        return self::SUCCESS;
    }

    /**
     * Hapus file backup yang lebih tua dari $rotasiHari hari.
     */
    private function rotasiBackup(string $backupDir, int $rotasiHari): void
    {
        $batasWaktu = time() - ($rotasiHari * 86400);
        $dihapus    = 0;

        foreach (glob($backupDir . '/djmu-finance-*.sql.gz') as $file) {
            if (filemtime($file) < $batasWaktu) {
                unlink($file);
                $dihapus++;
            }
        }

        if ($dihapus > 0) {
            $this->info("Rotasi: {$dihapus} file backup lama dihapus (retensi {$rotasiHari} hari).");
        }
    }
}
