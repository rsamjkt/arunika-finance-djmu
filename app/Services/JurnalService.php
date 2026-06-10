<?php

namespace App\Services;

use App\Models\ClosingPeriode;
use App\Models\Coa;
use App\Models\Jurnal;
use Illuminate\Support\Facades\DB;

/**
 * JurnalService — inti mesin akuntansi double-entry DJMU Finance.
 *
 * Semua posting jurnal WAJIB lewat service ini.
 * Modul lain (kasir, pembelian, persediaan, aset, pajak) TIDAK boleh
 * insert ke arunika_jurnal / arunika_jurnal_detail secara langsung.
 *
 * Prinsip:
 * - Σdebit = Σkredit (validasi keras — throw DomainException)
 * - Tolak posting ke periode Closed (kecuali tipe penutup/pembuka)
 * - Minimal 2 baris detail
 * - Semua dalam DB::transaction() atomik
 * - Void via jurnal balik (reversal), bukan delete
 */
class JurnalService
{
    /**
     * Posting jurnal baru (double-entry).
     *
     * Validasi wajib:
     * - Σdebit = Σkredit (hard error, bukan warning)
     * - Periode tidak Closed (kecuali tipe penutup/pembuka)
     * - Minimal 2 baris detail
     * - Semua coa_id valid dan aktif
     *
     * @param  array  $header   ['tgl', 'cabang_id', 'deskripsi', 'tipe', 'sumber', 'ref_type', 'ref_id']
     * @param  array  $details  [['coa_id', 'debit', 'kredit', 'memo'], ...]
     * @param  int|null  $userId  User yang memposting (null = ambil dari auth)
     * @return Jurnal  Jurnal yang berhasil diposting
     *
     * @throws \DomainException  Bila jurnal tidak balance atau periode sudah Closed
     * @throws \InvalidArgumentException  Bila data tidak valid
     */
    public function posting(array $header, array $details, ?int $userId = null): Jurnal
    {
        // ── Validasi awal (sebelum masuk transaksi) ─────────────────────
        $this->validasiDetail($details);
        $this->validasiBalance($details);

        $tipe = $header['tipe'] ?? 'umum';
        $this->validasiPeriode($header['tgl'], $tipe);

        // ── Validasi COA (aktif dan ada) ──────────────────────────────
        $coaIds = array_column($details, 'coa_id');
        $this->validasiCoa($coaIds);

        // ── Simpan dalam satu transaksi DB atomik ─────────────────────
        return DB::transaction(function () use ($header, $details, $userId, $tipe) {
            $resolvedUserId = $userId ?? auth()->id();

            // Buat header jurnal
            $jurnal = Jurnal::create([
                'no_jurnal'  => $this->generateNoJurnal($header['tgl']),
                'tgl'        => $header['tgl'],
                'cabang_id'  => $header['cabang_id'],
                'deskripsi'  => $header['deskripsi'],
                'tipe'       => $tipe,
                'sumber'     => $header['sumber'] ?? 'manual',
                'ref_type'   => $header['ref_type'] ?? null,
                'ref_id'     => $header['ref_id'] ?? null,
                'status'     => 'posted',
                'user_id'    => $resolvedUserId,
                'created_by' => $resolvedUserId,
                'updated_by' => $resolvedUserId,
            ]);

            // Buat baris detail debit/kredit
            foreach ($details as $baris) {
                $jurnal->details()->create([
                    'coa_id' => $baris['coa_id'],
                    'debit'  => (float) ($baris['debit'] ?? 0),
                    'kredit' => (float) ($baris['kredit'] ?? 0),
                    'memo'   => $baris['memo'] ?? null,
                ]);
            }

            return $jurnal->load('details');
        });
    }

    /**
     * Void jurnal = buat jurnal balik (reversing journal).
     *
     * Jurnal asli di-update status menjadi 'void'.
     * Jurnal baru (reversal) dibuat dengan debit↔kredit dibalik.
     * Void TIDAK menghapus jurnal asli — audit trail tetap terjaga.
     *
     * @param  Jurnal  $jurnal   Jurnal yang akan di-void
     * @param  string  $alasan   Alasan void untuk memo reversal
     * @param  int|null  $userId
     * @return Jurnal  Jurnal reversal yang baru dibuat
     *
     * @throws \DomainException  Bila jurnal sudah berstatus void
     */
    public function void(Jurnal $jurnal, string $alasan = '', ?int $userId = null): Jurnal
    {
        // Cek apakah jurnal sudah di-void
        if ($jurnal->status === 'void') {
            throw new \DomainException("Jurnal [{$jurnal->no_jurnal}] sudah berstatus void, tidak bisa di-void ulang.");
        }

        // Muat detail bila belum ter-load
        $jurnal->loadMissing('details');

        // Balik debit↔kredit untuk reversal
        $detailBalik = $jurnal->details->map(function ($baris) {
            return [
                'coa_id' => $baris->coa_id,
                'debit'  => (float) $baris->kredit,   // debit jadi kredit
                'kredit' => (float) $baris->debit,    // kredit jadi debit
                'memo'   => 'Reversal: ' . ($baris->memo ?? ''),
            ];
        })->all();

        return DB::transaction(function () use ($jurnal, $detailBalik, $alasan, $userId) {
            // Posting jurnal balik
            $deskripsiReversal = 'Koreksi/Void ' . $jurnal->no_jurnal
                . ($alasan ? ' — ' . $alasan : '');

            $jurnalBalik = $this->posting(
                [
                    'tgl'        => now()->toDateString(),
                    'cabang_id'  => $jurnal->cabang_id,
                    'deskripsi'  => $deskripsiReversal,
                    'tipe'       => 'koreksi',
                    'sumber'     => 'otomatis',
                    'ref_type'   => $jurnal->ref_type,
                    'ref_id'     => $jurnal->ref_id,
                ],
                $detailBalik,
                $userId
            );

            // Tandai jurnal asli sebagai void
            $jurnal->update(['status' => 'void', 'updated_by' => $userId ?? auth()->id()]);

            // Tandai jurnal reversal sebagai pembalik jurnal asli
            $jurnalBalik->update(['reversal_of' => $jurnal->id]);

            return $jurnalBalik;
        });
    }

