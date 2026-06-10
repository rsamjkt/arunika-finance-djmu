<?php

namespace App\Console\Commands;

use App\Services\AsetService;
use Illuminate\Console\Command;

/**
 * Command: djmu:penyusutan-bulanan
 *
 * Menjalankan penyusutan bulanan untuk semua aset aktif.
 * IDEMPOTEN: aman dijalankan ulang — skip jika sudah ada log untuk periode tersebut.
 *
 * Jadwal: tiap tanggal 1 pukul 01:00 (lihat routes/console.php)
 *
 * Penggunaan:
 *   php artisan djmu:penyusutan-bulanan            — bulan & tahun berjalan
 *   php artisan djmu:penyusutan-bulanan --bulan=6 --tahun=2026
 */
class PenyusutanBulanan extends Command
{
    protected $signature = 'djmu:penyusutan-bulanan
                            {--bulan= : Bulan 1-12 (default: bulan berjalan)}
                            {--tahun= : Tahun (default: tahun berjalan)}';

    protected $description = 'Jalankan penyusutan bulanan aset tetap (idempoten)';

    public function handle(AsetService $asetService): int
    {
        $bulan = (int) ($this->option('bulan') ?: date('n'));
        $tahun = (int) ($this->option('tahun') ?: date('Y'));

        $this->info("Memulai penyusutan bulanan: {$bulan}/{$tahun}");
        $this->newLine();

        $hasil = $asetService->jalankanPenyusutanBulanan($bulan, $tahun);

        // Tampilkan ringkasan
        $this->table(
            ['Status', 'Jumlah'],
            [
                ['Diproses',  $hasil['diproses']],
                ['Diskip',    $hasil['diskip']],
                ['Gagal',     $hasil['gagal']],
            ]
        );

        // Tampilkan detail bila ada yang gagal
        if ($hasil['gagal'] > 0) {
            $this->newLine();
            $this->warn('Detail kegagalan:');
            foreach ($hasil['detail'] as $d) {
                if ($d['status'] === 'gagal') {
                    $this->error("  [{$d['aset_kode']}] {$d['pesan']}");
                }
            }

            return self::FAILURE;
        }

        $this->newLine();
        $this->info("Penyusutan {$bulan}/{$tahun} selesai. Diproses: {$hasil['diproses']}, Diskip: {$hasil['diskip']}.");

        return self::SUCCESS;
    }
}
