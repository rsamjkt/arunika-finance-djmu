<?php

namespace App\Livewire\Kasir;

use App\Models\Barang;
use App\Models\Cabang;
use App\Models\PiutangPasien;
use App\Models\Stok;
use App\Services\KasirService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * KasirHarian — Komponen Livewire UTAMA kasir transaksi per-pasien.
 *
 * Fitur kritis:
 * - Grid obat dinamis: array $rows dengan wire:key per baris
 * - Computed totalObat, totalTagihan, sisaBayar
 * - Real-time saat pasien_ref diisi → cari piutang lama (ar_bayar default)
 * - Validasi stok per baris: qty > stok_tersedia → error merah
 * - Anti double-submit: $submitting flag
 * - Submit atomik: KasirService::simpanKasir()
 */
final class KasirHarian extends Component
{
    // ── Header ───────────────────────────────────────────────────────────
    #[Validate('required|exists:arunika_cabang,id')]
    public int|string $cabang_id = '';

    #[Validate('required|date')]
    public string $tgl = '';

    #[Validate('required|in:P,S,M')]
    public string $shift = 'P';

    #[Validate('required')]
    public int|string $petugas_id = '';

    public string $pasien_ref  = '';
    public string $nama_pasien = '';
    public string $jadwal_hd   = '';

    #[Validate('required|in:BPJS,Swasta,Asuransi')]
    public string $jaminan = 'BPJS';

    #[Validate('numeric|min:0')]
    public string $tarif = '0';

    #[Validate('numeric|min:0')]
    public string $cash = '0';

    #[Validate('numeric|min:0')]
    public string $transfer = '0';

    #[Validate('numeric|min:0')]
    public string $ar_bayar = '0';

    public string $keterangan = '';
    public string $no_rawat   = '';

    // ── Grid Obat ─────────────────────────────────────────────────────────
    /** @var array[] [['barang_id','barang_nama','qty','harga','penjamin','jumlah','stok_tersedia','stok_error'], ...] */
    public array $rows = [];

    // ── State ─────────────────────────────────────────────────────────────
    public bool $submitting = false;
    /** Cache stok per barang_id@cabang untuk menghindari N+1 query per baris */
    public array $stokCache = [];

    public function mount(): void
    {
        if (! auth()->user()->can('kasir.create')) {
            abort(403, 'Tidak ada izin mengakses kasir.');
        }

        $this->tgl       = now()->toDateString();
        $this->petugas_id = auth()->id();

        // Isi cabang default dari user (bila user punya relasi cabang)
        $user = auth()->user();
        if (method_exists($user, 'cabang') && $user->cabang) {
            $this->cabang_id = $user->cabang->id;
        }

        $this->addRow();
    }

    // ── Grid ──────────────────────────────────────────────────────────────

    public function addRow(): void
    {
        $this->rows[] = [
            'barang_id'      => '',
            'barang_nama'    => '',
            'qty'            => '1',
            'harga'          => '0',
            'penjamin'       => 'PT',
            'jumlah'         => '0',
            'stok_tersedia'  => 0,
            'stok_error'     => '',
        ];
    }

    public function removeRow(int $i): void
    {
        unset($this->rows[$i]);
        $this->rows = array_values($this->rows);
    }

    /**
     * Dipanggil saat barang_id berubah — isi harga & stok dari DB.
     */
    public function updateBarang(int $i): void
    {
        $barangId = $this->rows[$i]['barang_id'] ?? null;
        if (! $barangId) return;

        $barang = Barang::aktif()->find($barangId);
        if (! $barang) return;

        $this->rows[$i]['barang_nama'] = $barang->nama;
        $this->rows[$i]['harga']       = (string) $barang->harga_jual;

        // Cek stok
        $this->refreshStokBaris($i);
        $this->hitungBaris($i);
    }

    public function updateQtyHarga(int $i): void
    {
        $this->refreshStokBaris($i);
        $this->hitungBaris($i);
    }

    private function refreshStokBaris(int $i): void
    {
        $barangId = (int) ($this->rows[$i]['barang_id'] ?? 0);
        $cabangId = (int) $this->cabang_id;

        if (! $barangId || ! $cabangId) {
            $this->rows[$i]['stok_tersedia'] = 0;
            $this->rows[$i]['stok_error']    = '';
            return;
        }

        $key = "{$barangId}@{$cabangId}";
        if (! isset($this->stokCache[$key])) {
            $stok                   = Stok::where('barang_id', $barangId)->where('cabang_id', $cabangId)->first();
            $this->stokCache[$key]  = $stok ? (float) $stok->qty : 0;
        }

        $stokQty = $this->stokCache[$key];
        $qtyDiminta = (float) ($this->rows[$i]['qty'] ?? 0);

        $this->rows[$i]['stok_tersedia'] = $stokQty;
        $this->rows[$i]['stok_error']    = $qtyDiminta > $stokQty
            ? "Stok hanya {$stokQty}, diminta {$qtyDiminta}"
            : '';
    }

