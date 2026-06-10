<?php

namespace App\Livewire\Aset;

use App\Models\AsetTetap;
use App\Models\Cabang;
use Livewire\Attributes\Computed;
use Livewire\Component;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen PowerGrid: Daftar Aset Tetap dengan nilai buku saat ini.
 */
final class AsetIndex extends PowerGridComponent
{
    public string     $tableName    = 'aset-index';
    public int|string $filterCabang = '';
    public string     $filterKategori = '';
    public string     $filterStatus   = 'aktif';

    public function mount(): void
    {
        if (! auth()->user()->can('aset.view')) {
            abort(403, 'Tidak ada izin melihat data aset.');
        }
    }

    public function datasource()
    {
        return AsetTetap::query()
            ->with(['cabang', 'coaAset'])
            ->withCount('penyusutanLogs')
            ->when($this->filterCabang,   fn ($q) => $q->where('cabang_id', $this->filterCabang))
            ->when($this->filterKategori, fn ($q) => $q->where('kategori', $this->filterKategori))
            ->when($this->filterStatus,   fn ($q) => $q->where('status', $this->filterStatus))
            ->orderBy('kode');
    }

    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showSearchInput()
                ->includeViewOnTop('aset.aset-header'),
            PowerGrid::footer()->showPerPage(15)->showRecordCount(),
        ];
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return parent::render()->layout('layouts.app', ['title' => 'Daftar Aset Tetap']);
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('kode')
            ->add('nama')
            ->add('kategori_label', fn ($a) => $a->labelKategori())
            ->add('cabang_nama',    fn ($a) => $a->cabang->nama ?? '-')
            ->add('tgl_perolehan_fmt', fn ($a) => \Carbon\Carbon::parse($a->tgl_perolehan)->format('d/m/Y'))
            ->add('harga_perolehan_fmt', fn ($a) => 'Rp ' . number_format((float) $a->harga_perolehan, 0, ',', '.'))
            ->add('penyusutan_per_bulan_fmt', fn ($a) => 'Rp ' . number_format((float) $a->penyusutan_per_bulan, 0, ',', '.'))
            ->add('nilai_buku_fmt', fn ($a) => 'Rp ' . number_format($a->nilaiBukuSaatIni(), 0, ',', '.'))
            ->add('umur_ekonomis_bulan')
            ->add('bulan_tersusut', fn ($a) => $a->penyusutan_logs_count)
            ->add('status');
    }

    public function columns(): array
    {
        return [
            Column::make('Kode', 'kode')->sortable()->searchable(),
            Column::make('Nama Aset', 'nama')->sortable()->searchable(),
            Column::make('Kategori', 'kategori_label'),
            Column::make('Cabang', 'cabang_nama')->searchable(),
            Column::make('Tgl Perolehan', 'tgl_perolehan_fmt', 'tgl_perolehan')->sortable(),
            Column::make('Harga Perolehan', 'harga_perolehan_fmt', 'harga_perolehan')->sortable(),
            Column::make('Susut/Bulan', 'penyusutan_per_bulan_fmt', 'penyusutan_per_bulan'),
            Column::make('Nilai Buku', 'nilai_buku_fmt'),
            Column::make('Umur (Bln)', 'umur_ekonomis_bulan')->sortable(),
            Column::make('Bln Tersusut', 'bulan_tersusut'),
            Column::make('Status', 'status')->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('cabang_nama', 'cabang_id')
                ->dataSource(Cabang::where('aktif', true)->orderBy('nama')->get())
                ->optionLabel('nama')
                ->optionValue('id'),

            Filter::enumSelect('kategori', 'kategori')
                ->dataSource(collect([
                    ['value' => 'MesinHD',        'label' => 'Mesin Hemodialisa'],
                    ['value' => 'InstalasiRO',     'label' => 'Instalasi RO'],
                    ['value' => 'PeralatanMedis',  'label' => 'Peralatan Medis'],
                    ['value' => 'Bangunan',        'label' => 'Bangunan'],
                    ['value' => 'Kendaraan',       'label' => 'Kendaraan'],
                    ['value' => 'PeralatanKantor', 'label' => 'Peralatan Kantor'],
                    ['value' => 'Tanah',           'label' => 'Tanah'],
                ]))
                ->optionLabel('label')
                ->optionValue('value'),

            Filter::enumSelect('status', 'status')
                ->dataSource(collect([
                    ['value' => 'aktif',  'label' => 'Aktif'],
                    ['value' => 'dilepas','label' => 'Dilepas'],
                ]))
                ->optionLabel('label')
                ->optionValue('value'),
        ];
    }
}
