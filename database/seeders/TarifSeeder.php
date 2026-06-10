<?php

namespace Database\Seeders;

use App\Models\Cabang;
use App\Models\Coa;
use App\Models\Tarif;
use Illuminate\Database\Seeder;

/**
 * Seeder: Tarif tindakan HD per jaminan per cabang.
 *
 * Tarif standar DJMU per jaminan:
 * - BPJS     : Rp 833.000 per sesi HD
 * - Swasta   : Rp 400.000 per sesi HD
 * - Asuransi : Rp 350.000 per sesi HD
 *
 * Seed untuk semua cabang aktif. Seeder idempoten.
 */
class TarifSeeder extends Seeder
{
    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        $this->command->info('Menanam data tarif tindakan HD...');

        // Ambil COA pendapatan per jaminan
        $coaBpjs      = Coa::where('kode_akun', '4101')->value('id');
        $coaSwasta    = Coa::where('kode_akun', '4102')->value('id');
        $coaAsuransi  = Coa::where('kode_akun', '4103')->value('id');

        if (! $coaBpjs || ! $coaSwasta || ! $coaAsuransi) {
            $this->command->warn('COA pendapatan HD belum ada (4101/4102/4103). Jalankan CoaSeeder dulu.');
            return;
        }

        // Tarif standar per jaminan (berlaku semua cabang, cabang_id = NULL)
        $tarifStandar = [
            [
                'jenis'             => 'Tindakan',
                'jaminan'           => 'BPJS',
                'kode'              => 'HD-BPJS',
                'nama'              => 'Tindakan Hemodialisa - BPJS',
                'tarif'             => 833000.00,
                'cabang_id'         => null,
                'coa_pendapatan_id' => $coaBpjs,
                'berlaku_mulai'     => '2026-01-01',
                'aktif'             => true,
            ],
            [
                'jenis'             => 'Tindakan',
                'jaminan'           => 'Swasta',
                'kode'              => 'HD-SWT',
                'nama'              => 'Tindakan Hemodialisa - Swasta/Umum',
                'tarif'             => 400000.00,
                'cabang_id'         => null,
                'coa_pendapatan_id' => $coaSwasta,
                'berlaku_mulai'     => '2026-01-01',
                'aktif'             => true,
            ],
            [
                'jenis'             => 'Tindakan',
                'jaminan'           => 'Asuransi',
                'kode'              => 'HD-ASR',
                'nama'              => 'Tindakan Hemodialisa - Asuransi',
                'tarif'             => 350000.00,
                'cabang_id'         => null,
                'coa_pendapatan_id' => $coaAsuransi,
                'berlaku_mulai'     => '2026-01-01',
                'aktif'             => true,
            ],
        ];

        // Seed tarif standar (berlaku semua cabang)
        $inserted = 0;
        $updated  = 0;

        foreach ($tarifStandar as $data) {
            $tarif = Tarif::updateOrCreate(
                [
                    'kode'      => $data['kode'],
                    'cabang_id' => null,
                ],
                $data
            );

            if ($tarif->wasRecentlyCreated) {
                $inserted++;
                $this->command->line("  + Tarif baru (semua cabang): {$data['kode']} - Rp " . number_format($data['tarif'], 0, ',', '.'));
            } else {
                $updated++;
                $this->command->line("  ~ Tarif diperbarui: {$data['kode']}");
            }
        }

        // Seed tarif khusus untuk cabang KMNU (contoh tarif spesifik cabang)
        $cabangKmnu = Cabang::where('kode', 'KMNU')->first();

        if ($cabangKmnu) {
            $tarifKmnu = [
                [
                    'jenis'             => 'Tindakan',
                    'jaminan'           => 'BPJS',
                    'kode'              => 'HD-BPJS-KMNU',
                    'nama'              => 'Tindakan HD BPJS - KMNU',
                    'tarif'             => 833000.00,
                    'cabang_id'         => $cabangKmnu->id,
                    'coa_pendapatan_id' => $coaBpjs,
                    'berlaku_mulai'     => '2026-01-01',
                    'aktif'             => true,
                ],
                [
                    'jenis'             => 'Tindakan',
                    'jaminan'           => 'Swasta',
                    'kode'              => 'HD-SWT-KMNU',
                    'nama'              => 'Tindakan HD Swasta - KMNU',
                    'tarif'             => 450000.00,  // Tarif lebih tinggi untuk KMNU
                    'cabang_id'         => $cabangKmnu->id,
                    'coa_pendapatan_id' => $coaSwasta,
                    'berlaku_mulai'     => '2026-01-01',
                    'aktif'             => true,
                ],
                [
                    'jenis'             => 'Tindakan',
                    'jaminan'           => 'Asuransi',
                    'kode'              => 'HD-ASR-KMNU',
                    'nama'              => 'Tindakan HD Asuransi - KMNU',
                    'tarif'             => 380000.00,
                    'cabang_id'         => $cabangKmnu->id,
                    'coa_pendapatan_id' => $coaAsuransi,
                    'berlaku_mulai'     => '2026-01-01',
                    'aktif'             => true,
                ],
            ];

            foreach ($tarifKmnu as $data) {
                $tarif = Tarif::updateOrCreate(
                    [
                        'kode'      => $data['kode'],
                        'cabang_id' => $cabangKmnu->id,
                    ],
                    $data
                );

                if ($tarif->wasRecentlyCreated) {
                    $inserted++;
                    $this->command->line("  + Tarif baru (KMNU): {$data['kode']} - Rp " . number_format($data['tarif'], 0, ',', '.'));
                } else {
                    $updated++;
                    $this->command->line("  ~ Tarif diperbarui (KMNU): {$data['kode']}");
                }
            }
        } else {
            $this->command->warn('Cabang KMNU tidak ditemukan. Tarif spesifik KMNU dilewati.');
        }

        $this->command->info("Tarif selesai: {$inserted} baru, {$updated} diperbarui.");
    }
}
