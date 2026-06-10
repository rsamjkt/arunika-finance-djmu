<?php

namespace Database\Seeders;

use App\Models\Coa;
use Illuminate\Database\Seeder;

/**
 * Seeder Bagan Akun (COA) DJMU Finance.
 *
 * Menanam semua akun dari docs/03_ACCOUNTING_SPEC.md §1.
 * 7 kategori, 60+ akun. Menggunakan updateOrCreate untuk idempoten.
 *
 * Kode akun 4 digit, hierarki via prefix:
 * - 1000 = ASET (level 1)
 * - 11xx = ASET LANCAR (level 2)
 * - 1101 = Kas Besar (level 3 - detail)
 */
class CoaSeeder extends Seeder
{
    /**
     * Daftar akun COA.
     * Format: [kode_akun, nama_akun, tipe, level, saldo_normal, is_kontra, parent_kode]
     */
    private array $accounts = [
        // ──────────────────────────────────────────────────
        // 1 — ASET (Debit)
        // ──────────────────────────────────────────────────
        ['1000', 'ASET',                                    'Aset',          1, 'D', false, null],
        ['1100', 'ASET LANCAR',                             'Aset',          2, 'D', false, '1000'],
        ['1101', 'Kas Besar',                               'Aset',          3, 'D', false, '1100'],
        ['1102', 'Kas Kecil',                               'Aset',          3, 'D', false, '1100'],
        ['1111', 'Bank BCA',                                'Aset',          3, 'D', false, '1100'],
        ['1112', 'Bank Mandiri',                            'Aset',          3, 'D', false, '1100'],
        ['1113', 'Bank BNI',                                'Aset',          3, 'D', false, '1100'],
        ['1114', 'Bank BSI',                                'Aset',          3, 'D', false, '1100'],
        ['1121', 'Piutang Pasien',                          'Aset',          3, 'D', false, '1100'],
        ['1122', 'Piutang BPJS',                            'Aset',          3, 'D', false, '1100'],
        ['1123', 'Piutang Asuransi',                        'Aset',          3, 'D', false, '1100'],
        ['1129', 'Cadangan Kerugian Piutang',               'Aset',          3, 'K', true,  '1100'],
        ['1131', 'Persediaan Obat',                         'Aset',          3, 'D', false, '1100'],
        ['1132', 'Persediaan BMHP / Consumable',            'Aset',          3, 'D', false, '1100'],
        ['1133', 'Persediaan dalam Perjalanan (In-Transit)','Aset',          3, 'D', false, '1100'],
        ['1141', 'PPN Masukan',                             'Aset',          3, 'D', false, '1100'],
        ['1142', 'PPh Dibayar Dimuka (23/25)',               'Aset',          3, 'D', false, '1100'],
        ['1151', 'Beban Dibayar Dimuka',                    'Aset',          3, 'D', false, '1100'],
        ['1152', 'Uang Muka Pembelian',                     'Aset',          3, 'D', false, '1100'],

        // ASET TETAP
        ['1200', 'ASET TETAP',                              'Aset',          2, 'D', false, '1000'],
        ['1201', 'Tanah',                                   'Aset',          3, 'D', false, '1200'],
        ['1202', 'Bangunan & Gedung',                       'Aset',          3, 'D', false, '1200'],
        ['1203', 'Mesin Hemodialisa (HD)',                  'Aset',          3, 'D', false, '1200'],
        ['1204', 'Instalasi Water Treatment / RO',          'Aset',          3, 'D', false, '1200'],
        ['1205', 'Peralatan Medis Lain',                    'Aset',          3, 'D', false, '1200'],
        ['1206', 'Peralatan Kantor & Inventaris',           'Aset',          3, 'D', false, '1200'],
        ['1207', 'Kendaraan',                               'Aset',          3, 'D', false, '1200'],
        ['1211', 'Akumulasi Penyusutan Bangunan',           'Aset',          3, 'K', true,  '1200'],
        ['1213', 'Akumulasi Penyusutan Mesin HD',           'Aset',          3, 'K', true,  '1200'],
        ['1214', 'Akumulasi Penyusutan Instalasi RO',       'Aset',          3, 'K', true,  '1200'],
        ['1215', 'Akumulasi Penyusutan Peralatan Medis',    'Aset',          3, 'K', true,  '1200'],
        ['1216', 'Akumulasi Penyusutan Peralatan Kantor',   'Aset',          3, 'K', true,  '1200'],
        ['1217', 'Akumulasi Penyusutan Kendaraan',          'Aset',          3, 'K', true,  '1200'],

        // ──────────────────────────────────────────────────
        // 2 — KEWAJIBAN (Kredit)
        // ──────────────────────────────────────────────────
        ['2000', 'KEWAJIBAN',                               'Kewajiban',     1, 'K', false, null],
        ['2100', 'KEWAJIBAN LANCAR',                        'Kewajiban',     2, 'K', false, '2000'],
        ['2101', 'Hutang Usaha (Vendor/PBF)',               'Kewajiban',     3, 'K', false, '2100'],
        ['2102', 'Hutang Bank Jangka Pendek',               'Kewajiban',     3, 'K', false, '2100'],
        ['2111', 'PPN Keluaran',                            'Kewajiban',     3, 'K', false, '2100'],
        ['2112', 'Hutang PPh 21',                           'Kewajiban',     3, 'K', false, '2100'],
        ['2113', 'Hutang PPh 23',                           'Kewajiban',     3, 'K', false, '2100'],
        ['2114', 'Hutang Pajak Lainnya',                    'Kewajiban',     3, 'K', false, '2100'],
        ['2121', 'Pendapatan Diterima Dimuka',              'Kewajiban',     3, 'K', false, '2100'],
        ['2122', 'Beban Yang Masih Harus Dibayar (Akrual)', 'Kewajiban',     3, 'K', false, '2100'],
        ['2131', 'Titipan / Deposit Pasien',                'Kewajiban',     3, 'K', false, '2100'],

        ['2200', 'KEWAJIBAN JANGKA PANJANG',                'Kewajiban',     2, 'K', false, '2000'],
        ['2201', 'Hutang Bank Jangka Panjang',              'Kewajiban',     3, 'K', false, '2200'],
        ['2202', 'Hutang Leasing (mesin HD)',                'Kewajiban',     3, 'K', false, '2200'],

        // ──────────────────────────────────────────────────
        // 3 — MODAL / EKUITAS (Kredit)
        // ──────────────────────────────────────────────────
        ['3000', 'MODAL',                                   'Modal',         1, 'K', false, null],
        ['3101', 'Modal Disetor',                           'Modal',         3, 'K', false, '3000'],
        ['3102', 'Laba Ditahan',                            'Modal',         3, 'K', false, '3000'],
        ['3103', 'Laba/Rugi Tahun Berjalan',                'Modal',         3, 'K', false, '3000'],
        ['3104', 'Prive / Dividen',                         'Modal',         3, 'D', true,  '3000'],
        ['3201', 'Ikhtisar Laba Rugi',                      'Modal',         3, 'K', false, '3000'],

        // ──────────────────────────────────────────────────
        // 4 — PENDAPATAN (Kredit)
        // ──────────────────────────────────────────────────
        ['4000', 'PENDAPATAN',                              'Pendapatan',    1, 'K', false, null],
        ['4101', 'Pendapatan Tindakan HD - BPJS',           'Pendapatan',    3, 'K', false, '4000'],
        ['4102', 'Pendapatan Tindakan HD - Swasta/Umum',    'Pendapatan',    3, 'K', false, '4000'],
        ['4103', 'Pendapatan Tindakan HD - Asuransi',       'Pendapatan',    3, 'K', false, '4000'],
        ['4201', 'Pendapatan Obat & BMHP',                  'Pendapatan',    3, 'K', false, '4000'],
        ['4202', 'Pendapatan Laboratorium',                 'Pendapatan',    3, 'K', false, '4000'],
        ['4301', 'Pendapatan Lain-lain',                    'Pendapatan',    3, 'K', false, '4000'],
        ['4901', 'Retur & Potongan Penjualan',              'Pendapatan',    3, 'D', true,  '4000'],

        // ──────────────────────────────────────────────────
        // 5 — HARGA POKOK / HPP (Debit)
        // ──────────────────────────────────────────────────
        ['5000', 'HARGA POKOK',                             'HPP',           1, 'D', false, null],
        ['5101', 'HPP Obat & BMHP',                         'HPP',           3, 'D', false, '5000'],
        ['5102', 'HPP Consumable HD',                       'HPP',           3, 'D', false, '5000'],
        ['5103', 'Beban Cairan Dialisat / Concentrate',     'HPP',           3, 'D', false, '5000'],

        // ──────────────────────────────────────────────────
        // 6 — BEBAN OPERASIONAL (Debit)
        // ──────────────────────────────────────────────────
        ['6000', 'BEBAN OPERASIONAL',                       'Beban',         1, 'D', false, null],
        ['6101', 'Beban Gaji & Tunjangan',                  'Beban',         3, 'D', false, '6000'],
        ['6102', 'Beban Jasa Medis (Dokter/Perawat)',        'Beban',         3, 'D', false, '6000'],
        ['6111', 'Beban Listrik & Air',                     'Beban',         3, 'D', false, '6000'],
        ['6112', 'Beban Telepon & Internet',                'Beban',         3, 'D', false, '6000'],
        ['6113', 'Beban Sewa',                              'Beban',         3, 'D', false, '6000'],
        ['6114', 'Beban Pemeliharaan Mesin HD',             'Beban',         3, 'D', false, '6000'],
        ['6115', 'Beban Pemeliharaan Gedung & Kendaraan',   'Beban',         3, 'D', false, '6000'],
        ['6121', 'Beban Penyusutan',                        'Beban',         3, 'D', false, '6000'],
        ['6131', 'Beban ATK & Rumah Tangga',                'Beban',         3, 'D', false, '6000'],
        ['6132', 'Beban Transport & Pengiriman',            'Beban',         3, 'D', false, '6000'],
        ['6141', 'Beban Administrasi Bank',                 'Beban',         3, 'D', false, '6000'],
        ['6151', 'Beban Kerugian Piutang',                  'Beban',         3, 'D', false, '6000'],
        ['6191', 'Beban Operasional Lainnya',               'Beban',         3, 'D', false, '6000'],

        // ──────────────────────────────────────────────────
        // 7 — PENDAPATAN & BEBAN NON-OPERASIONAL
        // ──────────────────────────────────────────────────
        ['7000', 'NON-OPERASIONAL',                         'NonOperasional',1, 'D', false, null],
        ['7101', 'Pendapatan Bunga',                        'NonOperasional',3, 'K', false, '7000'],
        ['7201', 'Beban Bunga',                             'NonOperasional',3, 'D', false, '7000'],
        ['7202', 'Beban Pajak Penghasilan Badan',           'NonOperasional',3, 'D', false, '7000'],
        ['7301', 'Laba/Rugi Pelepasan Aset Tetap',          'NonOperasional',3, 'D', false, '7000'],
    ];

    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        $this->command->info('Menanam data COA...');

