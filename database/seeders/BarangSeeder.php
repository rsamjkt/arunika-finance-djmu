<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Coa;
use Illuminate\Database\Seeder;

/**
 * Seeder: 10 contoh obat/BMHP untuk klinik Hemodialisa DJMU.
 *
 * Barang-barang ini mewakili item yang umum digunakan dalam layanan HD.
 * COA: persediaan=1131/1132, HPP=5101/5102, pendapatan=4201.
 * Seeder idempoten — aman dijalankan ulang.
 */
class BarangSeeder extends Seeder
{
    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        $this->command->info('Menanam data barang/obat/BMHP...');

        // Cari ID COA yang dibutuhkan
        $coaPersediaanObat      = Coa::where('kode_akun', '1131')->value('id');
        $coaPersediaanBmhp      = Coa::where('kode_akun', '1132')->value('id');
        $coaHppObat             = Coa::where('kode_akun', '5101')->value('id');
        $coaHppConsumable       = Coa::where('kode_akun', '5102')->value('id');
        $coaPendapatanObat      = Coa::where('kode_akun', '4201')->value('id');

        if (! $coaPersediaanObat || ! $coaHppObat || ! $coaPendapatanObat) {
            $this->command->warn('COA belum ada. Jalankan CoaSeeder terlebih dahulu.');
            return;
        }

        $barangList = [
            // ── Obat ────────────────────────────────────────────────────────
            [
                'kode'             => 'OBT-001',
                'kode_khanza'      => 'EPO3000',
                'nama'             => 'Erythropoietin (EPO) 3000 IU',
                'satuan'           => 'vial',
                'kategori'         => 'Obat',
                'harga_beli'       => 75000.00,
                'harga_jual'       => 95000.00,
                'coa_persediaan_id' => $coaPersediaanObat,
                'coa_hpp_id'       => $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 10,
                'aktif'            => true,
            ],
            [
                'kode'             => 'OBT-002',
                'kode_khanza'      => 'HEPARIN5K',
                'nama'             => 'Heparin 5000 IU/mL',
                'satuan'           => 'vial',
                'kategori'         => 'Obat',
                'harga_beli'       => 35000.00,
                'harga_jual'       => 45000.00,
                'coa_persediaan_id' => $coaPersediaanObat,
                'coa_hpp_id'       => $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 20,
                'aktif'            => true,
            ],
            [
                'kode'             => 'OBT-003',
                'kode_khanza'      => 'NACL09',
                'nama'             => 'NaCl 0.9% 500mL (Infus)',
                'satuan'           => 'kantong',
                'kategori'         => 'Obat',
                'harga_beli'       => 8500.00,
                'harga_jual'       => 12000.00,
                'coa_persediaan_id' => $coaPersediaanObat,
                'coa_hpp_id'       => $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 50,
                'aktif'            => true,
            ],
            [
                'kode'             => 'OBT-004',
                'kode_khanza'      => 'DARBEPOETIN',
                'nama'             => 'Darbepoetin Alfa 25 mcg',
                'satuan'           => 'vial',
                'kategori'         => 'Obat',
                'harga_beli'       => 125000.00,
                'harga_jual'       => 160000.00,
                'coa_persediaan_id' => $coaPersediaanObat,
                'coa_hpp_id'       => $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 5,
                'aktif'            => true,
            ],

            // ── BMHP ────────────────────────────────────────────────────────
            [
                'kode'             => 'BMHP-001',
                'kode_khanza'      => 'BLOODLINE',
                'nama'             => 'Bloodline HD Set',
                'satuan'           => 'set',
                'kategori'         => 'BMHP',
                'harga_beli'       => 45000.00,
                'harga_jual'       => 60000.00,
                'coa_persediaan_id' => $coaPersediaanBmhp,
                'coa_hpp_id'       => $coaHppConsumable ?? $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 30,
                'aktif'            => true,
            ],
            [
                'kode'             => 'BMHP-002',
                'kode_khanza'      => 'DIALISER',
                'nama'             => 'Dialiser / Filter HD',
                'satuan'           => 'pcs',
                'kategori'         => 'BMHP',
                'harga_beli'       => 85000.00,
                'harga_jual'       => 110000.00,
                'coa_persediaan_id' => $coaPersediaanBmhp,
                'coa_hpp_id'       => $coaHppConsumable ?? $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 30,
                'aktif'            => true,
            ],
            [
                'kode'             => 'BMHP-003',
                'kode_khanza'      => 'CONCENT',
                'nama'             => 'Concentrate Dialisat (Bicarbonate)',
                'satuan'           => 'botol',
                'kategori'         => 'BMHP',
                'harga_beli'       => 25000.00,
                'harga_jual'       => 35000.00,
                'coa_persediaan_id' => $coaPersediaanBmhp,
                'coa_hpp_id'       => $coaHppConsumable ?? $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 50,
                'aktif'            => true,
            ],

            // ── Consumable ──────────────────────────────────────────────────
            [
                'kode'             => 'CON-001',
                'kode_khanza'      => 'SPUIT10',
                'nama'             => 'Spuit 10 ml',
                'satuan'           => 'pcs',
                'kategori'         => 'Consumable',
                'harga_beli'       => 1500.00,
                'harga_jual'       => 2500.00,
                'coa_persediaan_id' => $coaPersediaanBmhp,
                'coa_hpp_id'       => $coaHppConsumable ?? $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 100,
                'aktif'            => true,
            ],
            [
                'kode'             => 'CON-002',
                'kode_khanza'      => 'GLOVES',
                'nama'             => 'Sarung Tangan Medis (M)',
                'satuan'           => 'pasang',
                'kategori'         => 'Consumable',
                'harga_beli'       => 3000.00,
                'harga_jual'       => 5000.00,
                'coa_persediaan_id' => $coaPersediaanBmhp,
                'coa_hpp_id'       => $coaHppConsumable ?? $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 100,
                'aktif'            => true,
            ],

            // ── Lab ─────────────────────────────────────────────────────────
            [
                'kode'             => 'LAB-001',
                'kode_khanza'      => 'LABHB',
                'nama'             => 'Reagen Cek Hemoglobin (Hb)',
                'satuan'           => 'test',
                'kategori'         => 'Lab',
                'harga_beli'       => 5000.00,
                'harga_jual'       => 15000.00,
                'coa_persediaan_id' => $coaPersediaanBmhp,
                'coa_hpp_id'       => $coaHppObat,
                'coa_pendapatan_id' => $coaPendapatanObat,
                'kena_ppn'         => false,
                'min_stok'         => 20,
                'aktif'            => true,
            ],
        ];

        $inserted = 0;
        $updated  = 0;

        foreach ($barangList as $data) {
            $barang = Barang::updateOrCreate(
                ['kode' => $data['kode']],
                $data
            );

            if ($barang->wasRecentlyCreated) {
                $inserted++;
                $this->command->line("  + Barang baru: [{$data['kode']}] {$data['nama']}");
            } else {
                $updated++;
                $this->command->line("  ~ Barang diperbarui: [{$data['kode']}] {$data['nama']}");
            }
        }

        $this->command->info("Barang selesai: {$inserted} baru, {$updated} diperbarui.");
    }
}
