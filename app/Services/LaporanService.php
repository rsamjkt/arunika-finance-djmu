<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * LaporanService — generator laporan keuangan.
 *
 * Semua query hanya membaca tabel arunika_jurnal_detail (via join jurnal).
 * Laporan per cabang atau konsolidasi (cabangId = null).
 *
 * Metode utama:
 *  - laporanLR()    — Laba Rugi
 *  - neracaSaldo()  — Neraca Saldo
 *  - bukuBesar()    — Buku Besar per COA
 */
class LaporanService
{
    // ──────────────────────────────────────────────────────────────────────
    // Laba Rugi
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Laporan Laba Rugi per cabang atau konsolidasi.
     *
     * @param  string    $periode   Format YYYY-MM
     * @param  int|null  $cabangId  null = semua cabang (konsolidasi)
     * @return array{
     *   periode: string,
     *   cabang_id: int|null,
     *   pendapatan: array,
     *   hpp: array,
     *   beban_operasional: array,
     *   beban_lain: array,
     *   total_pendapatan: float,
     *   total_hpp: float,
     *   laba_kotor: float,
     *   total_beban: float,
     *   laba_bersih: float
     * }
     */
    public function laporanLR(string $periode, ?int $cabangId = null): array
    {
        [$tahun, $bulan] = explode('-', $periode);

        $saldo = $this->hitungSaldoAkun(
            whereYear: (int) $tahun,
            whereMonth: (int) $bulan,
            cabangId: $cabangId,
            tipeFilter: ['Pendapatan', 'HPP', 'Beban', 'NonOperasional'],
        );

        // Kelompokkan per grup akun
        $pendapatan       = $this->filterGrup($saldo, '4');
        $hpp              = $this->filterGrup($saldo, '5');
        $bebanOperasional = $this->filterGrup($saldo, '6');
        $bebanLain        = $this->filterGrup($saldo, '7');

        $totalPendapatan = array_sum(array_column($pendapatan, 'saldo_bersih'));
        $totalHPP        = array_sum(array_column($hpp, 'saldo_bersih'));
        $labaKotor       = $totalPendapatan - $totalHPP;
        $totalBeban      = array_sum(array_column($bebanOperasional, 'saldo_bersih'))
                         + array_sum(array_column($bebanLain, 'saldo_bersih'));
        $labaBersih      = $labaKotor - $totalBeban;

        return [
            'periode'          => $periode,
            'cabang_id'        => $cabangId,
            'pendapatan'       => $pendapatan,
            'hpp'              => $hpp,
            'beban_operasional'=> $bebanOperasional,
            'beban_lain'       => $bebanLain,
            'total_pendapatan' => $totalPendapatan,
            'total_hpp'        => $totalHPP,
            'laba_kotor'       => $labaKotor,
            'total_beban'      => $totalBeban,
            'laba_bersih'      => $labaBersih,
        ];
    }

    // ──────────────────────────────────────────────────────────────────────
    // Neraca Saldo
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Neraca Saldo per tanggal (semua mutasi s.d. tanggal tersebut).
     *
     * @param  string    $tgl       Format YYYY-MM-DD
     * @param  int|null  $cabangId
     * @return array{ tgl: string, cabang_id: int|null, akun: array, total_debit: float, total_kredit: float }
     */
    public function neracaSaldo(string $tgl, ?int $cabangId = null): array
    {
        $query = DB::table('arunika_jurnal_detail as d')
            ->join('arunika_jurnal as j', 'j.id', '=', 'd.jurnal_id')
            ->join('arunika_coa as c', 'c.id', '=', 'd.coa_id')
            ->where('j.status', 'posted')
            ->where('j.tgl', '<=', $tgl)
            ->select([
                'c.id as coa_id',
                'c.kode_akun',
                'c.nama_akun',
                'c.tipe',
                'c.saldo_normal',
                DB::raw('SUM(d.debit) as total_debit'),
                DB::raw('SUM(d.kredit) as total_kredit'),
            ])
            ->groupBy('c.id', 'c.kode_akun', 'c.nama_akun', 'c.tipe', 'c.saldo_normal')
            ->orderBy('c.kode_akun');

        if ($cabangId) {
            $query->where('j.cabang_id', $cabangId);
        }

        $rows = $query->get();

        $akun = $rows->map(function ($r) {
            $debit  = (float) $r->total_debit;
            $kredit = (float) $r->total_kredit;
            $saldo  = $r->saldo_normal === 'D' ? $debit - $kredit : $kredit - $debit;

            return [
                'coa_id'      => $r->coa_id,
                'kode_akun'   => $r->kode_akun,
                'nama_akun'   => $r->nama_akun,
                'tipe'        => $r->tipe,
                'total_debit' => $debit,
                'total_kredit'=> $kredit,
                'saldo'       => $saldo,
                'saldo_normal'=> $r->saldo_normal,
            ];
        })->all();

        return [
            'tgl'          => $tgl,
            'cabang_id'    => $cabangId,
            'akun'         => $akun,
            'total_debit'  => array_sum(array_column($akun, 'total_debit')),
            'total_kredit' => array_sum(array_column($akun, 'total_kredit')),
        ];
    }

