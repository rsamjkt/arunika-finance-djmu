<?php

namespace App\Livewire\Persediaan;

use App\Models\Barang;
use App\Models\Cabang;
use App\Models\StokMutasi;
use App\Services\StokService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Rule;
use Livewire\Component;

/**
 * Komponen Livewire full-page: Form Transfer Stok Antar-Cabang.
 *
 * Alur:
 * 1. Pilih barang, cabang asal, cabang tujuan, qty, keterangan
 * 2. Validasi: stok cukup, cabang asal ≠ tujuan
 * 3. Submit: panggil StokService::transferKeluar()
 * 4. Tampilkan konfirmasi dengan nomor mutasi + status in_transit
 *
 * Middleware: permission:persediaan.transfer
 */
class TransferStok extends Component
{
    // ── State Form ────────────────────────────────────────────────────────
    #[Rule(['required', 'exists:arunika_barang,id'])]
    public int|string $barang_id = '';

    #[Rule(['required', 'exists:arunika_cabang,id'])]
    public int|string $cabang_asal_id = '';

    #[Rule(['required', 'exists:arunika_cabang,id'])]
    public int|string $cabang_tujuan_id = '';

    #[Rule(['required', 'numeric', 'min:0.01'])]
    public float|string $qty = '';

    #[Rule(['nullable', 'string', 'max:500'])]
    public string $keterangan = '';

    // ── State UI ──────────────────────────────────────────────────────────
    public ?string  $pesanSukses   = null;
    public ?string  $pesanError    = null;
    public ?float   $saldoTersedia = null;
    public ?StokMutasi $mutasiTerakhir = null;

    /**
     * Inisialisasi komponen.
     */
    public function mount(): void
    {
        if (! auth()->user()->can('persediaan.transfer')) {
            abort(403, 'Tidak ada izin untuk melakukan transfer stok.');
        }
    }

    /**
     * Render view komponen.
     */
    public function render()
    {
        return view('livewire.persediaan.transfer-stok')
            ->layout('layouts.app', ['title' => 'Transfer Stok']);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Computed Properties
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Daftar semua barang aktif untuk dropdown.
     */
    #[Computed]
    public function listBarang(): \Illuminate\Database\Eloquent\Collection
    {
        return Barang::where('aktif', true)->orderBy('nama')->get();
    }

    /**
     * Daftar semua cabang aktif untuk dropdown.
     */
    #[Computed]
    public function listCabang(): \Illuminate\Database\Eloquent\Collection
    {
        return Cabang::where('aktif', true)->orderBy('nama')->get();
    }

    /**
     * Daftar transfer in_transit terbaru (10 terakhir) untuk tampilan status.
     */
    #[Computed]
    public function daftarInTransit(): \Illuminate\Database\Eloquent\Collection
    {
        return StokMutasi::with(['barang', 'cabangAsal', 'cabangTujuan'])
            ->where('status', 'in_transit')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }

    // ──────────────────────────────────────────────────────────────────────
    // Reactive: Update Saldo
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Update info saldo tersedia ketika barang atau cabang asal berubah.
     */
    public function updatedBarangId(): void
    {
        $this->refreshSaldo();
    }

    public function updatedCabangAsalId(): void
    {
        $this->refreshSaldo();
    }

    /**
     * Cek stok tersedia di cabang asal.
     */
    private function refreshSaldo(): void
    {
        if ($this->barang_id && $this->cabang_asal_id) {
            $stokService         = app(StokService::class);
            $this->saldoTersedia = $stokService->getSaldo(
                (int) $this->barang_id,
                (int) $this->cabang_asal_id
            );
        } else {
            $this->saldoTersedia = null;
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // Action: Submit Transfer
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Proses form transfer stok.
     * Validasi → panggil StokService::transferKeluar() → tampilkan hasil.
     */
    public function submit(StokService $stokService): void
    {
        $this->pesanSukses = null;
        $this->pesanError  = null;

        // Validasi rule
        $this->validate();

        // Validasi tambahan: cabang asal ≠ tujuan
        if ((int) $this->cabang_asal_id === (int) $this->cabang_tujuan_id) {
            $this->addError('cabang_tujuan_id', 'Cabang tujuan tidak boleh sama dengan cabang asal.');
            return;
        }

        // Validasi stok cukup
        $saldo = $stokService->getSaldo((int) $this->barang_id, (int) $this->cabang_asal_id);

        if ((float) $this->qty > $saldo) {
            $this->addError('qty', "Stok tidak cukup. Tersedia: {$saldo}");
            return;
        }

        try {
            $mutasi = $stokService->transferKeluar(
                barangId:     (int) $this->barang_id,
                cabangAsal:   (int) $this->cabang_asal_id,
                cabangTujuan: (int) $this->cabang_tujuan_id,
                qty:          (float) $this->qty,
                refData:      [
                    'keterangan' => $this->keterangan,
                    'tgl'        => now()->toDateString(),
                    'ref_type'   => 'manual_transfer',
                ]
            );

            $this->mutasiTerakhir = $mutasi->load(['barang', 'cabangAsal', 'cabangTujuan']);
            $this->pesanSukses = "Transfer berhasil dibuat! No. Mutasi: {$mutasi->no_mutasi} — Status: IN-TRANSIT. Menunggu konfirmasi penerimaan di cabang tujuan.";

            // Reset form
            $this->reset(['barang_id', 'cabang_asal_id', 'cabang_tujuan_id', 'qty', 'keterangan']);
            $this->saldoTersedia = null;

        } catch (\DomainException $e) {
            $this->pesanError = $e->getMessage();
        } catch (\Throwable $e) {
            $this->pesanError = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }

    /**
     * Reset form dan pesan.
     */
    public function resetForm(): void
    {
        $this->reset(['barang_id', 'cabang_asal_id', 'cabang_tujuan_id', 'qty', 'keterangan',
                      'pesanSukses', 'pesanError', 'saldoTersedia', 'mutasiTerakhir']);
        $this->resetValidation();
    }
}
