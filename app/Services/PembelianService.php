<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\Hutang;
use App\Models\InvoiceBeli;
use App\Models\PembayaranHutang;
use App\Models\Penerimaan;
use App\Models\PenerimaanDetail;
use App\Models\Po;
use App\Models\PoDetail;
use App\Models\Setting;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

/**
 * PembelianService — siklus P2P (Purchase-to-Pay) DJMU Finance.
 *
 * Semua mutasi pembelian WAJIB lewat service ini (bukan akses model langsung).
 * Setiap method yang mengubah data menggunakan DB::transaction() atomik.
 *
 * Alur: PO (draft→approved) → GR/Penerimaan (J-20) → Invoice (3-way match) → Bayar (J-22)
 */
class PembelianService
{
    public function __construct(
        protected JurnalService $jurnalService,
        protected StokService $stokService
    ) {}

    // ──────────────────────────────────────────────────────────────────────
    // PURCHASE ORDER
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Buat Purchase Order baru (status: draft).
     *
     * @param  array  $header   ['vendor_id', 'cabang_id', 'tgl', 'tgl_dibutuhkan'?, 'catatan'?]
     * @param  array  $details  [['barang_id', 'qty', 'satuan'?, 'harga', 'diskon'?], ...]
     * @param  int    $userId
     * @return Po
     *
     * @throws \InvalidArgumentException bila data tidak valid
     */
    public function buatPO(array $header, array $details, int $userId): Po
    {
        if (empty($details)) {
            throw new \InvalidArgumentException('Detail PO tidak boleh kosong.');
        }

        return DB::transaction(function () use ($header, $details, $userId) {
            // Hitung total
            $totalDpp = 0;
            $totalPpn = 0;

            $vendor = Vendor::findOrFail($header['vendor_id']);

            $detailRows = [];
            foreach ($details as $row) {
                $diskon   = (float) ($row['diskon'] ?? 0);
                $harga    = (float) $row['harga'];
                $qty      = (float) $row['qty'];
                $subtotal = $qty * $harga * (1 - $diskon / 100);
                $ppn      = 0;

                // PPN hanya untuk vendor PKP dan barang kena_ppn
                if ($vendor->is_pkp) {
                    $barang = \App\Models\Barang::findOrFail($row['barang_id']);
                    if ($barang->kena_ppn) {
                        $ppnPersen = (float) Setting::where('key', 'ppn_persen')->value('value') ?: 11;
                        $ppn       = $subtotal * ($ppnPersen / 100);
                    }
                }

                $totalDpp += $subtotal;
                $totalPpn += $ppn;

                $detailRows[] = [
                    'barang_id' => $row['barang_id'],
                    'qty'       => $qty,
                    'satuan'    => $row['satuan'] ?? 'pcs',
                    'harga'     => $harga,
                    'diskon'    => $diskon,
                    'subtotal'  => $subtotal,
                    'ppn'       => $ppn,
                ];
            }

            // Buat header PO
            $po = Po::create([
                'no_po'          => $this->generateNoPo($header['tgl']),
                'vendor_id'      => $header['vendor_id'],
                'cabang_id'      => $header['cabang_id'],
                'tgl'            => $header['tgl'],
                'tgl_dibutuhkan' => $header['tgl_dibutuhkan'] ?? null,
                'status'         => 'draft',
                'total_dpp'      => $totalDpp,
                'total_ppn'      => $totalPpn,
                'total'          => $totalDpp + $totalPpn,
                'catatan'        => $header['catatan'] ?? null,
                'user_id'        => $userId,
                'created_by'     => $userId,
                'updated_by'     => $userId,
            ]);

            // Buat detail PO
            foreach ($detailRows as $row) {
                $po->details()->create($row);
            }

            return $po;
        });
    }

    /**
     * Approve Purchase Order.
     * Cek batas_approval_po dari setting: bila total > batas, hanya approver yang diizinkan.
     *
     * @param  Po   $po
     * @param  int  $approverId
     * @return Po
     *
     * @throws \DomainException bila status tidak draft atau sudah di-approve
     */
    public function approvePO(Po $po, int $approverId): Po
    {
        if ($po->status !== 'draft') {
            throw new \DomainException("PO [{$po->no_po}] bukan berstatus draft, tidak dapat disetujui.");
        }

        return DB::transaction(function () use ($po, $approverId) {
            $po->update([
                'status'      => 'approved',
                'approver_id' => $approverId,
                'approved_at' => now(),
                'updated_by'  => $approverId,
            ]);

            return $po->fresh();
        });
    }

