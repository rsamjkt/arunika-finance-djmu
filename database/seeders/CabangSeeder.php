<?php

namespace Database\Seeders;

use App\Models\Cabang;
use Illuminate\Database\Seeder;

/**
 * Seeder data master cabang PT DJMU (DKC Diatrans Kidney Care).
 *
 * 4 cabang klinik hemodialisa:
 * - 3 cabang menggunakan SIMRS Khanza (data dibaca dari DB Khanza)
 * - 1 cabang non-Khanza (RS Anggrek Mas, data via import Excel/CSV)
 *
 * Seeder ini idempoten — aman dijalankan berulang kali.
 */
class CabangSeeder extends Seeder
{
    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        $this->command->info('Menanam data cabang...');

        $cabangList = [
            // ── Cabang 1: Jatiwaringin (Klinik Muslimat NU) ────────────────
            [
                'kode'               => 'KMNU',
                'nama'               => 'DKC Jatiwaringin (Klinik Muslimat NU)',
                'tipe'               => 'klinik',
                'is_cost_center'     => true,
                'sumber_data'        => 'khanza',
                'khanza_connection'  => 'khanza_kmnu',  // DB: sik_dev_kmnu di 192.168.1.2
                'alamat'             => 'Jatiwaringin, Jakarta Timur',
                'telp'               => null,
                'aktif'              => true,
            ],

            // ── Cabang 2: Rawalumbu ─────────────────────────────────────────
            [
                'kode'               => 'YGDI',
                'nama'               => 'DKC Rawalumbu',
                'tipe'               => 'klinik',
                'is_cost_center'     => true,
                'sumber_data'        => 'khanza',
                'khanza_connection'  => 'khanza_ygdi',  // DB: sik_dev_ygdi di 192.168.1.2
                'alamat'             => 'Rawalumbu, Bekasi',
                'telp'               => null,
                'aktif'              => true,
            ],

            // ── Cabang 3: Hang Tuah ──────────────────────────────────────────
            [
                'kode'               => 'HT',
                'nama'               => 'DKC Hang Tuah',
                'tipe'               => 'klinik',
                'is_cost_center'     => true,
                'sumber_data'        => 'khanza',
                'khanza_connection'  => 'khanza_hangtuah', // DB: sik_dev_hangtuah di 192.168.1.2
                'alamat'             => 'Hang Tuah, Jakarta Selatan',
                'telp'               => null,
                'aktif'              => true,
            ],

            // ── Cabang 4: RS Anggrek Mas (non-Khanza, import) ───────────────
            [
                'kode'               => 'ANGR',
                'nama'               => 'DKC RS Anggrek Mas',
                'tipe'               => 'mitra',
                'is_cost_center'     => true,
                'sumber_data'        => 'import',  // Data lewat upload Excel/CSV
                'khanza_connection'  => null,       // Tidak memakai Khanza
                'alamat'             => 'RS Anggrek Mas, Jakarta',
                'telp'               => null,
                'aktif'              => true,
            ],
        ];

        $inserted = 0;
        $updated  = 0;

        foreach ($cabangList as $data) {
            $cabang = Cabang::updateOrCreate(
                ['kode' => $data['kode']],
                $data
            );

            if ($cabang->wasRecentlyCreated) {
                $inserted++;
                $this->command->line("  + Cabang baru: [{$data['kode']}] {$data['nama']}");
            } else {
                $updated++;
                $this->command->line("  ~ Cabang diperbarui: [{$data['kode']}] {$data['nama']}");
            }
        }

        $this->command->info("Cabang selesai: {$inserted} baru, {$updated} diperbarui.");
    }
}
