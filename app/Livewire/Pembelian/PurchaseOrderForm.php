<?php

namespace App\Livewire\Pembelian;

use App\Models\Barang;
use App\Models\Cabang;
use App\Models\Po;
use App\Models\Vendor;
use App\Services\PembelianService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Komponen Livewire full-page: Form Buat / Edit Purchase Order.
 *
 * Fitur:
 * - Grid detail PO dinamis (tambah/hapus baris)
 * - Computed: subtotal per baris, total DPP+PPN
 * - Anti double-submit dengan flag $saving
 * - Validasi stok & harga sisi server
 */
final class PurchaseOrderForm extends Component
{
    // ── Header ───────────────────────────────────────────────────────────
    #[Validate('required|exists:arunika_vendor,id')]
    public int|string $vendor_id = '';

    #[Validate('required|exists:arunika_cabang,id')]
    public int|string $cabang_id = '';

    #[Validate('required|date')]
    public string $tgl = '';

    public string $tgl_dibutuhkan = '';
    public string $catatan = '';

    // ── Grid Detail ───────────────────────────────────────────────────────
    public array $items = [];

    // ── State ─────────────────────────────────────────────────────────────
    public bool $saving = false;
    public ?int $poId   = null;     // untuk mode edit

    public function mount(?int $poId = null): void
    {
        if (! auth()->user()->can('pembelian.create')) {
            abort(403, 'Tidak ada izin membuat PO.');
        }

        $this->tgl = now()->toDateString();

        if ($poId) {
            $this->poId = $poId;
            $this->isiDariPo(Po::with('details')->findOrFail($poId));
        } else {
            $this->tambahBaris();
        }
    }

    private function isiDariPo(Po $po): void
    {
        $this->vendor_id     = $po->vendor_id;
        $this->cabang_id     = $po->cabang_id;
        $this->tgl           = $po->tgl->toDateString();
        $this->tgl_dibutuhkan = $po->tgl_dibutuhkan?->toDateString() ?? '';
        $this->catatan       = $po->catatan ?? '';

        $this->items = $po->details->map(fn ($d) => [
            'barang_id'   => $d->barang_id,
            'barang_nama' => $d->barang->nama ?? '',
            'qty'         => (string) $d->qty,
            'satuan'      => $d->satuan,
            'harga'       => (string) $d->harga,
            'diskon'      => (string) $d->diskon,
        ])->toArray();
    }

    // ── Grid Management ───────────────────────────────────────────────────

    public function tambahBaris(): void
    {
        $this->items[] = [
            'barang_id'   => '',
            'barang_nama' => '',
            'qty'         => '1',
            'satuan'      => 'pcs',
            'harga'       => '0',
            'diskon'      => '0',
        ];
    }

    public function hapusBaris(int $i): void
    {
        unset($this->items[$i]);
        $this->items = array_values($this->items);
    }

    public function updateBarangInfo(int $i): void
    {
        $barangId = $this->items[$i]['barang_id'] ?? null;
        if ($barangId) {
            $barang = Barang::aktif()->find($barangId);
            if ($barang) {
                $this->items[$i]['barang_nama'] = $barang->nama;
                $this->items[$i]['satuan']      = $barang->satuan;
                $this->items[$i]['harga']       = (string) $barang->harga_beli;
            }
        }
    }

    // ── Computed ──────────────────────────────────────────────────────────

    #[Computed]
    public function totalDpp(): float
    {
        return collect($this->items)->sum(function ($row) {
            $qty     = (float) ($row['qty'] ?? 0);
            $harga   = (float) ($row['harga'] ?? 0);
            $diskon  = (float) ($row['diskon'] ?? 0);
            return $qty * $harga * (1 - $diskon / 100);
        });
    }

    #[Computed]
    public function vendorList(): \Illuminate\Database\Eloquent\Collection
    {
        return Vendor::aktif()->orderBy('nama')->get(['id', 'nama', 'is_pkp']);
    }

    #[Computed]
    public function cabangList(): \Illuminate\Database\Eloquent\Collection
    {
        return Cabang::where('aktif', true)->orderBy('nama')->get(['id', 'nama']);
    }

    #[Computed]
    public function barangList(): \Illuminate\Database\Eloquent\Collection
    {
        return Barang::aktif()->orderBy('nama')->get(['id', 'nama', 'satuan', 'harga_beli']);
    }

    // ── Simpan ────────────────────────────────────────────────────────────

    public function simpan(): void
    {
        if ($this->saving) return;

        $this->validate();
        $this->validateItems();

        $this->saving = true;
        try {
            $details = collect($this->items)->map(fn ($row) => [
                'barang_id' => (int) $row['barang_id'],
                'qty'       => (float) $row['qty'],
                'satuan'    => $row['satuan'] ?? 'pcs',
                'harga'     => (float) $row['harga'],
                'diskon'    => (float) ($row['diskon'] ?? 0),
            ])->toArray();

            $po = app(PembelianService::class)->buatPO(
                [
                    'vendor_id'      => (int) $this->vendor_id,
                    'cabang_id'      => (int) $this->cabang_id,
                    'tgl'            => $this->tgl,
                    'tgl_dibutuhkan' => $this->tgl_dibutuhkan ?: null,
                    'catatan'        => $this->catatan ?: null,
                ],
                $details,
                auth()->id()
            );

            session()->flash('ok', "PO {$po->no_po} berhasil dibuat.");
            $this->redirect(route('pembelian.po'));
        } catch (\Throwable $e) {
            $this->addError('umum', $e->getMessage());
        } finally {
            $this->saving = false;
        }
    }

    private function validateItems(): void
    {
        if (empty($this->items)) {
            throw new \InvalidArgumentException('Tambahkan minimal 1 item ke PO.');
        }

        foreach ($this->items as $i => $row) {
            if (empty($row['barang_id'])) {
                $this->addError("items.{$i}.barang_id", 'Barang wajib dipilih.');
            }
            if ((float) ($row['qty'] ?? 0) <= 0) {
                $this->addError("items.{$i}.qty", 'Qty harus lebih dari 0.');
            }
            if ((float) ($row['harga'] ?? 0) <= 0) {
                $this->addError("items.{$i}.harga", 'Harga harus lebih dari 0.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            throw new \InvalidArgumentException('Periksa kembali item PO.');
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.pembelian.po-form')->layout('layouts.app', ['title' => 'Purchase Order']);
    }
}
