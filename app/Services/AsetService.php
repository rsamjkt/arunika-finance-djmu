<?php

namespace App\Services;

use App\Models\AsetTetap;
use App\Models\Cabang;
use App\Models\Coa;
use App\Models\PenyusutanLog;
use Illuminate\Support\Facades\DB;

/**
 * AsetService — manajemen Aset Tetap & Penyusutan.
 *
 * Semua operasi yang menghasilkan jurnal harus melalui JurnalService.
 * Setiap write dalam satu DB::transaction() atomik.
 */
class AsetService
{
    public function __construct(
        private readonly JurnalService $jurnalService
    ) {}

    // ──────────────────────────────────────────────────────────────────────
    // Perolehan Aset Tetap — J-30
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Catat perolehan aset tetap.
     *
     * J-30: (D) COA Aset / (K) Kas/Bank atau Hutang
     *
     * @param  array{
     *   kode: string, nama: string, kategori: string, cabang_id: int,
     *   tgl_perolehan: string, harga_perolehan: float, nilai_residu: float,
     *   umur_ekonomis_bulan: int, metode: string,
     *   coa_aset_id: int, coa_akum_penyusutan_id: int, coa_beban_penyusutan_id: int,
     *   coa_kredit_id: int,   -- COA kredit perolehan: Kas/Bank/Hutang
     *   keterangan?: string
     * } $data
     */
    public function catatPerolehan(array $data, int $userId): AsetTetap
    {
        return DB::transaction(function () use ($data, $userId) {
            // ── Buat record aset ────────────────────────────────────────
            $aset = AsetTetap::create([
                'kode'                      => $data['kode'],
                'nama'                      => $data['nama'],
                'kategori'                  => $data['kategori'],
                'cabang_id'                 => $data['cabang_id'],
                'tgl_perolehan'             => $data['tgl_perolehan'],
                'harga_perolehan'           => $data['harga_perolehan'],
                'nilai_residu'              => $data['nilai_residu'] ?? 0,
                'umur_ekonomis_bulan'       => $data['umur_ekonomis_bulan'],
                'metode'                    => $data['metode'] ?? 'garis_lurus',
                'coa_aset_id'               => $data['coa_aset_id'],
                'coa_akum_penyusutan_id'    => $data['coa_akum_penyusutan_id'],
                'coa_beban_penyusutan_id'   => $data['coa_beban_penyusutan_id'],
                'status'                    => 'aktif',
                'created_by'                => $userId,
                'updated_by'                => $userId,
            ]);

            // ── Posting J-30: (D) Aset / (K) Sumber Dana ───────────────
            $keterangan = $data['keterangan'] ?? "Perolehan aset [{$aset->kode}] {$aset->nama}";

            $jurnal = $this->jurnalService->posting(
                [
                    'tgl'        => $data['tgl_perolehan'],
                    'cabang_id'  => $data['cabang_id'],
                    'deskripsi'  => $keterangan,
                    'tipe'       => 'umum',
                    'sumber'     => 'otomatis',
                    'ref_type'   => 'aset_tetap',
                    'ref_id'     => $aset->id,
                ],
                [
                    [
                        'coa_id' => $data['coa_aset_id'],
                        'debit'  => $data['harga_perolehan'],
                        'kredit' => 0,
                        'memo'   => "J-30 Perolehan: {$aset->kode} {$aset->nama}",
                    ],
                    [
                        'coa_id' => $data['coa_kredit_id'],
                        'debit'  => 0,
                        'kredit' => $data['harga_perolehan'],
                        'memo'   => "J-30 Sumber dana perolehan: {$aset->kode}",
                    ],
                ],
                $userId
            );

            // Simpan referensi jurnal perolehan ke aset
            $aset->update(['jurnal_perolehan_id' => $jurnal->id]);

            return $aset->fresh();
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // Penyusutan Bulanan — J-31 (IDEMPOTEN)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Jalankan penyusutan bulanan untuk SEMUA aset aktif.
     *
     * J-31: (D) 6121 Beban Penyusutan / (K) 121x Akumulasi Penyusutan
     *
     * IDEMPOTEN: skip aset yang sudah punya log untuk periode yang sama.
     * Satu jurnal per aset (per cabang).
     *
     * @param  int  $bulan   1-12
     * @param  int  $tahun   mis: 2026
     * @return array{ diproses: int, diskip: int, gagal: int, detail: array }
     */
    public function jalankanPenyusutanBulanan(int $bulan, int $tahun, ?int $userId = null): array
    {
        $userId   = $userId ?? auth()->id();
        $hasil    = ['diproses' => 0, 'diskip' => 0, 'gagal' => 0, 'detail' => []];

        // Semua aset aktif yang umur ekonomisnya belum habis
        $asetAktif = AsetTetap::where('status', 'aktif')
            ->with(['coaBebanPenyusutan', 'coaAkumPenyusutan'])
            ->get();

        foreach ($asetAktif as $aset) {
            // Idempoten: cek apakah sudah ada log untuk periode ini
            $sudahAda = PenyusutanLog::where('aset_id', $aset->id)
                ->where('periode_bulan', $bulan)
                ->where('periode_tahun', $tahun)
                ->exists();

            if ($sudahAda) {
                $hasil['diskip']++;
                $hasil['detail'][] = [
                    'aset_kode' => $aset->kode,
                    'status'    => 'skip',
                    'pesan'     => "Sudah ada log penyusutan {$bulan}/{$tahun}",
                ];
                continue;
            }

            // Cek apakah umur ekonomis sudah habis
            $jumlahBulanTersusut = $aset->jumlahBulanTersusut();
            if ($jumlahBulanTersusut >= $aset->umur_ekonomis_bulan) {
                $hasil['diskip']++;
                $hasil['detail'][] = [
                    'aset_kode' => $aset->kode,
                    'status'    => 'skip',
                    'pesan'     => 'Umur ekonomis sudah habis',
                ];
                continue;
            }

            try {
                DB::transaction(function () use ($aset, $bulan, $tahun, $userId, &$hasil) {
                    $nilaiPenyusutan = (float) $aset->penyusutan_per_bulan;

                    // Hitung akumulasi s.d. periode ini
                    $akumulasiSebelumnya = (float) PenyusutanLog::where('aset_id', $aset->id)->sum('nilai_penyusutan');
                    $akumulasiBaru       = $akumulasiSebelumnya + $nilaiPenyusutan;
                    $nilaiBuku           = (float) $aset->harga_perolehan - $akumulasiBaru;

                    // Tanggal akhir bulan untuk tgl jurnal
                    $tglJurnal = date('Y-m-d', mktime(0, 0, 0, $bulan + 1, 0, $tahun));

                    // Posting J-31: (D) Beban Penyusutan / (K) Akumulasi Penyusutan
                    $jurnal = $this->jurnalService->posting(
                        [
                            'tgl'       => $tglJurnal,
                            'cabang_id' => $aset->cabang_id,
                            'deskripsi' => "J-31 Penyusutan {$aset->kode} {$aset->nama} {$bulan}/{$tahun}",
                            'tipe'      => 'penyesuaian',
                            'sumber'    => 'otomatis',
                            'ref_type'  => 'aset_tetap',
                            'ref_id'    => $aset->id,
                        ],
                        [
                            [
                                'coa_id' => $aset->coa_beban_penyusutan_id,
                                'debit'  => $nilaiPenyusutan,
                                'kredit' => 0,
                                'memo'   => "Beban penyusutan {$aset->kode} {$bulan}/{$tahun}",
                            ],
                            [
                                'coa_id' => $aset->coa_akum_penyusutan_id,
                                'debit'  => 0,
                                'kredit' => $nilaiPenyusutan,
                                'memo'   => "Akum. penyusutan {$aset->kode} {$bulan}/{$tahun}",
                            ],
                        ],
                        $userId
                    );

                    // Catat ke penyusutan_log
                    PenyusutanLog::create([
                        'aset_id'         => $aset->id,
                        'periode_bulan'   => $bulan,
                        'periode_tahun'   => $tahun,
                        'nilai_penyusutan'=> $nilaiPenyusutan,
                        'akumulasi'       => $akumulasiBaru,
                        'nilai_buku'      => $nilaiBuku,
                        'jurnal_id'       => $jurnal->id,
                        'user_id'         => $userId,
                    ]);

                    $hasil['diproses']++;
                    $hasil['detail'][] = [
                        'aset_kode'       => $aset->kode,
                        'status'          => 'sukses',
                        'nilai_penyusutan'=> $nilaiPenyusutan,
                        'nilai_buku'      => $nilaiBuku,
                    ];
                });
            } catch (\Throwable $e) {
                $hasil['gagal']++;
                $hasil['detail'][] = [
                    'aset_kode' => $aset->kode,
                    'status'    => 'gagal',
                    'pesan'     => $e->getMessage(),
                ];
            }
        }

        return $hasil;
    }
}