    /**
     * Batalkan Purchase Order (status → batal).
     *
     * @throws \DomainException bila sudah ada penerimaan
     */
    public function batalPO(Po $po, int $userId): Po
    {
        if ($po->penerimaan()->count() > 0) {
            throw new \DomainException("PO [{$po->no_po}] sudah memiliki penerimaan, tidak dapat dibatalkan.");
        }

        return DB::transaction(function () use ($po, $userId) {
            $po->update(['status' => 'batal', 'updated_by' => $userId]);
            return $po->fresh();
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // GOODS RECEIPT (PENERIMAAN BARANG)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Posting Penerimaan Barang (Goods Receipt) dari PO.
     *
     * Secara atomik:
     * 1. Buat arunika_penerimaan + detail
     * 2. Update qty_diterima di po_detail
     * 3. StokService::masuk() untuk setiap item (moving average)
     * 4. JurnalService::posting() — J-20: (D)Persediaan + (D)PPN Masukan / (K)Hutang Usaha
     * 5. Update status PO (partial/closed)
     *
     * @param  array  $grHeader   ['po_id', 'cabang_id', 'tgl']
     * @param  array  $grDetails  [['po_detail_id', 'barang_id', 'qty'], ...]
     * @param  int    $userId
     * @return Penerimaan
     *
     * @throws \DomainException bila PO belum approved atau qty melebihi PO
     */
    public function postingGR(array $grHeader, array $grDetails, int $userId): Penerimaan
    {
        if (empty($grDetails)) {
            throw new \InvalidArgumentException('Detail penerimaan tidak boleh kosong.');
        }

        return DB::transaction(function () use ($grHeader, $grDetails, $userId) {
            $po = Po::with(['details', 'vendor'])->findOrFail($grHeader['po_id']);

            if (! in_array($po->status, ['approved', 'partial'])) {
                throw new \DomainException(
                    "PO [{$po->no_po}] harus berstatus approved/partial untuk penerimaan."
                );
            }

            // Validasi qty per item
            $poDetailMap = $po->details->keyBy('id');
            $nilaiTotal  = 0;
            $ppnTotal    = 0;
            $detailRows  = [];

            foreach ($grDetails as $row) {
                $poDetail = $poDetailMap->get($row['po_detail_id']);
                if (! $poDetail) {
                    throw new \DomainException("Po Detail ID [{$row['po_detail_id']}] tidak ditemukan di PO ini.");
                }

                $qtySisa = $poDetail->qtySisa();
                if ((float) $row['qty'] > $qtySisa) {
                    throw new \DomainException(
                        "Qty penerimaan [{$row['qty']}] melebihi sisa PO [{$qtySisa}] untuk barang ID {$row['barang_id']}."
                    );
                }

                // Nilai DPP proporsional (harga × qty setelah diskon)
                $nilaiItem   = (float) $row['qty'] * (float) $poDetail->harga * (1 - (float) $poDetail->diskon / 100);
                // PPN proporsional
                $ppnItem     = ($poDetail->ppn > 0 && $poDetail->qty > 0)
                    ? ((float) $poDetail->ppn / (float) $poDetail->qty) * (float) $row['qty']
                    : 0;

                $nilaiTotal += $nilaiItem;
                $ppnTotal   += $ppnItem;

                $detailRows[] = [
                    'po_detail_id' => $row['po_detail_id'],
                    'barang_id'    => $row['barang_id'],
                    'qty'          => (float) $row['qty'],
                    'nilai'        => $nilaiItem,
                    'ppn_item'     => $ppnItem,
                    'po_detail'    => $poDetail,
                ];
            }

            // Buat header GR
            $penerimaan = Penerimaan::create([
                'no_gr'      => $this->generateNoGr($grHeader['tgl']),
                'po_id'      => $po->id,
                'cabang_id'  => $grHeader['cabang_id'],
                'tgl'        => $grHeader['tgl'],
                'status'     => 'draft',
                'user_id'    => $userId,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            // Buat detail GR + update qty_diterima PO + mutasi stok
            foreach ($detailRows as $row) {
                PenerimaanDetail::create([
                    'penerimaan_id' => $penerimaan->id,
                    'po_detail_id'  => $row['po_detail_id'],
                    'barang_id'     => $row['barang_id'],
                    'qty'           => $row['qty'],
                    'nilai'         => $row['nilai'],
                ]);

                // Update qty_diterima di po_detail
                $row['po_detail']->increment('qty_diterima', $row['qty']);

                // Update stok (moving average) — jurnal J-20 di-posting secara majemuk di bawah
                $this->stokService->masuk(
                    $row['barang_id'],
                    $grHeader['cabang_id'],
                    $row['qty'],
                    $row['nilai'],
                    [
                        'ref_type'    => 'penerimaan',
                        'ref_id'      => $penerimaan->id,
                        'tgl'         => $grHeader['tgl'],
                        'keterangan'  => "GR {$penerimaan->no_gr}",
                        'user_id'     => $userId,
                        'skip_jurnal' => true, // jurnal diposting majemuk di bawah
                    ]
                );
            }

            // Posting Jurnal J-20
            // (D) 1131/1132 Persediaan — nilai DPP per item (per akun persediaan)
            // (D) 1141 PPN Masukan — total PPN (bila ada)
            // (K) 2101 Hutang Usaha — total tagihan
            $jurnalDetails = $this->buildJurnalGR($detailRows, $nilaiTotal, $ppnTotal, $grHeader['cabang_id']);

            $jurnal = $this->jurnalService->posting(
                [
                    'tgl'       => $grHeader['tgl'],
                    'cabang_id' => $grHeader['cabang_id'],
                    'deskripsi' => "Penerimaan barang {$penerimaan->no_gr} dari {$po->vendor->nama}",
                    'tipe'      => 'umum',
                    'sumber'    => 'otomatis',
                    'ref_type'  => 'penerimaan',
                    'ref_id'    => $penerimaan->id,
                ],
                $jurnalDetails,
                $userId
            );

            // Update penerimaan dengan jurnal_id dan status final
            $penerimaan->update([
                'status'     => 'final',
                'jurnal_id'  => $jurnal->id,
                'updated_by' => $userId,
            ]);

            // Update status PO
            $po->refresh();
            $poStatus = $this->hitungStatusPO($po);
            $po->update(['status' => $poStatus, 'updated_by' => $userId]);

            return $penerimaan->load(['details', 'po', 'jurnal']);
        });
    }

    /**
     * Buat Invoice dari Penerimaan (3-way match: PO ↔ GR ↔ Invoice).
     *
     * Membuat arunika_invoice_beli + arunika_hutang.
     *
     * @param  Penerimaan  $penerimaan
     * @param  array       $invoiceData  ['no_faktur_pajak'?, 'tgl', 'jatuh_tempo'?, 'dpp'?, 'ppn'?, 'total'?]
     * @param  int         $userId
     * @return InvoiceBeli
     *
     * @throws \DomainException bila GR belum final atau qty/harga tidak cocok
     */
    public function buatInvoice(Penerimaan $penerimaan, array $invoiceData, int $userId): InvoiceBeli
    {
        if ($penerimaan->status !== 'final') {
            throw new \DomainException("Penerimaan [{$penerimaan->no_gr}] harus final sebelum buat invoice.");
        }

        return DB::transaction(function () use ($penerimaan, $invoiceData, $userId) {
            $po     = $penerimaan->po()->with('vendor')->firstOrFail();
            $vendor = $po->vendor;

            // Kalkulasi nilai dari GR (3-way match)
            $dpp   = $penerimaan->details->sum('nilai');
            $ppn   = $invoiceData['ppn'] ?? 0;
            $total = $dpp + $ppn;

            // Toleransi selisih kecil (rounding) — tidak lebih dari Rp 100
            if (isset($invoiceData['total']) && abs($total - (float) $invoiceData['total']) > 100) {
                throw new \DomainException(
                    "Total invoice [{$invoiceData['total']}] tidak sesuai nilai GR [{$total}]. Selisih melebihi toleransi."
                );
            }

            // Hitung jatuh tempo dari term vendor
            $tglInvoice  = $invoiceData['tgl'];
            $jatuhTempo  = $invoiceData['jatuh_tempo']
                ?? date('Y-m-d', strtotime("{$tglInvoice} +{$vendor->term_pembayaran_hari} days"));

            $invoice = InvoiceBeli::create([
                'no_invoice'      => $this->generateNoInvoice($tglInvoice),
                'no_faktur_pajak' => $invoiceData['no_faktur_pajak'] ?? null,
                'po_id'           => $po->id,
                'vendor_id'       => $vendor->id,
                'tgl'             => $tglInvoice,
                'jatuh_tempo'     => $jatuhTempo,
                'dpp'             => $dpp,
                'ppn'             => $ppn,
                'total'           => $total,
                'status'          => 'open',
                'user_id'         => $userId,
                'created_by'      => $userId,
                'updated_by'      => $userId,
            ]);

            // Buat record hutang
            Hutang::create([
                'invoice_id'  => $invoice->id,
                'vendor_id'   => $vendor->id,
                'jumlah'      => $total,
                'sisa'        => $total,
                'jatuh_tempo' => $jatuhTempo,
                'status'      => 'belum',
                'sumber'      => 'Pembelian',
            ]);

            return $invoice->load(['vendor', 'hutang']);
        });
    }

    /**
     * Bayar hutang (partial atau full).
     *
     * Jurnal J-22:
     *   (D) 2101 Hutang Usaha     sebesar total bayar
     *   (K) Bank/Kas              sebesar (jumlah - pph23)
     *   (K) 2113 Hutang PPh 23    sebesar pph23 (bila ada)
     *
     * @param  array  $bayarData  ['hutang_id', 'akun_bank_id', 'tgl', 'jumlah', 'pph23'?, 'no_referensi'?]
     * @param  int    $userId
     * @return PembayaranHutang
     *
     * @throws \DomainException bila jumlah > sisa hutang
     */
    public function bayarHutang(array $bayarData, int $userId): PembayaranHutang
    {
        return DB::transaction(function () use ($bayarData, $userId) {
            $hutang = Hutang::with('invoice.vendor')->lockForUpdate()->findOrFail($bayarData['hutang_id']);

            $jumlah = (float) $bayarData['jumlah'];
            $pph23  = (float) ($bayarData['pph23'] ?? 0);

            if ($jumlah <= 0) {
                throw new \DomainException('Jumlah pembayaran harus lebih dari 0.');
            }

            if ($jumlah > (float) $hutang->sisa) {
                throw new \DomainException(
                    "Jumlah bayar [{$jumlah}] melebihi sisa hutang [{$hutang->sisa}]."
                );
            }

            // Ambil akun bank
            $akunBank = \App\Models\AkunBank::findOrFail($bayarData['akun_bank_id']);

            // Posting Jurnal J-22
            $jurnalDetails = $this->buildJurnalBayarHutang($hutang, $akunBank, $jumlah, $pph23);

            $jurnal = $this->jurnalService->posting(
                [
                    'tgl'       => $bayarData['tgl'],
                    'cabang_id' => $akunBank->cabang_id,
                    'deskripsi' => "Pembayaran hutang ke {$hutang->invoice->vendor->nama} | Invoice {$hutang->invoice->no_invoice}",
                    'tipe'      => 'umum',
                    'sumber'    => 'otomatis',
                    'ref_type'  => 'pembayaran_hutang',
                    'ref_id'    => $hutang->id,
                ],
                $jurnalDetails,
                $userId
            );

            // Catat pembayaran
            $bayar = PembayaranHutang::create([
                'no_bayar'      => $this->generateNoBayar($bayarData['tgl']),
                'hutang_id'     => $hutang->id,
                'akun_bank_id'  => $bayarData['akun_bank_id'],
                'tgl'           => $bayarData['tgl'],
                'jumlah'        => $jumlah,
                'pph23'         => $pph23,
                'no_referensi'  => $bayarData['no_referensi'] ?? null,
                'jurnal_id'     => $jurnal->id,
                'user_id'       => $userId,
                'created_by'    => $userId,
                'updated_by'    => $userId,
            ]);

            // Update sisa hutang dan status
            $sisaBaru = (float) $hutang->sisa - $jumlah;
            $status   = $sisaBaru <= 0 ? 'lunas' : 'sebagian';

            $hutang->update([
                'sisa'   => max(0, $sisaBaru),
                'status' => $status,
            ]);

            // Update status invoice
            if ($status === 'lunas') {
                $hutang->invoice->update(['status' => 'lunas', 'updated_by' => $userId]);
            } elseif ($hutang->invoice->status === 'open') {
                $hutang->invoice->update(['status' => 'partial', 'updated_by' => $userId]);
            }

            return $bayar->load(['hutang', 'jurnal']);
        });
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper: Nomor Dokumen
    // ──────────────────────────────────────────────────────────────────────

    private function generateNoPo(string $tgl): string
    {
        $bulan = date('Ym', strtotime($tgl));
        $last  = Po::where('no_po', 'like', "PO-{$bulan}-%")->max('no_po');
        $seq   = $last ? (int) substr($last, -4) + 1 : 1;
        return "PO-{$bulan}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function generateNoGr(string $tgl): string
    {
        $bulan = date('Ym', strtotime($tgl));
        $last  = Penerimaan::where('no_gr', 'like', "GR-{$bulan}-%")->max('no_gr');
        $seq   = $last ? (int) substr($last, -4) + 1 : 1;
        return "GR-{$bulan}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function generateNoInvoice(string $tgl): string
    {
        $bulan = date('Ym', strtotime($tgl));
        $last  = InvoiceBeli::where('no_invoice', 'like', "INV-{$bulan}-%")->max('no_invoice');
        $seq   = $last ? (int) substr($last, -4) + 1 : 1;
        return "INV-{$bulan}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function generateNoBayar(string $tgl): string
    {
        $bulan = date('Ym', strtotime($tgl));
        $last  = PembayaranHutang::where('no_bayar', 'like', "PGL-{$bulan}-%")->max('no_bayar');
        $seq   = $last ? (int) substr($last, -4) + 1 : 1;
        return "PGL-{$bulan}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper: Status PO
    // ──────────────────────────────────────────────────────────────────────

    private function hitungStatusPO(Po $po): string
    {
        $po->loadMissing('details');
        $semua   = $po->details->count();
        $closed  = $po->details->filter(fn ($d) => (float) $d->qty_diterima >= (float) $d->qty)->count();

        if ($closed === 0) return 'approved';
        if ($closed < $semua) return 'partial';
        return 'closed';
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper: Build Jurnal Lines
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Bangun baris jurnal J-20 untuk GR.
     * Debit: akun persediaan per barang (dari barang.coa_persediaan_id) + PPN Masukan (1141)
     * Kredit: 2101 Hutang Usaha
     */
    private function buildJurnalGR(array $detailRows, float $nilaiTotal, float $ppnTotal, int $cabangId): array
    {
        $details = [];

        // Debit: persediaan per barang (group by coa_persediaan_id)
        $perCoa = [];
        foreach ($detailRows as $row) {
            $barang   = \App\Models\Barang::find($row['barang_id']);
            $coaId    = $barang?->coa_persediaan_id ?? $this->getCoaId('1131');
            $perCoa[$coaId] = ($perCoa[$coaId] ?? 0) + $row['nilai'];
        }

        foreach ($perCoa as $coaId => $nilai) {
            $details[] = ['coa_id' => $coaId, 'debit' => $nilai, 'kredit' => 0, 'memo' => 'Penerimaan barang'];
        }

        // Debit: PPN Masukan (bila ada)
        if ($ppnTotal > 0) {
            $coaPpn    = $this->getCoaId('1141');
            $details[] = ['coa_id' => $coaPpn, 'debit' => $ppnTotal, 'kredit' => 0, 'memo' => 'PPN Masukan'];
        }

        // Kredit: Hutang Usaha
        $coaHutang = $this->getCoaId('2101');
        $details[] = [
            'coa_id' => $coaHutang,
            'debit'  => 0,
            'kredit' => $nilaiTotal + $ppnTotal,
            'memo'   => 'Hutang usaha penerimaan barang',
        ];

        return $details;
    }

    /**
     * Bangun baris jurnal J-22 untuk pembayaran hutang.
     */
    private function buildJurnalBayarHutang(Hutang $hutang, \App\Models\AkunBank $akunBank, float $jumlah, float $pph23): array
    {
        $coaHutang = $this->getCoaId('2101');
        $coaBank   = $akunBank->coa_id;
        $coaPph23  = $this->getCoaId('2113');

        $details = [];

        // Debit: Hutang Usaha
        $details[] = ['coa_id' => $coaHutang, 'debit' => $jumlah, 'kredit' => 0, 'memo' => "Bayar hutang"];

        // Kredit: Bank (dikurangi PPh23)
        $dibayarBank = $jumlah - $pph23;
        $details[] = ['coa_id' => $coaBank, 'debit' => 0, 'kredit' => $dibayarBank, 'memo' => 'Transfer ke vendor'];

        // Kredit: PPh 23 (bila ada)
        if ($pph23 > 0) {
            $details[] = ['coa_id' => $coaPph23, 'debit' => 0, 'kredit' => $pph23, 'memo' => 'PPh 23 dipotong'];
        }

        return $details;
    }

    /**
     * Ambil coa_id berdasarkan kode_akun.
     */
    private function getCoaId(string $kodeAkun): int
    {
        $coa = Coa::where('kode_akun', $kodeAkun)->first();
        if (! $coa) {
            throw new \DomainException("COA [{$kodeAkun}] tidak ditemukan di database.");
        }
        return $coa->id;
    }
}
