<?php

namespace App\Services;

use App\Models\AkunBank;
use App\Models\Barang;
use App\Models\Cabang;
use App\Models\Coa;
use App\Models\KasirHarian;
use App\Models\KasirObat;
use App\Models\PembayaranPiutang;
use App\Models\PiutangPasien;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;

/**
 * KasirService — inti modul Kasir Harian & Piutang Pasien DJMU Finance.
 *
 * KRITIS: setiap operasi kasir harus atomik — satu DB::transaction berisi:
 * 1. Insert kasir_harian
 * 2. Insert kasir_obat (tiap obat)
 * 3. StokService::keluar() tiap obat (update stok + HPP)
 * 4. JurnalService::posting() — satu jurnal majemuk (J-10..J-15)
 * 5. Buat/update arunika_piutang_pasien jika ada sisa tagihan
 *
 * Jaminan:
 * - Jika stok tidak cukup → exception → rollback semua
 * - Jurnal otomatis sesuai jaminan (BPJS/Swasta/Asuransi) + pembayaran
 * - Piutang bulan lalu dilunasi jika ada ar_bayar
 */
class KasirService
{
    public function __construct(
        protected JurnalService $jurnalService,
        protected StokService $stokService
    ) {}

    // ──────────────────────────────────────────────────────────────────────
    // SIMPAN KASIR HARIAN
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Simpan transaksi kasir harian secara ATOMIK.
     *
     * @param  array  $kasirData  Header kasir:
     *   - cabang_id, tgl, shift, petugas_id
     *   - pasien_ref, nama_pasien, jadwal_hd?
     *   - jaminan (BPJS|Swasta|Asuransi)
     *   - tarif (tarif tindakan HD)
     *   - cash, transfer, ar_bayar
     *   - keterangan?, no_rawat?
     * @param  array  $obatRows   Detail obat [['barang_id', 'qty', 'harga', 'penjamin'?], ...]
     * @param  int    $userId
     * @return KasirHarian
     *
     * @throws \DomainException  jika stok tidak cukup
     * @throws \InvalidArgumentException  jika data tidak valid
     */
    public function simpanKasir(array $kasirData, array $obatRows, int $userId): KasirHarian
    {
        return DB::transaction(function () use ($kasirData, $obatRows, $userId) {
            $cabangId  = $kasirData['cabang_id'];
            $tgl       = $kasirData['tgl'];
            $jaminan   = $kasirData['jaminan'];
            $tarif     = (float) ($kasirData['tarif'] ?? 0);
            $cash      = (float) ($kasirData['cash'] ?? 0);
            $transfer  = (float) ($kasirData['transfer'] ?? 0);
            $arBayar   = (float) ($kasirData['ar_bayar'] ?? 0);

            // ── 1. Hitung total obat & validasi stok ─────────────────────
            $totalObat    = 0;
            $obatProcessed = [];

            foreach ($obatRows as $row) {
                $barangId  = (int) $row['barang_id'];
                $qty       = (float) $row['qty'];
                $harga     = (float) $row['harga'];
                $penjamin  = $row['penjamin'] ?? 'PT';

                // Cek stok sebelum transaksi
                $stok = Stok::where('barang_id', $barangId)
                    ->where('cabang_id', $cabangId)
                    ->lockForUpdate()
                    ->first();

                $stokQty = $stok ? (float) $stok->qty : 0;
                if ($stokQty < $qty) {
                    $barang = Barang::find($barangId);
                    throw new \DomainException(
                        "Stok tidak cukup untuk [{$barang?->nama}]. "
                        . "Tersedia: {$stokQty}, dibutuhkan: {$qty}."
                    );
                }

                $nilaiRata2 = $stok ? (float) $stok->nilai_rata2 : 0;
                $hpp        = $qty * $nilaiRata2;
                $jumlah     = $qty * $harga;
                $totalObat += $jumlah;

                $obatProcessed[] = [
                    'barang_id'  => $barangId,
                    'qty'        => $qty,
                    'harga'      => $harga,
                    'penjamin'   => $penjamin,
                    'jumlah'     => $jumlah,
                    'hpp'        => $hpp,
                    'nilai_rata2'=> $nilaiRata2,
                ];
            }

            // ── 2. Hitung total tagihan & ar_bulan_ini ───────────────────
            $totalTagihan = $tarif + $totalObat;
            $dibayar      = $cash + $transfer + $arBayar;
            $arBulanIni   = max(0, $totalTagihan - $dibayar);

            // ── 3. Insert kasir_harian ────────────────────────────────────
            $kasir = KasirHarian::create([
                'no_transaksi'  => $this->generateNoTransaksi($tgl),
                'cabang_id'     => $cabangId,
                'tgl'           => $tgl,
                'shift'         => $kasirData['shift'] ?? 'P',
                'petugas_id'    => $kasirData['petugas_id'],
                'pasien_ref'    => $kasirData['pasien_ref'] ?? null,
                'nama_pasien'   => $kasirData['nama_pasien'],
                'jadwal_hd'     => $kasirData['jadwal_hd'] ?? null,
                'jaminan'       => $jaminan,
                'tarif'         => $tarif,
                'total_obat'    => $totalObat,
                'total_tagihan' => $totalTagihan,
                'cash'          => $cash,
                'transfer'      => $transfer,
                'ar_bayar'      => $arBayar,
                'ar_bulan_ini'  => $arBulanIni,
                'keterangan'    => $kasirData['keterangan'] ?? null,
                'no_rawat'      => $kasirData['no_rawat'] ?? null,
                'status'        => 'final',
                'user_id'       => $userId,
                'created_by'    => $userId,
                'updated_by'    => $userId,
            ]);

            // ── 4. Insert kasir_obat + StokService::keluar() ─────────────
            foreach ($obatProcessed as $row) {
                KasirObat::create([
                    'kasir_id'  => $kasir->id,
                    'barang_id' => $row['barang_id'],
                    'penjamin'  => $row['penjamin'],
                    'qty'       => $row['qty'],
                    'harga'     => $row['harga'],
                    'jumlah'    => $row['jumlah'],
                    'hpp'       => $row['hpp'],
                ]);

                // Kurangi stok (tanpa posting jurnal HPP individual — digabung di jurnal majemuk)
                $this->stokService->keluar(
                    $row['barang_id'],
                    $cabangId,
                    $row['qty'],
                    [
                        'tipe'        => 'keluar',
                        'ref_type'    => 'kasir_harian',
                        'ref_id'      => $kasir->id,
                        'tgl'         => $tgl,
                        'keterangan'  => "Pemakaian kasir {$kasir->no_transaksi}",
                        'user_id'     => $userId,
                        'skip_jurnal' => true, // HPP diposting majemuk di bawah
                    ]
                );
            }

            // ── 5. Lunasi piutang bulan lalu (ar_bayar) ──────────────────
            $piutangDilunasi = null;
            if ($arBayar > 0 && $kasirData['pasien_ref']) {
                $piutangDilunasi = $this->lunaskanArBayar(
                    $kasirData['pasien_ref'],
                    $cabangId,
                    $arBayar,
                    $kasir->id
                );
            }

            // ── 6. Posting Jurnal Majemuk ─────────────────────────────────
            $jurnalDetails = $this->buildJurnalKasir(
                $jaminan, $tarif, $cash, $transfer, $arBayar, $arBulanIni,
                $obatProcessed, $kasir->id, $cabangId
            );

            $jurnal = $this->jurnalService->posting(
                [
                    'tgl'       => $tgl,
                    'cabang_id' => $cabangId,
                    'deskripsi' => "Kasir {$kasir->no_transaksi} — {$kasir->nama_pasien} ({$jaminan})",
                    'tipe'      => 'umum',
                    'sumber'    => 'otomatis',
                    'ref_type'  => 'kasir_harian',
                    'ref_id'    => $kasir->id,
                ],
                $jurnalDetails,
                $userId
            );

            // Update kasir dengan jurnal_id
            $kasir->update(['jurnal_id' => $jurnal->id, 'updated_by' => $userId]);

            // ── 7. Buat piutang baru jika ada ar_bulan_ini ────────────────
            if ($arBulanIni > 0 && $kasirData['pasien_ref']) {
                PiutangPasien::create([
                    'pasien_ref'  => $kasirData['pasien_ref'],
                    'nama_pasien' => $kasirData['nama_pasien'],
                    'cabang_id'   => $cabangId,
                    'periode'     => date('Y-m', strtotime($tgl)),
                    'jumlah'      => $arBulanIni,
                    'sisa'        => $arBulanIni,
                    'status'      => 'belum',
                    'kasir_id'    => $kasir->id,
                ]);
            }

            return $kasir->load(['obat.barang', 'jurnal', 'piutang']);
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // VOID KASIR
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Void transaksi kasir harian.
     *
     * Secara atomik:
     * - Void jurnal (JurnalService::void → jurnal balik)
     * - Reverse stok (StokService::masuk untuk kembalikan)
     * - Update piutang yang terkait
     * - Tandai kasir_harian status=void
     *
     * @throws \DomainException bila kasir sudah void
     */
    public function voidKasir(KasirHarian $kasir, string $alasan, int $userId): void
    {
        if ($kasir->isVoid()) {
            throw new \DomainException("Transaksi [{$kasir->no_transaksi}] sudah di-void.");
        }

        DB::transaction(function () use ($kasir, $alasan, $userId) {
            // Void jurnal (jurnal balik)
            if ($kasir->jurnal_id) {
                $jurnal = \App\Models\Jurnal::findOrFail($kasir->jurnal_id);
                $this->jurnalService->void($jurnal, $alasan, $userId);
            }

            // Kembalikan stok untuk setiap obat
            $kasir->loadMissing('obat');
            foreach ($kasir->obat as $obatRow) {
                $this->stokService->masuk(
                    $obatRow->barang_id,
                    $kasir->cabang_id,
                    (float) $obatRow->qty,
                    (float) $obatRow->hpp,
                    [
                        'ref_type'    => 'kasir_void',
                        'ref_id'      => $kasir->id,
                        'tgl'         => now()->toDateString(),
                        'keterangan'  => "Void kasir {$kasir->no_transaksi}: {$alasan}",
                        'user_id'     => $userId,
                        'skip_jurnal' => true,
                    ]
                );
            }

            // Hapus/update piutang yang dibuat dari transaksi ini
            if ($kasir->ar_bulan_ini > 0) {
                PiutangPasien::where('kasir_id', $kasir->id)
                    ->where('status', 'belum')
                    ->delete();
            }

            // Jika ada ar_bayar yang sudah melunasi piutang lama, kembalikan
            if ($kasir->ar_bayar > 0 && $kasir->pasien_ref) {
                $this->reverseArBayar($kasir);
            }

            // Tandai void
            $kasir->update([
                'status'     => 'void',
                'keterangan' => ($kasir->keterangan ? $kasir->keterangan . "\n" : '') . "VOID: {$alasan}",
                'updated_by' => $userId,
            ]);
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // BAYAR PIUTANG PASIEN
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Bayar piutang pasien (partial atau full).
     *
     * Jurnal J-15:
     *   (D) Kas/Bank     sebesar jumlah bayar
     *   (K) 1121 Piutang Pasien
     *
     * @param  PiutangPasien  $piutang
     * @param  float          $jumlah
     * @param  int            $akunBankId
     * @param  int            $userId
     * @return PembayaranPiutang
     *
     * @throws \DomainException bila jumlah > sisa
     */
    public function bayarPiutang(PiutangPasien $piutang, float $jumlah, int $akunBankId, int $userId): PembayaranPiutang
    {
        return DB::transaction(function () use ($piutang, $jumlah, $akunBankId, $userId) {
            // Lock record piutang
            $piutang = PiutangPasien::lockForUpdate()->findOrFail($piutang->id);

            if ($jumlah <= 0) {
                throw new \DomainException('Jumlah pembayaran harus lebih dari 0.');
            }

            if ($jumlah > (float) $piutang->sisa) {
                throw new \DomainException(
                    "Jumlah bayar [{$jumlah}] melebihi sisa piutang [{$piutang->sisa}]."
                );
            }

            $akunBank = AkunBank::findOrFail($akunBankId);

            // Jurnal J-15
            $coaBank     = $akunBank->coa_id;
            $coaPiutang  = $this->getCoaId('1121');

            $jurnal = $this->jurnalService->posting(
                [
                    'tgl'       => now()->toDateString(),
                    'cabang_id' => $piutang->cabang_id,
                    'deskripsi' => "Pelunasan piutang {$piutang->nama_pasien} periode {$piutang->periode}",
                    'tipe'      => 'umum',
                    'sumber'    => 'otomatis',
                    'ref_type'  => 'piutang_pasien',
                    'ref_id'    => $piutang->id,
                ],
                [
                    ['coa_id' => $coaBank,    'debit' => $jumlah, 'kredit' => 0,       'memo' => 'Penerimaan piutang'],
                    ['coa_id' => $coaPiutang, 'debit' => 0,       'kredit' => $jumlah, 'memo' => "Piutang pasien {$piutang->nama_pasien}"],
                ],
                $userId
            );

            $bayar = PembayaranPiutang::create([
                'piutang_id'   => $piutang->id,
                'akun_bank_id' => $akunBankId,
                'tgl'          => now()->toDateString(),
                'jumlah'       => $jumlah,
                'jurnal_id'    => $jurnal->id,
                'user_id'      => $userId,
                'created_by'   => $userId,
                'updated_by'   => $userId,
            ]);

            // Update sisa & status piutang
            $sisaBaru = (float) $piutang->sisa - $jumlah;
            $piutang->update([
                'sisa'   => max(0, $sisaBaru),
                'status' => $sisaBaru <= 0 ? 'lunas' : 'sebagian',
            ]);

            return $bayar->load(['piutang', 'jurnal']);
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper: Piutang
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Lunaskan piutang bulan lalu dengan ar_bayar (dari pembayaran kasir).
     * Ambil piutang terlama yang belum lunas.
     */
    private function lunaskanArBayar(string $pasienRef, int $cabangId, float $arBayar, int $kasirId): void
    {
        $piutangList = PiutangPasien::where('pasien_ref', $pasienRef)
            ->where('cabang_id', $cabangId)
            ->whereIn('status', ['belum', 'sebagian'])
            ->orderBy('periode')
            ->lockForUpdate()
            ->get();

        $sisa = $arBayar;
        foreach ($piutangList as $piutang) {
            if ($sisa <= 0) break;

            $bayarItem = min($sisa, (float) $piutang->sisa);
            $sisaBaru  = (float) $piutang->sisa - $bayarItem;
            $sisa     -= $bayarItem;

            $piutang->update([
                'sisa'   => max(0, $sisaBaru),
                'status' => $sisaBaru <= 0 ? 'lunas' : 'sebagian',
            ]);
        }
    }

    /**
     * Reverse ar_bayar saat void kasir — kembalikan sisa piutang.
     */
    private function reverseArBayar(KasirHarian $kasir): void
    {
        // Sederhananya: tandai piutang yang berstatus lunas/sebagian dari pasien ini
        // kembali ke status sebelumnya dengan menambah sisa
        $piutangList = PiutangPasien::where('pasien_ref', $kasir->pasien_ref)
            ->where('cabang_id', $kasir->cabang_id)
            ->orderByDesc('periode')
            ->lockForUpdate()
            ->get();

        $arBayar = (float) $kasir->ar_bayar;
        foreach ($piutangList as $piutang) {
            if ($arBayar <= 0) break;

            $selisih  = min($arBayar, (float) $piutang->jumlah - (float) $piutang->sisa);
            $arBayar -= $selisih;

            $sisaBaru = (float) $piutang->sisa + $selisih;
            $piutang->update([
                'sisa'   => $sisaBaru,
                'status' => $sisaBaru >= (float) $piutang->jumlah ? 'belum' : 'sebagian',
            ]);
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper: Build Jurnal Lines
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Bangun baris jurnal majemuk untuk transaksi kasir (J-10..J-15).
     *
     * Logika:
     * - BPJS  → (D)1122 Piutang BPJS / (K)4101 Pendapatan HD-BPJS
     * - Swasta tunai/transfer → (D)1101/1111 Kas/Bank / (K)4102 Pendapatan HD-Swasta
     * - Asuransi → (D)1122 Piutang Asuransi / (K)4103 Pendapatan HD-Asuransi
     * - Obat → (D)Kas/Piutang / (K)4201 Pendapatan Obat
     * - HPP  → (D)5101/5102 HPP / (K)1131/1132 Persediaan
     * - AR Bayar → (D)1101/1111 Kas/Bank / (K)1121 Piutang Pasien
     * - AR Bulan Ini → (D)1121 Piutang Pasien / (K)4xxx Pendapatan (sudah masuk di debit atas)
     */
    private function buildJurnalKasir(
        string $jaminan,
        float $tarif,
        float $cash,
        float $transfer,
        float $arBayar,
        float $arBulanIni,
        array $obatProcessed,
        int $kasirId,
        int $cabangId
    ): array {
        $details = [];

        // Tentukan akun kas/bank berdasarkan ada tidaknya cash/transfer
        $coaKas      = $this->getCoaId('1101');
        $coaBank     = $this->getCoaIdOr('1111', $coaKas);
        $coaPiutangPasien = $this->getCoaId('1121');
        $coaPiutangBpjs  = $this->getCoaIdOr('1122', $coaPiutangPasien);
        $coaAsuransi     = $this->getCoaIdOr('1123', $coaPiutangBpjs);

        // Akun pendapatan per jaminan
        $coaPendHd = match ($jaminan) {
            'BPJS'     => $this->getCoaIdOr('4101', $this->getCoaId('4101')),
            'Swasta'   => $this->getCoaIdOr('4102', $this->getCoaId('4101')),
            'Asuransi' => $this->getCoaIdOr('4103', $this->getCoaId('4101')),
            default    => $this->getCoaId('4101'),
        };
        $coaPendObat = $this->getCoaIdOr('4201', $coaPendHd);

        // ── Debit side — siapa yang menanggung tarif ──────────────────────
        if ($tarif > 0) {
            if ($jaminan === 'BPJS') {
                // BPJS: Piutang BPJS
                if ($arBulanIni > 0) {
                    // Ada bagian yang belum dibayar → piutang pasien
                    // BPJS = tarif total (tagihan ke BPJS)
                    $details[] = ['coa_id' => $coaPiutangBpjs, 'debit' => $tarif, 'kredit' => 0, 'memo' => 'Piutang BPJS tindakan HD'];
                } else {
                    $details[] = ['coa_id' => $coaPiutangBpjs, 'debit' => $tarif, 'kredit' => 0, 'memo' => 'Piutang BPJS tindakan HD'];
                }
            } elseif ($jaminan === 'Asuransi') {
                $details[] = ['coa_id' => $coaAsuransi, 'debit' => $tarif, 'kredit' => 0, 'memo' => 'Piutang Asuransi tindakan HD'];
            } else {
                // Swasta: Kas/Bank/Piutang Pasien
                if ($cash > 0 && $cash >= $tarif) {
                    $details[] = ['coa_id' => $coaKas, 'debit' => $tarif, 'kredit' => 0, 'memo' => 'Kas tunai tindakan HD'];
                } elseif ($transfer > 0 && $transfer >= $tarif) {
                    $details[] = ['coa_id' => $coaBank, 'debit' => $tarif, 'kredit' => 0, 'memo' => 'Transfer tindakan HD'];
                } else {
                    // Bayar sebagian → piutang pasien untuk sisanya
                    if ($cash > 0) {
                        $details[] = ['coa_id' => $coaKas, 'debit' => $cash, 'kredit' => 0, 'memo' => 'Kas tunai HD'];
                    }
                    if ($transfer > 0) {
                        $details[] = ['coa_id' => $coaBank, 'debit' => $transfer, 'kredit' => 0, 'memo' => 'Transfer HD'];
                    }
                    if ($arBulanIni > 0) {
                        $details[] = ['coa_id' => $coaPiutangPasien, 'debit' => $arBulanIni, 'kredit' => 0, 'memo' => 'Piutang pasien bulan ini'];
                    }
                }
            }

            // Kredit: Pendapatan tindakan HD
            $details[] = ['coa_id' => $coaPendHd, 'debit' => 0, 'kredit' => $tarif, 'memo' => "Pendapatan HD {$jaminan}"];
        }

        // ── Debit/Kredit obat (J-13 Penjualan + J-14 HPP) ───────────────
        if (! empty($obatProcessed)) {
            $totalObat = 0;
            $totalHpp  = 0;
            $hppPerCoa = [];

            foreach ($obatProcessed as $row) {
                $totalObat += $row['jumlah'];
                $totalHpp  += $row['hpp'];

                $barang   = Barang::find($row['barang_id']);
                $coaHpp   = $barang?->coa_hpp_id        ?? $this->getCoaId('5101');
                $coaStok  = $barang?->coa_persediaan_id ?? $this->getCoaId('1131');

                $hppPerCoa[$coaHpp]  = ($hppPerCoa[$coaHpp]  ?? 0) + $row['hpp'];
                // Kredit persediaan per akun
                if (! isset($hppPerCoa["stok_{$coaStok}"])) {
                    $hppPerCoa["stok_{$coaStok}"] = 0;
                }
                $hppPerCoa["stok_{$coaStok}"] += $row['hpp'];
            }

            // J-13: Debit Kas/Bank atau Piutang Pasien (obat)
            if ($totalObat > 0) {
                // Obat dibayar dari sisa kas/transfer setelah tarif, atau ke piutang
                // Untuk simplifikasi: obat masuk ke piutang BPJS jika BPJS, kas jika ada cash
                if ($jaminan === 'BPJS') {
                    $details[] = ['coa_id' => $coaPiutangBpjs, 'debit' => $totalObat, 'kredit' => 0, 'memo' => 'Piutang BPJS penjualan obat'];
                } elseif ($cash > 0) {
                    $details[] = ['coa_id' => $coaKas, 'debit' => $totalObat, 'kredit' => 0, 'memo' => 'Penjualan obat tunai'];
                } else {
                    $details[] = ['coa_id' => $coaPiutangPasien, 'debit' => $totalObat, 'kredit' => 0, 'memo' => 'Penjualan obat piutang'];
                }
                $details[] = ['coa_id' => $coaPendObat, 'debit' => 0, 'kredit' => $totalObat, 'memo' => 'Pendapatan penjualan obat & BMHP'];
            }

            // J-14: HPP per akun
            foreach ($hppPerCoa as $key => $nilai) {
                if ($nilai <= 0) continue;
                if (str_starts_with((string)$key, 'stok_')) {
                    $coaStokId = (int) str_replace('stok_', '', $key);
                    $details[] = ['coa_id' => $coaStokId, 'debit' => 0, 'kredit' => $nilai, 'memo' => 'Persediaan HPP pemakaian'];
                } else {
                    $details[] = ['coa_id' => $key, 'debit' => $nilai, 'kredit' => 0, 'memo' => 'HPP pemakaian obat/BMHP'];
                }
            }
        }

        // ── AR Bayar (J-15): lunasi piutang lama ─────────────────────────
        if ($arBayar > 0) {
            $akunArBayar = ($cash > 0) ? $coaKas : $coaBank;
            $details[] = ['coa_id' => $akunArBayar, 'debit' => $arBayar, 'kredit' => 0, 'memo' => 'Penerimaan pelunasan piutang'];
            $details[] = ['coa_id' => $coaPiutangPasien, 'debit' => 0, 'kredit' => $arBayar, 'memo' => 'Pelunasan piutang pasien'];
        }

        return $this->konsolidasiJurnal($details);
    }

    /**
     * Konsolidasi baris jurnal: gabung akun yang sama (sisi yang sama).
     * Pastikan Σdebit = Σkredit.
     */
    private function konsolidasiJurnal(array $details): array
    {
        $grouped = [];
        foreach ($details as $row) {
            $key = $row['coa_id'];
            if (! isset($grouped[$key])) {
                $grouped[$key] = ['coa_id' => $row['coa_id'], 'debit' => 0, 'kredit' => 0, 'memo' => $row['memo']];
            }
            $grouped[$key]['debit']  += (float) $row['debit'];
            $grouped[$key]['kredit'] += (float) $row['kredit'];
        }

        // Hapus baris dengan nilai 0
        return array_values(array_filter($grouped, fn ($r) => $r['debit'] > 0 || $r['kredit'] > 0));
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper: Nomor Dokumen
    // ──────────────────────────────────────────────────────────────────────

    private function generateNoTransaksi(string $tgl): string
    {
        $bulan = date('Ym', strtotime($tgl));
        $last  = KasirHarian::where('no_transaksi', 'like', "KAS-{$bulan}-%")->max('no_transaksi');
        $seq   = $last ? (int) substr($last, -4) + 1 : 1;
        return "KAS-{$bulan}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper: COA
    // ──────────────────────────────────────────────────────────────────────

    private function getCoaId(string $kodeAkun): int
    {
        $coa = Coa::where('kode_akun', $kodeAkun)->first();
        if (! $coa) {
            throw new \DomainException("COA [{$kodeAkun}] tidak ditemukan di database.");
        }
        return $coa->id;
    }

    /**
     * Ambil COA id, kembalikan fallback bila tidak ditemukan.
     */
    private function getCoaIdOr(string $kodeAkun, int $fallback): int
    {
        $coa = Coa::where('kode_akun', $kodeAkun)->first();
        return $coa ? $coa->id : $fallback;
    }
}
