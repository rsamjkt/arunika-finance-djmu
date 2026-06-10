<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Seeder: Parameter sistem aplikasi DJMU Finance.
 *
 * Menanam setting konfigurasi default:
 * - ppn_persen         = 11 (PPN 11%)
 * - pph23_persen       = 2 (PPh 23 sebesar 2%)
 * - batas_approval_po  = 5000000 (PO di atas Rp 5 juta butuh approval)
 * - metode_hpp         = moving_average (metode perhitungan HPP persediaan)
 *
 * Seeder idempoten — aman dijalankan berulang kali.
 */
class SettingSeeder extends Seeder
{
    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        $this->command->info('Menanam parameter sistem (setting)...');

        $settings = [
            // ── Pajak ────────────────────────────────────────────────────────
            [
                'key'         => 'ppn_persen',
                'value'       => '11',
                'grup'        => 'pajak',
                'keterangan'  => 'Persentase PPN (Pajak Pertambahan Nilai) dalam persen. Default: 11%',
            ],
            [
                'key'         => 'pph23_persen',
                'value'       => '2',
                'grup'        => 'pajak',
                'keterangan'  => 'Persentase pemotongan PPh 23 atas jasa/sewa dalam persen. Default: 2%',
            ],
            [
                'key'         => 'pph21_persen',
                'value'       => '5',
                'grup'        => 'pajak',
                'keterangan'  => 'Persentase pemotongan PPh 21 atas gaji/honor dalam persen. Default: 5%',
            ],

            // ── Pembelian / PO ───────────────────────────────────────────────
            [
                'key'         => 'batas_approval_po',
                'value'       => '5000000',
                'grup'        => 'pembelian',
                'keterangan'  => 'Nilai PO di atas angka ini memerlukan persetujuan (approval). Dalam rupiah.',
            ],
            [
                'key'         => 'term_pembayaran_default_hari',
                'value'       => '30',
                'grup'        => 'pembelian',
                'keterangan'  => 'Jangka waktu pembayaran vendor default jika tidak ditentukan di master vendor. Dalam hari.',
            ],

            // ── Persediaan / HPP ─────────────────────────────────────────────
            [
                'key'         => 'metode_hpp',
                'value'       => 'moving_average',
                'grup'        => 'persediaan',
                'keterangan'  => 'Metode perhitungan HPP persediaan. Pilihan: moving_average | fifo',
            ],

            // ── Akuntansi ────────────────────────────────────────────────────
            [
                'key'         => 'tahun_buku',
                'value'       => '2026',
                'grup'        => 'akuntansi',
                'keterangan'  => 'Tahun buku aktif saat ini.',
            ],
            [
                'key'         => 'tanggal_awal_operasional',
                'value'       => '2026-01-01',
                'grup'        => 'akuntansi',
                'keterangan'  => 'Tanggal mulai operasional sistem keuangan DJMU Finance.',
            ],

            // ── Notifikasi ───────────────────────────────────────────────────
            [
                'key'         => 'email_notif_approval',
                'value'       => '',
                'grup'        => 'notifikasi',
                'keterangan'  => 'Email tujuan notifikasi approval PO. Kosong = nonaktif.',
            ],
        ];

        $inserted = 0;
        $updated  = 0;

        foreach ($settings as $data) {
            $setting = Setting::updateOrCreate(
                ['key' => $data['key']],
                $data
            );

            if ($setting->wasRecentlyCreated) {
                $inserted++;
                $this->command->line("  + Setting baru: [{$data['key']}] = {$data['value']}");
            } else {
                $updated++;
                $this->command->line("  ~ Setting ada: [{$data['key']}] (tidak diubah)");
            }
        }

        $this->command->info("Setting selesai: {$inserted} baru, {$updated} sudah ada.");
    }
}
