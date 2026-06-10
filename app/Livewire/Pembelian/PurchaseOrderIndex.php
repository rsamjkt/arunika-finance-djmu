<?php

namespace App\Livewire\Pembelian;

use App\Models\Cabang;
use App\Models\Po;
use App\Models\Vendor;
use Livewire\Attributes\Computed;
use Livewire\Component;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire full-page: Daftar Purchase Order (PowerGrid).
 *
 * Menampilkan semua PO dengan filter status, vendor, cabang, periode.
 * Tombol aksi: lihat detail, approve (draft), batalkan.
 */
final class PurchaseOrderIndex extends PowerGridComponent
{
    public string $tableName = 'po-index';

    public string  $filterStatus  = '';
    public int|string $filterVendor = '';
    public int|string $filterCabang = '';

    public function mount(): void
    {
        if (! auth()->user()->can('pembelian.view')) {
            abort(403, 'Tidak ada izin untuk melihat data pembelian.');
        }
    }

    public function datasource()
    {
        return Po::query()
            ->with(['vendor', 'cabang'])
            ->when($this->filterStatus,  fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterVendor,  fn ($q) => $q->where('vendor_id', $this->filterVendor))
            ->when($this->filterCabang,  fn ($q) => $q->where('cabang_id', $this->filterCabang))
            ->orderByDesc('tgl');
    }

    public function setUp(): array
    {
        return [
            PowerGrid::header()->showSearchInput(),
            PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('no_po')
            ->add('vendor_nama', fn ($po) => $po->vendor->nama ?? '-')
            ->add('cabang_nama', fn ($po) => $po->cabang->nama ?? '-')
            ->add('tgl_formatted', fn ($po) => \Carbon\Carbon::parse($po->tgl)->format('d/m/Y'))
            ->add('total', fn ($po) => 'Rp ' . number_format((float)$po->total, 0, ',', '.'))
            ->add('status_label', fn ($po) => $po->labelStatus())
            ->add('status');
    }

    public function columns(): array
    {
        return [
            Column::make('No PO', 'no_po')->sortable()->searchable(),
            Column::make('Vendor', 'vendor_nama')->sortable(),
            Column::make('Cabang', 'cabang_nama'),
            Column::make('Tanggal', 'tgl_formatted', 'tgl')->sortable(),
            Column::make('Total', 'total'),
            Column::make('Status', 'status_label', 'status'),
            Column::action('Aksi'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', 'status')->dataSource([
                ['value' => '',         'label' => 'Semua Status'],
                ['value' => 'draft',    'label' => 'Draft'],
                ['value' => 'approved', 'label' => 'Disetujui'],
                ['value' => 'partial',  'label' => 'Sebagian'],
                ['value' => 'closed',   'label' => 'Selesai'],
                ['value' => 'batal',    'label' => 'Dibatalkan'],
            ])->optionValue('value')->optionLabel('label'),
        ];
    }

    public function actions(\App\Models\Po $po): array
    {
        $aksi = [];

        if (in_array($po->status, ['approved', 'partial']) && auth()->user()->can('pembelian.create')) {
            $aksi[] = Button::add('terima')
                ->slot('Terima')
                ->class('btn btn-sm btn-outline-success')
                ->route('pembelian.po.penerimaan', ['poId' => $po->id]);
        }

        if ($po->status === 'draft' && auth()->user()->can('pembelian.approve')) {
            $aksi[] = Button::add('approve')
                ->slot('Approve')
                ->class('btn btn-sm btn-success')
                ->dispatch('approvePo', ['poId' => $po->id]);
        }

        return $aksi;
    }

    #[On('approvePo')]
    public function approvePo(int $poId): void
    {
        if (! auth()->user()->can('pembelian.approve')) {
            $this->dispatch('notify', type: 'error', pesan: 'Tidak ada izin approve PO.');
            return;
        }

        try {
            $po = Po::findOrFail($poId);
            app(\App\Services\PembelianService::class)->approvePO($po, auth()->id());
            $this->dispatch('notify', type: 'success', pesan: "PO {$po->no_po} berhasil disetujui.");
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', pesan: $e->getMessage());
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.pembelian.po-index')->layout('layouts.app', ['title' => 'Daftar PO']);
    }
}