    private function hitungBaris(int $i): void
    {
        $qty   = (float) ($this->rows[$i]['qty']   ?? 0);
        $harga = (float) ($this->rows[$i]['harga'] ?? 0);
        $this->rows[$i]['jumlah'] = (string) ($qty * $harga);
    }

    // ── Pasien Ref → cari piutang lama ────────────────────────────────────

    public function updatedPasienRef(): void
    {
        if (! $this->pasien_ref || ! $this->cabang_id) return;

        $totalPiutang = PiutangPasien::where('pasien_ref', $this->pasien_ref)
            ->where('cabang_id', $this->cabang_id)
            ->whereIn('status', ['belum', 'sebagian'])
            ->sum('sisa');

        if ($totalPiutang > 0) {
            $this->ar_bayar = (string) $totalPiutang;
        }
    }

    public function updatedJaminan(): void
    {
        // Reset tarif sesuai jaminan bila perlu (opsional — bisa tambah auto-fill dari arunika_tarif)
    }

    public function updatedCabangId(): void
    {
        // Clear stok cache saat cabang berubah
        $this->stokCache = [];
        foreach (array_keys($this->rows) as $i) {
            $this->refreshStokBaris($i);
        }
    }

    // ── Computed ─────────────────────────────────────────────────────────

    #[Computed]
    public function totalObat(): float
    {
        return collect($this->rows)->sum(fn ($r) => (float) ($r['jumlah'] ?? 0));
    }

    #[Computed]
    public function totalTagihan(): float
    {
        return (float) $this->tarif + $this->totalObat();
    }

    #[Computed]
    public function sisaBayar(): float
    {
        $dibayar = (float) $this->cash + (float) $this->transfer + (float) $this->ar_bayar;
        return max(0, $this->totalTagihan() - $dibayar);
    }

    #[Computed]
    public function arBulanIni(): float
    {
        return $this->sisaBayar();
    }

    #[Computed]
    public function cabangList(): \Illuminate\Database\Eloquent\Collection
    {
        return Cabang::where('aktif', true)->orderBy('nama')->get(['id', 'nama']);
    }

    #[Computed]
    public function barangList(): \Illuminate\Database\Eloquent\Collection
    {
        return Barang::aktif()->orderBy('nama')->get(['id', 'nama', 'satuan', 'harga_jual']);
    }

    #[Computed]
    public function adaStokError(): bool
    {
        return collect($this->rows)->contains(fn ($r) => ! empty($r['stok_error']));
    }

    // ── Simpan ────────────────────────────────────────────────────────────

    public function simpan(): void
    {
        if ($this->submitting) return;

        $this->validate();
        $this->validateRows();

        if ($this->adaStokError()) {
            $this->addError('stok', 'Perbaiki error stok pada baris obat sebelum menyimpan.');
            return;
        }

        $this->submitting = true;

        try {
            $obatRows = collect($this->rows)
                ->filter(fn ($r) => ! empty($r['barang_id']) && (float) ($r['qty'] ?? 0) > 0)
                ->map(fn ($r) => [
                    'barang_id' => (int) $r['barang_id'],
                    'qty'       => (float) $r['qty'],
                    'harga'     => (float) $r['harga'],
                    'penjamin'  => $r['penjamin'] ?? 'PT',
                ])
                ->toArray();

            $kasir = app(KasirService::class)->simpanKasir(
                [
                    'cabang_id'   => (int) $this->cabang_id,
                    'tgl'         => $this->tgl,
                    'shift'       => $this->shift,
                    'petugas_id'  => (int) $this->petugas_id,
                    'pasien_ref'  => $this->pasien_ref ?: null,
                    'nama_pasien' => $this->nama_pasien,
                    'jadwal_hd'   => $this->jadwal_hd ?: null,
                    'jaminan'     => $this->jaminan,
                    'tarif'       => (float) $this->tarif,
                    'cash'        => (float) $this->cash,
                    'transfer'    => (float) $this->transfer,
                    'ar_bayar'    => (float) $this->ar_bayar,
                    'keterangan'  => $this->keterangan ?: null,
                    'no_rawat'    => $this->no_rawat ?: null,
                ],
                $obatRows,
                auth()->id()
            );

            session()->flash('ok', "Transaksi {$kasir->no_transaksi} berhasil disimpan.");
            $this->redirect(route('kasir.index'));
        } catch (\DomainException $e) {
            $this->addError('umum', $e->getMessage());
        } catch (\Throwable $e) {
            $this->addError('umum', 'Terjadi kesalahan: ' . $e->getMessage());
        } finally {
            $this->submitting = false;
        }
    }

    private function validateRows(): void
    {
        foreach ($this->rows as $i => $row) {
            if (! empty($row['barang_id']) && (float) ($row['qty'] ?? 0) <= 0) {
                $this->addError("rows.{$i}.qty", 'Qty harus lebih dari 0.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            throw new \InvalidArgumentException('Periksa kembali baris obat.');
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.kasir.kasir-harian')->layout('layouts.app', ['title' => 'Transaksi Kasir']);
    }
}
