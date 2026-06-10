<?php

namespace App\Livewire\Pembelian;

use App\Models\Cabang;
use App\Models\Po;
use App\Services\PembelianService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Komponen Livewire full-page: Form Penerimaan Barang (GR).
 *
 * Dibuka dari PO yang sudah approved. Grid konfirmasi qty diterima per item.
 * Submit → PembelianService::postingGR() secara atomik.
 */
final class PenerimaanForm extends Component
{
    public int|string $po_id     = '';
    public string $tgl           = '';
    public int|string $cabang_id = '';

    /** Grid penerimaan: [['po_detail_id', 'barang_id', 'barang_nama', 'qty_po', 'qty_sisa', 'qty_terima'], ...] */
    public array $items = [];

    public bool $saving = false;

    public function mount(int $poId): void
    {
        if (! auth()->user()->can('pembelian.create')) {
            abort(403, 'Tidak ada izin membuat penerimaan.');
        }

        $po = Po::with(['details.barang', 'cabang'])->findOrFail($poId);

        if (! in_array($po->status, ['approved', 'partial'])) {
            session()->flash('error', 'PO harus berstatus approved/partial untuk penerimaan.');
            $this->redirect(route('pembelian.po'));
            return;
        }

        $this->po_id    = $po->id;
        $this->cabang_id = $po->cabang_id;
        $this->tgl      = now()->toDateString();

        $this->items = $po->details
            ->filter(fn ($d) => $d->qtySisa() > 0)
            ->map(fn ($d) => [
                'po_detail_id' => $d->id,
                'barang_id'    => $d->barang_id,
                'barang_nama'  => $d->barang->nama ?? '-',
                'satuan'       => $d->satuan,
                'qty_po'       => (float) $d->qty,
                'qty_terima_sebelumnya' => (float) $d->qty_diterima,
                'qty_sisa'     => $d->qtySisa(),
                'qty_terima'   => (string) $d->qtySisa(), // default = sisa penuh
            ])->values()->toArray();
    }

    #[Computed]
    public function po(): Po
    {
        return Po::with('vendor')->findOrFail($this->po_id);
    }

    public function simpan(): void
    {
        if ($this->saving) return;
        $this->saving = true;

        try {
            $details = collect($this->items)
                ->filter(fn ($row) => (float) $row['qty_terima'] > 0)
                ->map(fn ($row) => [
                    'po_detail_id' => $row['po_detail_id'],
                    'barang_id'    => $row['barang_id'],
                    'qty'          => (float) $row['qty_terima'],
                ])
                ->toArray();

            if (empty($details)) {
                $this->addError('umum', 'Masukkan qty penerimaan minimal 1 item.');
                return;
            }

            $penerimaan = app(PembelianService::class)->postingGR(
                [
                    'po_id'     => (int) $this->po_id,
                    'cabang_id' => (int) $this->cabang_id,
                    'tgl'       => $this->tgl,
                ],
                $details,
                auth()->id()
            );

            session()->flash('ok', "Penerimaan {$penerimaan->no_gr} berhasil diposting.");
            $this->redirect(route('pembelian.po'));
        } catch (\Throwable $e) {
            $this->addError('umum', $e->getMessage());
        } finally {
            $this->saving = false;
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.pembelian.penerimaan-form')->layout('layouts.app', ['title' => 'Penerimaan Barang']);
    }
}