        // Tahap 1: Insert/update semua akun tanpa parent dulu (untuk menghindari FK error)
        $inserted  = 0;
        $updated   = 0;
        $idByKode  = [];

        foreach ($this->accounts as $data) {
            [$kode, $nama, $tipe, $level, $saldoNormal, $isKontra, $parentKode] = $data;

            $coa = Coa::updateOrCreate(
                ['kode_akun' => $kode],
                [
                    'nama_akun'    => $nama,
                    'tipe'         => $tipe,
                    'level'        => $level,
                    'saldo_normal' => $saldoNormal,
                    'is_kontra'    => $isKontra,
                    'aktif'        => true,
                ]
            );

            // Catat ID setiap akun untuk resolusi parent_id
            $idByKode[$kode] = $coa->id;

            if ($coa->wasRecentlyCreated) {
                $inserted++;
            } else {
                $updated++;
            }
        }

        // Tahap 2: Update parent_id setelah semua akun ada di DB
        foreach ($this->accounts as $data) {
            [$kode, , , , , , $parentKode] = $data;

            if ($parentKode !== null && isset($idByKode[$parentKode])) {
                Coa::where('kode_akun', $kode)
                    ->update(['parent_id' => $idByKode[$parentKode]]);
            }
        }

        $this->command->info("COA selesai: {$inserted} baru, {$updated} diperbarui. Total: " . Coa::count() . ' akun.');
    }
}
