<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Coa;
use App\Models\Stok;
use App\Models\StokMutasi;
use App\Models\StokOpname;
use App\Models\StokOpnameDetail;
use Illuminate\Support\Facades\DB;

/**
 * StokService — mesin persediaan multi-cabang DJMU Finance.
 *
 * Semua operasi stok WAJIB lewat service ini.
 * Setiap mutasi menggunakan DB::transaction() + memanggil JurnalService::posting()
 * untuk menjamin atomisitas dan integritas double-entry.
 *
 * Metode HPP: Moving Average (Weighted Average Cost)
 *   nilai_rata2_baru = (qty_lama × nilai_lama + qty_masuk × harga_masuk)
 *                     / (qty_lama + qty_masuk)
 *
 * Siklus transfer antar-cabang (KRITIS — fix masalah Khanza #1):
 *   transferKeluar() → status in_transit (stok asal turun, tujuan BELUM naik)
 *   terimaTransfer() → status diterima    (stok tujuan naik, in_transit ditutup)
 *
 * Locking: semua baca-tulis stok menggunakan lockForUpdate() untuk mencegah
 * race condition pada multi-kasir / multi-gudang paralel.
 */
class StokService
{
    public function __construct(protected JurnalService $jurnalService) {}

    // ──────────────────────────────────────────────────────────────────────
    // Public: Stok Masuk
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Catat penerimaan barang masuk (dari pembelian / GR).
     * Update stok dengan metode moving average.
     * Jurnal: J-20 (D) Persediaan / (K) Hutang Usaha — TIDAK diposting di sini;
     * JurnalService dipanggil oleh PenerimaanService yang menyertakan PPN.
     * Method ini hanya memperbarui saldo stok + catat mutasi tipe 'masuk'.
     *
     * @param  int    $barangId    ID barang
     * @param  int    $cabangId    ID cabang/lokasi penerimaan
     * @param  float  $qty         Kuantitas yang diterima
     * @param  float  $nilaiTotal  Nilai DPP total (bukan per unit)
     * @param  array  $refData     ['ref_type', 'ref_id', 'keterangan', 'tgl', 'jurnal_id']
     * @return StokMutasi          Record mutasi yang tersimpan
     *
     * @throws \DomainException  Bila qty <= 0
     */
    public function masuk(
        int $barangId,
        int $cabangId,
        float $qty,
        float $nilaiTotal,
        array $refData = []
    ): StokMutasi {
        if ($qty <= 0) {
            throw new \DomainException('Kuantitas masuk harus lebih dari 0.');
        }

        if ($nilaiTotal < 0) {
            throw new \DomainException('Nilai total tidak boleh negatif.');
        }

        return DB::transaction(function () use ($barangId, $cabangId, $qty, $nilaiTotal, $refData) {
            // Perbarui saldo stok dengan moving average
            $this->updateMovingAverage($barangId, $cabangId, $qty, $nilaiTotal);

            // Catat mutasi
            return StokMutasi::create([
                'no_mutasi'        => $this->generateNoMutasi($refData['tgl'] ?? now()->toDateString()),
                'barang_id'        => $barangId,
                'cabang_asal_id'   => null,       // masuk dari vendor, tidak ada asal cabang
                'cabang_tujuan_id' => $cabangId,
                'tipe'             => 'masuk',
                'status'           => 'tersedia',
                'qty'              => $qty,
                'qty_diterima'     => $qty,
                'nilai'            => $nilaiTotal,
                'ref_type'         => $refData['ref_type'] ?? null,
                'ref_id'           => $refData['ref_id'] ?? null,
                'tgl_kirim'        => $refData['tgl'] ?? now()->toDateString(),
                'tgl_terima'       => $refData['tgl'] ?? now()->toDateString(),
                'keterangan'       => $refData['keterangan'] ?? null,
                'jurnal_id'        => $refData['jurnal_id'] ?? null,
                'user_id'          => $refData['user_id'] ?? (auth()->id() ?? 0),
                'created_by'       => $refData['user_id'] ?? (auth()->id() ?? 0),
                'updated_by'       => $refData['user_id'] ?? (auth()->id() ?? 0),
            ]);
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // Public: Stok Keluar (Pemakaian / Penjualan)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Catat pemakaian/pengeluaran stok dari satu cabang.
     * Validasi stok cukup sebelum mengurangi.
     * Jurnal J-14 (HPP) diposting otomatis.
     *
     * @param  int    $barangId  ID barang
     * @param  int    $cabangId  ID cabang sumber
     * @param  float  $qty       Kuantitas yang dikeluarkan
     * @param  array  $refData   ['ref_type', 'ref_id', 'keterangan', 'tgl', 'tipe']
     *                           tipe default 'pemakaian', bisa 'keluar' atau 'retur'
     * @return StokMutasi        Record mutasi yang tersimpan
     *
     * @throws \DomainException  Bila stok tidak cukup
     */
    public function keluar(
        int $barangId,
        int $cabangId,
        float $qty,
        array $refData = []
    ): StokMutasi {
        if ($qty <= 0) {
            throw new \DomainException('Kuantitas keluar harus lebih dari 0.');
        }

        return DB::transaction(function () use ($barangId, $cabangId, $qty, $refData) {
            // Kunci baris stok untuk cegah race condition
            $stok = Stok::where('barang_id', $barangId)
                ->where('cabang_id', $cabangId)
                ->lockForUpdate()
                ->first();

            if (! $stok || (float) $stok->qty < $qty) {
                $qtyAda = $stok ? (float) $stok->qty : 0;
                $barang = Barang::find($barangId);
                throw new \DomainException(
                    "Stok tidak cukup untuk barang [{$barang?->nama}] di cabang ini. "
                    . "Tersedia: {$qtyAda}, dibutuhkan: {$qty}."
                );
            }

            $nilaiHpp = $qty * (float) $stok->nilai_rata2;

            // Kurangi stok
            $stok->decrement('qty', $qty);

            $tipe = $refData['tipe'] ?? 'pemakaian';

            // Posting jurnal HPP (J-14) hanya untuk tipe pemakaian
            $jurnalId = null;
            if ($tipe === 'pemakaian') {
                $jurnal = $this->postingJurnalHpp($barangId, $cabangId, $qty, $nilaiHpp, $refData);
                $jurnalId = $jurnal->id;
            }

            // Catat mutasi
            return StokMutasi::create([
                'no_mutasi'        => $this->generateNoMutasi($refData['tgl'] ?? now()->toDateString()),
                'barang_id'        => $barangId,
                'cabang_asal_id'   => $cabangId,
                'cabang_tujuan_id' => null,
                'tipe'             => $tipe,
                'status'           => 'tersedia',
                'qty'              => $qty,
                'qty_diterima'     => null,
                'nilai'            => $nilaiHpp,
                'ref_type'         => $refData['ref_type'] ?? null,
                'ref_id'           => $refData['ref_id'] ?? null,
                'tgl_kirim'        => $refData['tgl'] ?? now()->toDateString(),
                'tgl_terima'       => null,
                'keterangan'       => $refData['keterangan'] ?? null,
                'jurnal_id'        => $jurnalId,
                'user_id'          => $refData['user_id'] ?? (auth()->id() ?? 0),
                'created_by'       => $refData['user_id'] ?? (auth()->id() ?? 0),
                'updated_by'       => $refData['user_id'] ?? (auth()->id() ?? 0),
            ]);
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // Public: Transfer Keluar (J-24 — IN-TRANSIT)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Transfer barang keluar dari cabang asal — status IN-TRANSIT.
     *
     * KRITIS: ini BUKAN pemakaian. Stok asal berkurang, tetapi stok tujuan
     * BELUM bertambah. Barang berada di status "dalam perjalanan" hingga
     * terimaTransfer() dipanggil.
     *
     * Jurnal J-24:
     *   (D) 1133 Persediaan dalam Perjalanan (In-Transit)
     *   (K) 1131/1132 Persediaan (cabang asal)
     *
     * @param  int    $barangId      ID barang
     * @param  int    $cabangAsal    ID cabang pengirim
     * @param  int    $cabangTujuan  ID cabang penerima
     * @param  float  $qty           Kuantitas yang dikirim
     * @param  array  $refData       ['ref_type', 'ref_id', 'keterangan', 'tgl']
     * @return StokMutasi            Mutasi dengan status in_transit
     *
     * @throws \DomainException  Bila stok tidak cukup atau cabang asal = tujuan
     */
    public function transferKeluar(
        int $barangId,
        int $cabangAsal,
        int $cabangTujuan,
        float $qty,
        array $refData = []
    ): StokMutasi {
        if ($qty <= 0) {
            throw new \DomainException('Kuantitas transfer harus lebih dari 0.');
        }

        if ($cabangAsal === $cabangTujuan) {
            throw new \DomainException('Cabang asal dan tujuan tidak boleh sama.');
        }

        return DB::transaction(function () use ($barangId, $cabangAsal, $cabangTujuan, $qty, $refData) {
            // Kunci baris stok asal untuk cegah race condition
            $stokAsal = Stok::where('barang_id', $barangId)
                ->where('cabang_id', $cabangAsal)
                ->lockForUpdate()
                ->first();

            if (! $stokAsal || (float) $stokAsal->qty < $qty) {
                $qtyAda = $stokAsal ? (float) $stokAsal->qty : 0;
                $barang = Barang::find($barangId);
                throw new \DomainException(
                    "Stok tidak cukup untuk transfer barang [{$barang?->nama}] dari cabang asal. "
                    . "Tersedia: {$qtyAda}, dibutuhkan: {$qty}."
                );
            }

            $nilaiTransfer = $qty * (float) $stokAsal->nilai_rata2;

            // Kurangi stok cabang asal
            $stokAsal->decrement('qty', $qty);

            // Posting jurnal J-24: (D) 1133 In-Transit / (K) Persediaan cabang asal
            $jurnal = $this->postingJurnalTransferKeluar(
                $barangId,
                $cabangAsal,
                $qty,
                $nilaiTransfer,
                $refData
            );

            // Buat mutasi dengan status IN-TRANSIT
            return StokMutasi::create([
                'no_mutasi'        => $this->generateNoMutasi($refData['tgl'] ?? now()->toDateString()),
                'barang_id'        => $barangId,
                'cabang_asal_id'   => $cabangAsal,
                'cabang_tujuan_id' => $cabangTujuan,
                'tipe'             => 'transfer',
                'status'           => 'in_transit',
                'qty'              => $qty,
                'qty_diterima'     => null,
                'nilai'            => $nilaiTransfer,
                'ref_type'         => $refData['ref_type'] ?? null,
                'ref_id'           => $refData['ref_id'] ?? null,
                'tgl_kirim'        => $refData['tgl'] ?? now()->toDateString(),
                'tgl_terima'       => null,
                'keterangan'       => $refData['keterangan'] ?? null,
                'jurnal_id'        => $jurnal->id,
                'user_id'          => $refData['user_id'] ?? (auth()->id() ?? 0),
                'created_by'       => $refData['user_id'] ?? (auth()->id() ?? 0),
                'updated_by'       => $refData['user_id'] ?? (auth()->id() ?? 0),
            ]);
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // Public: Terima Transfer (J-25 — IN-TRANSIT → DITERIMA)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Konfirmasi penerimaan transfer di cabang tujuan.
     * Mengubah status mutasi dari in_transit → diterima.
     * Stok cabang tujuan bertambah sebesar qty_diterima.
     *
     * Bila qty_diterima < qty (ada selisih susut/rusak):
     * - Jurnal J-25: (D) Persediaan tujuan / (K) 1133 In-Transit  (sebesar qty_diterima)
     * - Jurnal J-26: (D) 6191 Beban Lainnya / (K) 1133 In-Transit  (sebesar selisih)
     *
     * @param  StokMutasi  $mutasi         Mutasi in_transit yang akan dikonfirmasi
     * @param  float       $qtyDiterima    Kuantitas yang benar-benar diterima
     * @param  array       $refData        ['keterangan', 'tgl_terima']
     * @return StokMutasi                  Mutasi yang sudah diupdate ke status diterima
     *
     * @throws \DomainException  Bila mutasi bukan in_transit atau qty_diterima > qty kirim
     */
    public function terimaTransfer(
        StokMutasi $mutasi,
        float $qtyDiterima,
        array $refData = []
    ): StokMutasi {
        if ($mutasi->status !== 'in_transit') {
            throw new \DomainException(
                "Mutasi [{$mutasi->no_mutasi}] bukan berstatus in_transit, tidak bisa dikonfirmasi."
            );
        }

        if ($qtyDiterima <= 0) {
            throw new \DomainException('Kuantitas diterima harus lebih dari 0.');
        }

        if ($qtyDiterima > (float) $mutasi->qty) {
            throw new \DomainException(
                "Kuantitas diterima ({$qtyDiterima}) tidak boleh melebihi kuantitas kirim ({$mutasi->qty})."
            );
        }

        return DB::transaction(function () use ($mutasi, $qtyDiterima, $refData) {
            $tglTerima    = $refData['tgl_terima'] ?? now()->toDateString();
            $nilaiPerUnit = (float) $mutasi->qty > 0
                ? (float) $mutasi->nilai / (float) $mutasi->qty
                : 0;
            $nilaiDiterima = $qtyDiterima * $nilaiPerUnit;
            $qtySelisih    = (float) $mutasi->qty - $qtyDiterima;
            $nilaiSelisih  = $qtySelisih * $nilaiPerUnit;

            // Tambah stok cabang tujuan (moving average dari nilai yang diterima)
            $this->updateMovingAverage(
                (int) $mutasi->barang_id,
                (int) $mutasi->cabang_tujuan_id,
                $qtyDiterima,
                $nilaiDiterima
            );

            // Posting jurnal J-25: (D) Persediaan tujuan / (K) 1133 In-Transit
            $jurnal = $this->postingJurnalTerimaTansfer(
                (int) $mutasi->barang_id,
                (int) $mutasi->cabang_tujuan_id,
                $qtyDiterima,
                $nilaiDiterima,
                $qtySelisih,
                $nilaiSelisih,
                $refData
            );

            // Update mutasi: status diterima, isi qty_diterima dan tgl_terima
            $mutasi->update([
                'status'       => 'diterima',
                'qty_diterima' => $qtyDiterima,
                'tgl_terima'   => $tglTerima,
                'keterangan'   => $refData['keterangan'] ?? $mutasi->keterangan,
                'jurnal_id'    => $jurnal->id,
                'updated_by'   => $refData['user_id'] ?? (auth()->id() ?? 0),
            ]);

            return $mutasi->fresh();
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // Public: Query Saldo
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Ambil saldo stok saat ini untuk satu barang di satu cabang.
     *
     * @param  int  $barangId
     * @param  int  $cabangId
     * @return float  Saldo qty (0 bila belum ada record)
     */
    public function getSaldo(int $barangId, int $cabangId): float
    {
        $stok = Stok::where('barang_id', $barangId)
            ->where('cabang_id', $cabangId)
            ->first();

        return $stok ? (float) $stok->qty : 0.0;
    }

    /**
     * Ambil nilai rata-rata (moving average cost) per unit.
     *
     * @param  int  $barangId
     * @param  int  $cabangId
     * @return float  Nilai rata-rata per unit (0 bila belum ada record)
     */
    public function getNilaiRata2(int $barangId, int $cabangId): float
    {
        $stok = Stok::where('barang_id', $barangId)
            ->where('cabang_id', $cabangId)
            ->first();

        return $stok ? (float) $stok->nilai_rata2 : 0.0;
    }

    // ──────────────────────────────────────────────────────────────────────
    // Protected: Moving Average
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Update saldo stok dan nilai rata-rata setelah penerimaan barang.
     *
     * Formula moving average:
     *   nilai_rata2_baru = (qty_lama × nilai_lama + qty_masuk × nilai_masuk)
     *                     / (qty_lama + qty_masuk)
     *
     * Catatan: nilaiMasuk adalah total nilai (bukan per unit).
     * Jika barang baru (belum ada di cabang), buat record baru.
     *
     * @param  int    $barangId    ID barang
     * @param  int    $cabangId    ID cabang
     * @param  float  $qtyMasuk   Kuantitas yang masuk
     * @param  float  $nilaiMasuk  Nilai total yang masuk (bukan per unit)
     */
    protected function updateMovingAverage(
        int $barangId,
        int $cabangId,
        float $qtyMasuk,
        float $nilaiMasuk
    ): void {
        // Kunci baris untuk cegah race condition
        $stok = Stok::where('barang_id', $barangId)
            ->where('cabang_id', $cabangId)
            ->lockForUpdate()
            ->first();

        if ($stok) {
            $qtyLama    = (float) $stok->qty;
            $nilaiLama  = (float) $stok->nilai_rata2;
            $qtyBaru    = $qtyLama + $qtyMasuk;

            // Hitung moving average baru
            if ($qtyBaru > 0) {
                $nilaiRata2Baru = ($qtyLama * $nilaiLama + $nilaiMasuk) / $qtyBaru;
            } else {
                $nilaiRata2Baru = $nilaiLama;
            }

            $stok->update([
                'qty'        => $qtyBaru,
                'nilai_rata2' => round($nilaiRata2Baru, 2),
            ]);
        } else {
            // Barang baru di cabang ini — buat record saldo awal
            $nilaiRata2 = $qtyMasuk > 0 ? $nilaiMasuk / $qtyMasuk : 0;

            Stok::create([
                'barang_id'   => $barangId,
                'cabang_id'   => $cabangId,
                'qty'         => $qtyMasuk,
                'nilai_rata2' => round($nilaiRata2, 2),
            ]);
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // Private: Posting Jurnal
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Posting jurnal HPP pemakaian barang (J-14).
     *
     * J-14: (D) HPP Obat & BMHP / (K) Persediaan (cabang)
     */
    private function postingJurnalHpp(
        int $barangId,
        int $cabangId,
        float $qty,
        float $nilaiHpp,
        array $refData
    ): \App\Models\Jurnal {
        $barang = Barang::with(['coaHpp', 'coaPersediaan'])->findOrFail($barangId);

        return $this->jurnalService->posting(
            [
                'tgl'        => $refData['tgl'] ?? now()->toDateString(),
                'cabang_id'  => $cabangId,
                'deskripsi'  => "HPP Pemakaian {$barang->nama} — {$qty} {$barang->satuan}",
                'tipe'       => 'umum',
                'sumber'     => 'otomatis',
                'ref_type'   => $refData['ref_type'] ?? 'stok_mutasi',
                'ref_id'     => $refData['ref_id'] ?? null,
            ],
            [
                // (D) HPP
                [
                    'coa_id' => $barang->coa_hpp_id,
                    'debit'  => $nilaiHpp,
                    'kredit' => 0,
                    'memo'   => "HPP {$barang->nama} × {$qty} {$barang->satuan}",
                ],
                // (K) Persediaan
                [
                    'coa_id' => $barang->coa_persediaan_id,
                    'debit'  => 0,
                    'kredit' => $nilaiHpp,
                    'memo'   => "Keluar persediaan {$barang->nama} × {$qty} {$barang->satuan}",
                ],
            ],
            $refData['user_id'] ?? auth()->id()
        );
    }

    /**
     * Posting jurnal transfer keluar — in_transit (J-24).
     *
     * J-24: (D) 1133 Persediaan dalam Perjalanan / (K) 1131/1132 Persediaan (cabang asal)
     */
    private function postingJurnalTransferKeluar(
        int $barangId,
        int $cabangAsal,
        float $qty,
        float $nilai,
        array $refData
    ): \App\Models\Jurnal {
        $barang = Barang::with('coaPersediaan')->findOrFail($barangId);

        // Cari COA 1133 Persediaan dalam Perjalanan
        $coaInTransit = $this->getCoa('1133');

        return $this->jurnalService->posting(
            [
                'tgl'        => $refData['tgl'] ?? now()->toDateString(),
                'cabang_id'  => $cabangAsal,
                'deskripsi'  => "Transfer keluar — {$barang->nama} × {$qty} {$barang->satuan} (in-transit)",
                'tipe'       => 'umum',
                'sumber'     => 'otomatis',
                'ref_type'   => $refData['ref_type'] ?? 'stok_mutasi',
                'ref_id'     => $refData['ref_id'] ?? null,
            ],
            [
                // (D) 1133 Persediaan dalam Perjalanan
                [
                    'coa_id' => $coaInTransit->id,
                    'debit'  => $nilai,
                    'kredit' => 0,
                    'memo'   => "In-transit: {$barang->nama} × {$qty} {$barang->satuan}",
                ],
                // (K) Persediaan cabang asal
                [
                    'coa_id' => $barang->coa_persediaan_id,
                    'debit'  => 0,
                    'kredit' => $nilai,
                    'memo'   => "Keluar transfer: {$barang->nama} × {$qty} {$barang->satuan}",
                ],
            ],
            $refData['user_id'] ?? auth()->id()
        );
    }

    /**
     * Posting jurnal serah-terima transfer (J-25 dan J-26 bila ada selisih).
     *
     * J-25: (D) 1131/1132 Persediaan tujuan / (K) 1133 In-Transit  (sebesar qty diterima)
     * J-26: (D) 6191 Beban Lainnya / (K) 1133 In-Transit  (sebesar selisih susut/rusak)
     */
    private function postingJurnalTerimaTansfer(
        int $barangId,
        int $cabangTujuan,
        float $qtyDiterima,
        float $nilaiDiterima,
        float $qtySelisih,
        float $nilaiSelisih,
        array $refData
    ): \App\Models\Jurnal {
        $barang       = Barang::with('coaPersediaan')->findOrFail($barangId);
        $coaInTransit = $this->getCoa('1133');

        // Baris jurnal — selalu ada J-25
        $details = [
            // (D) Persediaan tujuan
            [
                'coa_id' => $barang->coa_persediaan_id,
                'debit'  => $nilaiDiterima,
                'kredit' => 0,
                'memo'   => "Terima transfer: {$barang->nama} × {$qtyDiterima} {$barang->satuan}",
            ],
        ];

        // (K) 1133 total = nilai diterima + nilai selisih
        $nilaiKreditInTransit = $nilaiDiterima + $nilaiSelisih;

        $details[] = [
            'coa_id' => $coaInTransit->id,
            'debit'  => 0,
            'kredit' => $nilaiKreditInTransit,
            'memo'   => "Tutup in-transit: {$barang->nama}",
        ];

        // Bila ada selisih susut/rusak — tambah J-26
        if ($qtySelisih > 0) {
            $coaBebanLainnya = $this->getCoa('6191');

            $details[] = [
                'coa_id' => $coaBebanLainnya->id,
                'debit'  => $nilaiSelisih,
                'kredit' => 0,
                'memo'   => "Selisih transfer {$barang->nama}: {$qtySelisih} {$barang->satuan} (susut/rusak)",
            ];
        }

        return $this->jurnalService->posting(
            [
                'tgl'        => $refData['tgl_terima'] ?? now()->toDateString(),
                'cabang_id'  => $cabangTujuan,
                'deskripsi'  => "Serah-terima transfer — {$barang->nama} × {$qtyDiterima} {$barang->satuan}",
                'tipe'       => 'umum',
                'sumber'     => 'otomatis',
                'ref_type'   => $refData['ref_type'] ?? 'stok_mutasi',
                'ref_id'     => $refData['ref_id'] ?? null,
            ],
            $details,
            $refData['user_id'] ?? auth()->id()
        );
    }

    // ──────────────────────────────────────────────────────────────────────
    // Private: Generate Nomor Mutasi
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Generate nomor mutasi berikutnya: MUT-YYYYMM-NNNN.
     *
     * Menggunakan lockForUpdate untuk mencegah nomor ganda di lingkungan paralel.
     *
     * @param  string  $tgl  Tanggal mutasi format YYYY-MM-DD
     * @return string  Nomor mutasi baru
     */
    private function generateNoMutasi(string $tgl): string
    {
        $periode = date('Ym', strtotime($tgl));

        $terakhir = StokMutasi::where('no_mutasi', 'like', "MUT-{$periode}-%")
            ->lockForUpdate()
            ->orderByDesc('no_mutasi')
            ->value('no_mutasi');

        if ($terakhir) {
            $urutTerakhir = (int) substr($terakhir, -4);
            $urutBaru     = $urutTerakhir + 1;
        } else {
            $urutBaru = 1;
        }

        return sprintf('MUT-%s-%04d', $periode, $urutBaru);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Private: Lookup COA
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Cari COA berdasarkan kode akun.
     * Lempar DomainException bila tidak ditemukan atau tidak aktif.
     *
     * @param  string  $kodeAkun  Kode akun (mis: '1133', '6191')
     * @return Coa
     *
     * @throws \DomainException
     */
    private function getCoa(string $kodeAkun): Coa
    {
        $coa = Coa::where('kode_akun', $kodeAkun)->where('aktif', true)->first();

        if (! $coa) {
            throw new \DomainException(
                "COA kode [{$kodeAkun}] tidak ditemukan atau tidak aktif. "
                . "Pastikan COA sudah di-seed sebelum menggunakan StokService."
            );
        }

        return $coa;
    }
}