    // ──────────────────────────────────────────────────────────────────────
    // Buku Besar
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Buku Besar per COA, rentang periode.
     *
     * @param  int      $coaId
     * @param  string   $periodeAwal   Format YYYY-MM
     * @param  string   $periodeAkhir  Format YYYY-MM
     * @param  int|null $cabangId
     * @return array{ coa_id: int, kode_akun: string, nama_akun: string, mutasi: array, saldo_akhir: float }
     */
    public function bukuBesar(int $coaId, string $periodeAwal, string $periodeAkhir, ?int $cabangId = null): array
    {
        $tglAwal  = $periodeAwal . '-01';
        $tglAkhir = date('Y-m-t', strtotime($periodeAkhir . '-01'));

        $coa = DB::table('arunika_coa')->find($coaId);
        if (! $coa) {
            throw new \InvalidArgumentException("COA ID {$coaId} tidak ditemukan.");
        }

        // Saldo awal (sebelum tglAwal)
        $queryAwal = DB::table('arunika_jurnal_detail as d')
            ->join('arunika_jurnal as j', 'j.id', '=', 'd.jurnal_id')
            ->where('d.coa_id', $coaId)
            ->where('j.status', 'posted')
            ->where('j.tgl', '<', $tglAwal);

        if ($cabangId) {
            $queryAwal->where('j.cabang_id', $cabangId);
        }

        $saldoAwal = $queryAwal->selectRaw('SUM(d.debit) as debit, SUM(d.kredit) as kredit')->first();
        $debitAwal = (float) ($saldoAwal->debit ?? 0);
        $kreditAwal= (float) ($saldoAwal->kredit ?? 0);
        $saldoAwalBersih = $coa->saldo_normal === 'D'
            ? $debitAwal - $kreditAwal
            : $kreditAwal - $debitAwal;

        // Mutasi dalam periode
        $queryMutasi = DB::table('arunika_jurnal_detail as d')
            ->join('arunika_jurnal as j', 'j.id', '=', 'd.jurnal_id')
            ->where('d.coa_id', $coaId)
            ->where('j.status', 'posted')
            ->whereBetween('j.tgl', [$tglAwal, $tglAkhir])
            ->select([
                'j.tgl',
                'j.no_jurnal',
                'j.deskripsi',
                'j.cabang_id',
                'd.debit',
                'd.kredit',
                'd.memo',
            ])
            ->orderBy('j.tgl')
            ->orderBy('j.id');

        if ($cabangId) {
            $queryMutasi->where('j.cabang_id', $cabangId);
        }

        $mutasi = $queryMutasi->get();

        // Hitung saldo berjalan
        $saldoBerjalan = $saldoAwalBersih;
        $mutasiDenganSaldo = $mutasi->map(function ($m) use (&$saldoBerjalan, $coa) {
            $debit  = (float) $m->debit;
            $kredit = (float) $m->kredit;

            if ($coa->saldo_normal === 'D') {
                $saldoBerjalan += $debit - $kredit;
            } else {
                $saldoBerjalan += $kredit - $debit;
            }

            return [
                'tgl'        => $m->tgl,
                'no_jurnal'  => $m->no_jurnal,
                'deskripsi'  => $m->deskripsi,
                'cabang_id'  => $m->cabang_id,
                'debit'      => $debit,
                'kredit'     => $kredit,
                'memo'       => $m->memo,
                'saldo'      => $saldoBerjalan,
            ];
        })->all();

        return [
            'coa_id'       => $coaId,
            'kode_akun'    => $coa->kode_akun,
            'nama_akun'    => $coa->nama_akun,
            'saldo_normal' => $coa->saldo_normal,
            'periode_awal' => $periodeAwal,
            'periode_akhir'=> $periodeAkhir,
            'cabang_id'    => $cabangId,
            'saldo_awal'   => $saldoAwalBersih,
            'mutasi'       => $mutasiDenganSaldo,
            'saldo_akhir'  => $saldoBerjalan,
        ];
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper Private
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Hitung saldo debit/kredit per akun untuk bulan tertentu.
     */
    private function hitungSaldoAkun(
        int $whereYear,
        int $whereMonth,
        ?int $cabangId,
        array $tipeFilter = []
    ): array {
        $query = DB::table('arunika_jurnal_detail as d')
            ->join('arunika_jurnal as j', 'j.id', '=', 'd.jurnal_id')
            ->join('arunika_coa as c', 'c.id', '=', 'd.coa_id')
            ->where('j.status', 'posted')
            ->whereYear('j.tgl', $whereYear)
            ->whereMonth('j.tgl', $whereMonth)
            ->select([
                'c.id as coa_id',
                'c.kode_akun',
                'c.nama_akun',
                'c.tipe',
                'c.saldo_normal',
                DB::raw('SUM(d.debit) as total_debit'),
                DB::raw('SUM(d.kredit) as total_kredit'),
            ])
            ->groupBy('c.id', 'c.kode_akun', 'c.nama_akun', 'c.tipe', 'c.saldo_normal')
            ->orderBy('c.kode_akun');

        if ($cabangId) {
            $query->where('j.cabang_id', $cabangId);
        }

        if (! empty($tipeFilter)) {
            $query->whereIn('c.tipe', $tipeFilter);
        }

        return $query->get()->map(function ($r) {
            $debit  = (float) $r->total_debit;
            $kredit = (float) $r->total_kredit;
            // Saldo bersih = mutasi sesuai saldo normal
            $saldoBersih = $r->saldo_normal === 'D'
                ? $debit - $kredit
                : $kredit - $debit;

            return [
                'coa_id'       => $r->coa_id,
                'kode_akun'    => $r->kode_akun,
                'nama_akun'    => $r->nama_akun,
                'tipe'         => $r->tipe,
                'total_debit'  => $debit,
                'total_kredit' => $kredit,
                'saldo_bersih' => $saldoBersih,
            ];
        })->all();
    }

    /**
     * Filter saldo berdasarkan prefix kode akun (mis: '4' untuk Pendapatan).
     */
    private function filterGrup(array $saldo, string $prefix): array
    {
        return array_values(array_filter(
            $saldo,
            fn ($r) => str_starts_with((string) $r['kode_akun'], $prefix)
        ));
    }
}