    /**
     * Generate nomor jurnal berikutnya: JRN-YYYYMM-NNNN.
     *
     * Format: JRN-202606-0001
     * Nomor urut per bulan, mulai dari 0001, pakai DB lock untuk hindari race condition.
     *
     * @param  string  $tgl  Format YYYY-MM-DD
     * @return string  Nomor jurnal baru
     */
    protected function generateNoJurnal(string $tgl): string
    {
        $periode = date('Ym', strtotime($tgl));  // mis: 202606

        // Cari nomor urut terakhir di bulan yang sama dengan locking
        $terakhir = Jurnal::where('no_jurnal', 'like', "JRN-{$periode}-%")
            ->lockForUpdate()
            ->orderByDesc('no_jurnal')
            ->value('no_jurnal');

        if ($terakhir) {
            // Ambil 4 digit terakhir dan tambahkan 1
            $urutTerakhir = (int) substr($terakhir, -4);
            $urutBaru     = $urutTerakhir + 1;
        } else {
            $urutBaru = 1;
        }

        return sprintf('JRN-%s-%04d', $periode, $urutBaru);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Method Validasi Private
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Validasi kelengkapan array detail.
     *
     * @throws \InvalidArgumentException
     */
    private function validasiDetail(array $details): void
    {
        if (count($details) < 2) {
            throw new \InvalidArgumentException(
                'Jurnal harus memiliki minimal 2 baris detail (debit dan kredit).'
            );
        }

        foreach ($details as $idx => $baris) {
            if (empty($baris['coa_id'])) {
                throw new \InvalidArgumentException(
                    "Baris ke-" . ($idx + 1) . ": coa_id wajib diisi."
                );
            }

            $debit  = (float) ($baris['debit'] ?? 0);
            $kredit = (float) ($baris['kredit'] ?? 0);

            if ($debit < 0 || $kredit < 0) {
                throw new \InvalidArgumentException(
                    "Baris ke-" . ($idx + 1) . ": nilai debit/kredit tidak boleh negatif."
                );
            }
        }
    }

    /**
     * Validasi balance: Σdebit harus = Σkredit.
     * Ini adalah aturan fundamental double-entry — tidak ada toleransi.
     *
     * @throws \DomainException
     */
    private function validasiBalance(array $details): void
    {
        $totalDebit  = round(array_sum(array_column($details, 'debit')), 2);
        $totalKredit = round(array_sum(array_column($details, 'kredit')), 2);

        if ($totalDebit !== $totalKredit) {
            throw new \DomainException(
                "Jurnal tidak seimbang: total debit Rp " . number_format($totalDebit, 2)
                . " ≠ total kredit Rp " . number_format($totalKredit, 2)
                . ". Selisih: Rp " . number_format(abs($totalDebit - $totalKredit), 2)
            );
        }

        if ($totalDebit <= 0) {
            throw new \DomainException(
                'Jurnal tidak valid: total debit/kredit harus lebih dari 0.'
            );
        }
    }

    /**
     * Validasi apakah periode masih terbuka untuk posting.
     * Tipe 'penutup' dan 'pembuka' dikecualikan dari cek ini.
     *
     * @throws \DomainException
     */
    private function validasiPeriode(string $tgl, string $tipe): void
    {
        // Tipe penutup dan pembuka boleh masuk ke periode Closed
        if (in_array($tipe, ['penutup', 'pembuka'])) {
            return;
        }

        if (ClosingPeriode::isClosed($tgl)) {
            $tahun = date('Y', strtotime($tgl));
            $bulan = date('n', strtotime($tgl));
            throw new \DomainException(
                "Periode " . $bulan . "/" . $tahun . " sudah ditutup (Closed). "
                . "Tidak bisa posting jurnal tipe '{$tipe}' ke periode yang sudah ditutup."
            );
        }
    }

    /**
     * Validasi bahwa semua coa_id valid, ada di database, dan berstatus aktif.
     *
     * @throws \InvalidArgumentException
     */
    private function validasiCoa(array $coaIds): void
    {
        $coaIds = array_unique($coaIds);

        $coaDitemukan = Coa::whereIn('id', $coaIds)
            ->where('aktif', true)
            ->pluck('id')
            ->all();

        $coaTidakDitemukan = array_diff($coaIds, $coaDitemukan);

        if (! empty($coaTidakDitemukan)) {
            throw new \InvalidArgumentException(
                'COA ID tidak valid atau tidak aktif: ' . implode(', ', $coaTidakDitemukan)
            );
        }
    }
}
