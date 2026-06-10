<?php

namespace App\Services;

use App\Models\Cabang;
use App\Models\RekonsiliasiLog;
use App\Models\SyncLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * KhanzaService — integrasi READ-ONLY dengan database Khanza.
 *
 * PENTING: Service ini TIDAK menulis ke database Khanza.
 * Hanya SELECT. Semua mutasi data ada di DB aplikasi (arunika_*).
 *
 * Mode mock: set KHANZA_MODE=mock di .env untuk development
 * tanpa koneksi Khanza aktual.
 */
class KhanzaService
{
    // ──────────────────────────────────────────────────────────────────────
    // Sync Tindakan HD
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Sync tindakan HD dari satu cabang Khanza.
     *
     * READ-ONLY dari DB Khanza. Simpan hasil rekonsiliasi ke arunika_rekonsiliasi_log.
     *
     * @param  Cabang  $cabang   Cabang dengan sumber_data='khanza' dan khanza_connection terisi
     * @param  string  $periode  Format YYYY-MM
     * @return array{ cocok: int, selisih: int, tidak_ada: int }
     */
    public function syncTindakan(Cabang $cabang, string $periode): array
    {
        if (env('KHANZA_MODE') === 'mock') {
            return $this->mockSyncTindakan($cabang, $periode);
        }

        if (empty($cabang->khanza_connection)) {
            throw new \DomainException("Cabang [{$cabang->kode}] tidak memiliki khanza_connection.");
        }

        $syncLog = SyncLog::create([
            'cabang_id'          => $cabang->id,
            'khanza_connection'  => $cabang->khanza_connection,
            'jenis'              => 'tindakan',
            'mulai'              => now(),
            'status'             => 'sukses',
        ]);

        try {
            // Ambil data tindakan HD dari Khanza (SELECT-ONLY)
            [$tahun, $bulan] = explode('-', $periode);

            $tindakanKhanza = DB::connection($cabang->khanza_connection)
                ->table('regperiksa as r')
                ->join('kamar_inap as ki', 'r.no_rawat', '=', 'ki.no_rawat')
                ->selectRaw('
                    COUNT(*) as jml_tindakan,
                    SUM(r.biaya_rawat) as total_biaya
                ')
                ->whereYear('r.tgl_registrasi', $tahun)
                ->whereMonth('r.tgl_registrasi', $bulan)
                ->first();

            // Bandingkan dengan data aplikasi
            $nilaiKhanza = (float) ($tindakanKhanza->total_biaya ?? 0);
            $nilaiApp    = $this->hitungNilaiTindakanApp($cabang->id, $periode);
            $selisih     = $nilaiApp - $nilaiKhanza;

            $statusRekons = match (true) {
                abs($selisih) < 0.01        => 'cocok',
                $nilaiKhanza == 0           => 'tidak_ada',
                default                     => 'selisih',
            };

            RekonsiliasiLog::create([
                'jenis'         => 'tindakan',
                'periode'       => $periode,
                'cabang_id'     => $cabang->id,
                'nilai_app'     => $nilaiApp,
                'nilai_khanza'  => $nilaiKhanza,
                'selisih'       => $selisih,
                'status'        => $statusRekons,
                'catatan'       => "Sync otomatis {$periode}",
            ]);

            $syncLog->update([
                'selesai'  => now(),
                'jml_data' => (int) ($tindakanKhanza->jml_tindakan ?? 0),
                'status'   => 'sukses',
            ]);

            return [
                'cocok'     => $statusRekons === 'cocok' ? 1 : 0,
                'selisih'   => $statusRekons === 'selisih' ? 1 : 0,
                'tidak_ada' => $statusRekons === 'tidak_ada' ? 1 : 0,
            ];

        } catch (\Throwable $e) {
            $syncLog->update([
                'selesai' => now(),
                'status'  => 'gagal',
                'pesan'   => $e->getMessage(),
            ]);

            Log::error("KhanzaService::syncTindakan gagal [{$cabang->kode}] {$periode}: " . $e->getMessage());

            throw $e;
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // Ambil Data Pasien dari Khanza
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Dapatkan data pasien dari Khanza (READ-ONLY).
     *
     * @param  Cabang  $cabang
     * @param  string  $noRkmMedis
     * @return object|null
     */
    public function getPasien(Cabang $cabang, string $noRkmMedis): ?object
    {
        if (env('KHANZA_MODE') === 'mock') {
            return $this->mockGetPasien($noRkmMedis);
        }

        if (empty($cabang->khanza_connection)) {
            return null;
        }

        return DB::connection($cabang->khanza_connection)
            ->table('pasien')
            ->where('no_rkm_medis', $noRkmMedis)
            ->first();
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper Private
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Hitung total nilai tindakan HD di DB aplikasi untuk satu cabang + periode.
     */
    private function hitungNilaiTindakanApp(int $cabangId, string $periode): float
    {
        [$tahun, $bulan] = explode('-', $periode);

        return (float) DB::table('arunika_kasir_harian')
            ->where('cabang_id', $cabangId)
            ->where('status', 'final')
            ->whereYear('tgl', $tahun)
            ->whereMonth('tgl', $bulan)
            ->sum('tarif');
    }

    // ──────────────────────────────────────────────────────────────────────
    // Mock untuk development (KHANZA_MODE=mock)
    // ──────────────────────────────────────────────────────────────────────

    private function mockSyncTindakan(Cabang $cabang, string $periode): array
    {
        $syncLog = SyncLog::create([
            'cabang_id'          => $cabang->id,
            'khanza_connection'  => 'mock',
            'jenis'              => 'tindakan',
            'mulai'              => now(),
            'selesai'            => now(),
            'jml_data'           => 10,
            'status'             => 'sukses',
            'pesan'              => 'Mock mode — tidak ada koneksi Khanza aktual',
        ]);

        // Buat log rekonsiliasi mock
        RekonsiliasiLog::create([
            'jenis'        => 'tindakan',
            'periode'      => $periode,
            'cabang_id'    => $cabang->id,
            'nilai_app'    => 8330000.00,
            'nilai_khanza' => 8330000.00,
            'selisih'      => 0.00,
            'status'       => 'cocok',
            'catatan'      => '[MOCK] Data simulasi — aktifkan koneksi Khanza untuk data nyata',
        ]);

        return ['cocok' => 1, 'selisih' => 0, 'tidak_ada' => 0];
    }

    private function mockGetPasien(string $noRkmMedis): object
    {
        return (object) [
            'no_rkm_medis'  => $noRkmMedis,
            'nm_pasien'     => '[MOCK] Pasien ' . $noRkmMedis,
            'alamat'        => 'Alamat Mock',
            'jenis_kelamin' => 'L',
            'tgl_lahir'     => '1980-01-01',
        ];
    }
}
