<?php

namespace App\Livewire\Pembelian;

use App\Models\Hutang;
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
 * Komponen Livewire full-page: Daftar Hutang Usaha (Aging PowerGrid).
 *
 * Fitur:
 * - Filter status (belum/sebagian/lunas) dan vendor
 * - Aging bucket: 0-30, 31-60, 61-90, >90 hari
 * - Highlight baris jatuh tempo lewat (merah)
 * - Tombol bayar
 */
final class HutangIndex extends PowerGridComponent
{
    public string  $tableName    = 'hutang-index';
    public string  $filterStatus = '';
    public int|string $filterVendor = '';

    public function mount(): void
    {
        if (! auth()->user()->can('hutang.view')) {
            abort(403, 'Tidak ada izin melihat hutang.');
        }
    }

    public function datasource()
    {
        return Hutang::query()
            ->with(['vendor', 'invoice'])
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterVendor, fn ($q) => $q->where('vendor_id', $this->filterVendor))
            ->whereIn('status', $this->filterStatus ? [$this->filterStatus] : ['belum', 'sebagian'])
            ->orderBy('jatuh_tempo');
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
            ->add('vendor_nama', fn ($h) => $h->vendor->nama ?? '-')
            ->add('no_invoice', fn ($h) => $h->invoice->no_invoice ?? '-')
            ->add('jumlah_fmt', fn ($h) => 'Rp ' . number_format((float)$h->jumlah, 0, ',', '.'))
            ->add('sisa_fmt', fn ($h) => 'Rp ' . number_format((float)$h->sisa, 0, ',', '.'))
            ->add('jatuh_tempo_fmt', fn ($h) => \Carbon\Carbon::parse($h->jatuh_tempo)->format('d/m/Y'))
            ->add('aging', fn ($h) => $h->agingBucket())
            ->add('status_label', fn ($h) => $h->labelStatus())
            ->add('jatuh_tempo');
    }

    public function columns(): array
    {
        return [
            Column::make('Vendor', 'vendor_nama')->sortable()->searchable(),
            Column::make('No Invoice', 'no_invoice'),
            Column::make('Jumlah', 'jumlah_fmt', 'jumlah')->sortable(),
            Column::make('Sisa', 'sisa_fmt', 'sisa'),
            Column::make('Jatuh Tempo', 'jatuh_tempo_fmt', 'jatuh_tempo')->sortable(),
            Column::make('Aging', 'aging'),
            Column::make('Status', 'status_label', 'status'),
            Column::action('Aksi'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('vendor_nama', 'vendor.nama')->placeholder('Cari vendor...'),
            Filter::select('status', 'status')->dataSource([
                ['value' => 'belum',    'label' => 'Belum Dibayar'],
                ['value' => 'sebagian', 'label' => 'Sebagian'],
                ['value' => 'lunas',    'label' => 'Lunas'],
            ])->optionValue('value')->optionLabel('label'),
        ];
    }

    public function actions(Hutang $hutang): array
    {
        $aksi = [];

        if (in_array($hutang->status, ['belum', 'sebagian']) && auth()->user()->can('hutang.bayar')) {
            $aksi[] = Button::add('bayar')
                ->slot('Bayar')
                ->class('btn btn-sm btn-success')
                ->route('pembelian.hutang.bayar', ['hutang' => $hutang->id]);
        }

        return $aksi;
    }

    #[Computed]
    public function totalSisa(): float
    {
        return Hutang::whereIn('status', ['belum', 'sebagian'])->sum('sisa');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.pembelian.hutang-index')->layout('layouts.app', ['title' => 'Hutang Usaha']);
    }
}
